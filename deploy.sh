#!/usr/bin/env bash
# Deployment for the Workers stack (run on the server).
#
#   ./deploy.sh              build, (if migrations are pending: backup, dry run, migrate), swap php/node without downtime
#   ./deploy.sh check        only build and test pending migrations against a copy of the DB (production untouched)
#   ./deploy.sh rollback     switch php/node back to their previous image version
#   Options: --no-check (skip the migration dry run)
#
# nginx and mariadb are never restarted. Changes to nginx.conf are applied via reload.
set -Eeuo pipefail

cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")"

readonly COMPOSE="docker compose"
readonly BACKEND_IMAGE="workers-backend:latest"
readonly FRONTEND_IMAGE="workers-frontend:latest"
readonly STATE_DIR=".deploy"
readonly BACKUP_DIR="backups"
readonly KEEP_BACKUPS=10
readonly HEALTH_TIMEOUT=120
readonly DRAIN_SECONDS=12
readonly STOP_TIMEOUT=35
readonly SCRATCH_CONTAINER="workers-migrate-check"
readonly LOCK_FILE="/tmp/workers-deploy.lock"
readonly REQUIRED_FILES=(.env backend/.env frontend/static/img/logo.png frontend/src/lib/config/company.js)
readonly CORE_SERVICES=(mariadb php node nginx)
readonly MIN_FREE_MEMORY_MB="${MIN_FREE_MEMORY_MB:-1000}"

DO_CHECK=1
LAST_BACKUP=""
DB_USER=""
DB_PASSWORD=""
DB_HOST=""
DB_PORT=""
DB_NAME=""

log() { printf '\033[1;34m[deploy]\033[0m %s\n' "$*"; }
die() { printf '\033[1;31m[deploy] ERROR:\033[0m %s\n' "$*" >&2; exit 1; }
trap 'die "Aborted at line $LINENO (command: $BASH_COMMAND)"' ERR
trap 'on_exit $?' EXIT

# Safety net: whatever failed, never leave the stack with stopped core services.
on_exit() {
  docker rm -f "$SCRATCH_CONTAINER" >/dev/null 2>&1 || true
  [ "$1" -eq 0 ] || ensure_core_services_running || true
}

usage() {
  sed -n '2,9p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

acquire_lock() {
  exec 9>"$LOCK_FILE"
  flock -n 9 || die "Another deployment is already running."
}

preflight() {
  command -v docker >/dev/null || die "docker not found"
  local file
  for file in "${REQUIRED_FILES[@]}"; do
    [ -f "$file" ] || die "Missing file (not in git, must exist on the server): $file"
  done
  $COMPOSE config -q
  [ -n "$($COMPOSE ps -q mariadb)" ] || die "Stack is not running. For the first install run once: docker compose up -d --build"
}

check_memory() {
  local available_mb
  available_mb=$(awk '/^MemAvailable:/ {print int($2 / 1024)}' /proc/meminfo)
  [ "$available_mb" -ge "$MIN_FREE_MEMORY_MB" ] \
    || die "Only ${available_mb} MB memory available (need ${MIN_FREE_MEMORY_MB} MB). Building now could get running containers OOM-killed. Free memory, add swap, or build the images elsewhere (override with MIN_FREE_MEMORY_MB=...)."
}

build_images() {
  check_memory
  log "Building images one at a time to keep peak memory low (unchanged layers come from the cache)"
  $COMPOSE build php
  $COMPOSE build node
}

# Starts any core service that is not running (e.g. killed by the OOM killer during a build) and waits until it is healthy.
ensure_core_services_running() {
  local service id stopped=()
  for service in "${CORE_SERVICES[@]}"; do
    if [ -z "$($COMPOSE ps -q "$service")" ]; then
      stopped+=("$service")
    fi
  done
  [ "${#stopped[@]}" -gt 0 ] || return 0

  log "WARNING: not running: ${stopped[*]}. Starting them again."
  for service in "${stopped[@]}"; do
    for id in $($COMPOSE ps -aq "$service"); do
      docker inspect -f '  {{.Name}}: oom_killed={{.State.OOMKilled}} exit_code={{.State.ExitCode}}' "$id" >&2 || true
    done
  done
  $COMPOSE start "${stopped[@]}"
  for service in "${stopped[@]}"; do
    for id in $($COMPOSE ps -q "$service"); do
      wait_healthy "$id" || die "$service did not become healthy after restart"
    done
  done
}

image_id() { docker image inspect -f '{{.Id}}' "$1" 2>/dev/null || true; }

running_image_ids() {
  local id
  for id in $($COMPOSE ps -q "$1"); do
    docker inspect -f '{{.Image}}' "$id"
  done
}

# true if at least one container is running and all of them use the image the tag currently points to
is_current() {
  local service=$1 image=$2 target ids
  target=$(image_id "$image")
  [ -n "$target" ] || die "Image $image does not exist"
  ids=$(running_image_ids "$service")
  [ -n "$ids" ] && [ -z "$(printf '%s\n' "$ids" | grep -vxF "$target" || true)" ]
}

wait_healthy() {
  local id=$1 waited=0 status
  while [ "$waited" -lt "$HEALTH_TIMEOUT" ]; do
    [ "$(docker inspect -f '{{.State.Running}}' "$id")" = true ] || return 1
    status=$(docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$id")
    case "$status" in
      healthy|none) return 0 ;;
      unhealthy) return 1 ;;
    esac
    sleep 2
    waited=$((waited + 2))
  done
  return 1
}

# Remembers the image of the running container as ":prev" for the rollback.
# Best effort: the image the container was started from may no longer exist (e.g. removed manually or after a prune).
# That must not abort the deployment, but a stale ":prev" must not stay around either, or a rollback would go to the wrong version.
tag_previous() {
  local image=$1 container=$2 repo prev_id
  repo=${image%%:*}
  prev_id=$(docker inspect -f '{{.Image}}' "$container")
  if ! docker tag "$prev_id" "$repo:prev" 2>/dev/null; then
    log "WARNING: image $prev_id of the running container no longer exists, no rollback image for $repo"
    docker rmi "$repo:prev" >/dev/null 2>&1 || true
  fi
}

# Starts the new instance next to the old one, waits for "healthy", and only then stops the old one.
# If the new instance never becomes healthy, the old one keeps running untouched.
rollout() {
  local service=$1 image=$2 signal=$3 id old_ids new_ids count

  if is_current "$service" "$image"; then
    log "$service: already up to date"
    return 0
  fi

  old_ids=$($COMPOSE ps -q "$service")
  if [ -z "$old_ids" ]; then
    log "$service: not running, starting it"
    $COMPOSE up -d --no-deps "$service"
    for id in $($COMPOSE ps -q "$service"); do
      wait_healthy "$id" || die "$service: did not become healthy"
    done
    return 0
  fi

  count=$(printf '%s\n' "$old_ids" | wc -l)
  tag_previous "$image" "$(printf '%s\n' "$old_ids" | head -n1)"

  log "$service: starting new instance next to the old one"
  $COMPOSE up -d --no-deps --no-recreate --scale "$service=$((count + 1))" "$service"

  new_ids=$($COMPOSE ps -q "$service" | grep -vxF -f <(printf '%s\n' "$old_ids") || true)
  [ -n "$new_ids" ] || die "$service: new instance not found"

  for id in $new_ids; do
    if ! wait_healthy "$id"; then
      docker logs --tail 40 "$id" >&2 || true
      docker rm -f "$id" >/dev/null
      die "$service: new instance did not become healthy. The old one keeps running unchanged."
    fi
  done

  log "$service: waiting ${DRAIN_SECONDS}s for nginx to resolve the new instance"
  sleep "$DRAIN_SECONDS"

  for id in $old_ids; do
    docker kill --signal "$signal" "$id" >/dev/null 2>&1 || true
    timeout "$STOP_TIMEOUT" docker wait "$id" >/dev/null || docker kill "$id" >/dev/null 2>&1 || true
    docker rm -f "$id" >/dev/null
  done
  log "$service: switched over"
}

urldecode() { printf '%b' "${1//%/\\x}"; }

# Reads the credentials of the app's own DB user from the DATABASE_URL the containers really use.
# The root password from the compose env does not necessarily match the one the data volume was initialised with.
load_db_credentials() {
  local url re='^mysql://([^:]+):([^@]*)@([^:/]+):?([0-9]*)/([^?]+)'
  url=$($COMPOSE run --rm --no-deps -T setup-migrate sh -c 'printf "%s" "$DATABASE_URL"')
  [[ $url =~ $re ]] || die "Cannot parse DATABASE_URL"
  DB_USER=$(urldecode "${BASH_REMATCH[1]}")
  DB_PASSWORD=$(urldecode "${BASH_REMATCH[2]}")
  DB_HOST=${BASH_REMATCH[3]}
  DB_PORT=${BASH_REMATCH[4]:-3306}
  DB_NAME=${BASH_REMATCH[5]}
}

mariadb_network() {
  docker inspect -f '{{range $n, $v := .NetworkSettings.Networks}}{{$n}}{{end}}' "$($COMPOSE ps -q mariadb)"
}

mariadb_image() {
  docker inspect -f '{{.Config.Image}}' "$($COMPOSE ps -q mariadb)"
}

backup_db() {
  mkdir -p "$BACKUP_DIR"
  LAST_BACKUP="$BACKUP_DIR/db-$(date +%Y%m%d-%H%M%S).sql.gz"
  log "DB backup to $LAST_BACKUP"
  load_db_credentials
  docker run --rm --network "$(mariadb_network)" -e MYSQL_PWD="$DB_PASSWORD" "$(mariadb_image)" \
    mariadb-dump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" --single-transaction --triggers "$DB_NAME" \
    | gzip > "$LAST_BACKUP" || { rm -f "$LAST_BACKUP"; die "DB backup failed"; }
  ls -1t "$BACKUP_DIR"/db-*.sql.gz | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f
}

# The only real dry run: MariaDB DDL is not transactional and "--dry-run" executes no SQL.
# So we load the dump into a throwaway MariaDB container and run the new image's migrations there.
# The production DB is only read (by the dump) and never needs elevated privileges.
check_migrations() {
  local dump=$1 status=0 network image id
  network=$(mariadb_network)
  image=$(mariadb_image)
  log "Migration dry run against a copy of the production DB (scratch MariaDB container)"

  docker rm -f "$SCRATCH_CONTAINER" >/dev/null 2>&1 || true
  docker run -d --name "$SCRATCH_CONTAINER" --network "$network" --memory 512m \
    -e MARIADB_ROOT_PASSWORD=scratch -e MARIADB_DATABASE=db -e MARIADB_USER=db -e MARIADB_PASSWORD=scratch \
    --health-cmd 'healthcheck.sh --connect --innodb_initialized' --health-interval 3s --health-retries 60 \
    "$image" --innodb-buffer-pool-size=64M >/dev/null
  id=$(docker inspect -f '{{.Id}}' "$SCRATCH_CONTAINER")

  if wait_healthy "$id" \
    && gunzip -c "$dump" | docker exec -i "$SCRATCH_CONTAINER" sh -c 'exec mariadb -uroot -pscratch db' \
    && $COMPOSE run --rm --no-deps -T setup-migrate sh -c '
      export DATABASE_URL=$(printf "%s" "$DATABASE_URL" | sed "s#^\(mysql://\)[^@]*@[^/]*#\1db:scratch@'"$SCRATCH_CONTAINER"':3306#")
      php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || exit 1
      php bin/console doctrine:schema:validate --skip-mapping \
        || echo "WARNING: the schema differs from the entities after the migrations. Is a migration missing?"
    '; then
    status=0
  else
    status=1
  fi

  docker rm -f "$SCRATCH_CONTAINER" >/dev/null 2>&1 || true

  [ "$status" -eq 0 ] || die "Migration dry run failed. Nothing was deployed and the production DB was not changed."
  log "Dry run succeeded"
}

# true if the new image has migrations the production DB does not have yet (read-only check).
# Any other failure of the command is also treated as "pending", so we fall back to the safe path (backup + migrate).
migrations_pending() {
  log "Checking for pending migrations"
  if $COMPOSE run --rm --no-deps -T setup-migrate php bin/console doctrine:migrations:up-to-date >/dev/null; then
    return 1
  fi
  return 0
}

migrate_database() {
  if ! migrations_pending; then
    log "No pending migrations: skipping backup, dry run and migration"
    return 0
  fi
  backup_db
  [ "$DO_CHECK" -eq 0 ] || check_migrations "$LAST_BACKUP"
  log "Running migrations (setup-migrate with the new backend image)"
  $COMPOSE run --rm --no-deps -T setup-migrate
}

reload_nginx_if_changed() {
  mkdir -p "$STATE_DIR"
  local new_hash old_hash
  new_hash=$(sha256sum nginx.conf | cut -d' ' -f1)
  old_hash=$(cat "$STATE_DIR/nginx.sha" 2>/dev/null || true)
  [ "$new_hash" != "$old_hash" ] || return 0

  log "nginx.conf changed: rendering the template and reloading nginx"
  $COMPOSE exec -T nginx sh -c '
    set -e
    cp /etc/nginx/conf.d/default.conf /tmp/default.conf.bak
    envsubst "\$DOMAIN" < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf
    if nginx -t; then
      nginx -s reload
    else
      cp /tmp/default.conf.bak /etc/nginx/conf.d/default.conf
      exit 1
    fi
  ' || die "Invalid nginx configuration, previous configuration restored"
  printf '%s' "$new_hash" > "$STATE_DIR/nginx.sha"
}

do_check() {
  build_images
  ensure_core_services_running
  if ! migrations_pending; then
    log "No pending migrations, nothing to check"
    return 0
  fi
  backup_db
  check_migrations "$LAST_BACKUP"
  log "Check finished, nothing was deployed"
}

do_deploy() {
  build_images
  ensure_core_services_running
  if ! is_current php "$BACKEND_IMAGE"; then
    migrate_database
  fi
  rollout php "$BACKEND_IMAGE" QUIT
  rollout node "$FRONTEND_IMAGE" TERM
  reload_nginx_if_changed
  docker image prune -f >/dev/null
  log "Done"
  $COMPOSE ps
}

restore_previous() {
  local image=$1 repo
  repo=${image%%:*}
  if [ -n "$(image_id "$repo:prev")" ]; then
    docker tag "$repo:prev" "$image"
    log "$repo: latest now points to the previous version"
  else
    log "$repo: no previous image available, skipped"
  fi
}

do_rollback() {
  restore_previous "$BACKEND_IMAGE"
  restore_previous "$FRONTEND_IMAGE"
  rollout php "$BACKEND_IMAGE" QUIT
  rollout node "$FRONTEND_IMAGE" TERM
  log "Rollback done. The database was NOT rolled back (backups: $BACKUP_DIR/)."
}

main() {
  local command=deploy
  while [ $# -gt 0 ]; do
    case "$1" in
      deploy|check|rollback) command=$1 ;;
      --no-check) DO_CHECK=0 ;;
      -h|--help) usage; exit 0 ;;
      *) die "Unknown argument: $1" ;;
    esac
    shift
  done

  acquire_lock
  preflight
  case "$command" in
    deploy) do_deploy ;;
    check) do_check ;;
    rollback) do_rollback ;;
  esac
}

main "$@"
