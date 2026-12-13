import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, isAbsolute, relative, resolve } from 'node:path';
import type { Plugin } from 'vite';

const LOG_PREFIX = '[endpoint-errors-sync]';
const DEBOUNCE_MS = 50;
const SOURCE_DIR = '../backend/src';
const OUTPUT_FILE = 'src/lib/exceptions/generated/endpointErrors.ts';

// Only classes that extend BusinessException (plain or fully qualified) are relevant. The error code is the class
// name without the "Exception" suffix, exactly like AppException::getErrorIdentifier() derives it.
const BUSINESS_EXCEPTION_RE = /\bclass\s+(\w+)Exception\s+extends\s+\\?(?:\w+\\)*BusinessException\b/;
// DTO constraint messages that are fixed identifiers (e.g. `minMessage: "PasswordTooShort"`, or the default of a
// custom constraint `public string $message = 'CustomerPersonOrCompanyInvalid'`) are exposed as error codes by the
// backend, see RequestValidationFailedException.
const VIOLATION_IDENTIFIER_RE =
    /(?:[mM]essage:|\$\w*[mM]essage\s*=)\s*(?:'([A-Z][A-Za-z0-9]*)'|"([A-Z][A-Za-z0-9]*)")/g;
// A controller method: optional docblock, its attributes, the signature up to the return type.
const CONTROLLER_METHOD_RE =
    /(\/\*\*(?:(?!\*\/)[\s\S])*?\*\/[ \t]*\n)?((?:[ \t]*#\[[^\n]*\][ \t]*\n)+)[ \t]*public function \w+\(([\s\S]*?)\)\s*:/g;
const ROUTE_PATH_RE = /#\[Route\(\s*(?:path:\s*)?(['"])(.*?)\1/;
const ROUTE_METHOD_RE = /methods:\s*\[\s*(?:['"](\w+)['"]|Request::METHOD_(\w+))/;
const ROUTE_INT_PARAM_RE = /['"](\w+)['"]\s*=>\s*['"]\\d\+['"]/g;
const MAP_REQUEST_PAYLOAD_RE = /#\[MapRequestPayload[^\]]*\]\s*(?:[\w\\]*\\)?(\w+)\s+\$/;

interface PhpClass {
    /** Path relative to the source directory, with `/` separators. */
    path: string;
    source: string;
}

interface Endpoint {
    method: string;
    path: string;
    errors: string[];
}

const violationCodes = (source: string): string[] =>
    [...source.matchAll(VIOLATION_IDENTIFIER_RE)].map((match) => match[1] ?? match[2]);

const exceptionCodes = (source: string): string[] => {
    const name = BUSINESS_EXCEPTION_RE.exec(source)?.[1];

    return name ? [name] : [];
};

const readPhpFiles = (sourceDir: string): PhpClass[] =>
    readdirSync(sourceDir, { recursive: true, encoding: 'utf8' })
        .filter((entry) => entry.endsWith('.php'))
        .map((entry) => ({
            path: entry.split('\\').join('/'),
            source: readFileSync(resolve(sourceDir, entry), 'utf8')
        }));

const className = (file: PhpClass): string => file.path.split('/').at(-1)!.replace(/\.php$/, '');

/** Exceptions in `Lib` apply to every request (auth, routing ...), they are not part of a single endpoint. */
const isGlobalException = (file: PhpClass): boolean => file.path.startsWith('Lib/');

const isValidationClass = (file: PhpClass): boolean => /(^|\/)(Dto|DTO|Constraint)\//.test(file.path);

/** Violation identifiers of a DTO, including those of every DTO / constraint class it references. */
const dtoCodes = (name: string, classes: Map<string, PhpClass>, seen = new Set<string>()): string[] => {
    const file = classes.get(name);
    if (!file || seen.has(name)) return [];

    seen.add(name);

    const codes = violationCodes(file.source);

    for (const token of new Set(file.source.match(/\b[A-Z]\w+\b/g))) {
        const referenced = classes.get(token);

        if (referenced && isValidationClass(referenced)) codes.push(...dtoCodes(token, classes, seen));
    }

    return codes;
};

/** Endpoints (route + errors) of a controller, errors being its `@throws` tags and the violations of its payload DTO. */
const controllerEndpoints = (controller: PhpClass, classes: Map<string, PhpClass>): Endpoint[] => {
    const endpoints: Endpoint[] = [];

    for (const [, docblock = '', attributes, parameters] of controller.source.matchAll(CONTROLLER_METHOD_RE)) {
        const path = ROUTE_PATH_RE.exec(attributes)?.[2];
        const methodMatch = ROUTE_METHOD_RE.exec(attributes);

        if (path === undefined || !methodMatch) continue;

        const intParams = new Set([...attributes.matchAll(ROUTE_INT_PARAM_RE)].map((match) => match[1]));
        const errors: string[] = [];

        for (const [, name] of docblock.matchAll(/@throws\s+(\w+)/g)) {
            const exception = classes.get(name);

            if (exception && !isGlobalException(exception)) errors.push(...exceptionCodes(exception.source));
        }

        const payloadDto = MAP_REQUEST_PAYLOAD_RE.exec(parameters)?.[1];

        if (payloadDto) {
            errors.push(...dtoCodes(payloadDto, classes));

            const validationFailed = classes.get('RequestValidationFailedException');
            if (validationFailed) errors.push(...exceptionCodes(validationFailed.source));
        }

        endpoints.push({
            method: (methodMatch[1] ?? methodMatch[2]).toUpperCase(),
            path: path
                .replace(/^\/+/, '')
                .replace(/\{(\w+)\}/g, (_, param: string) => (intParams.has(param) ? `{${param}:int}` : `{${param}}`)),
            errors: [...new Set(errors)].sort()
        });
    }

    return endpoints;
};

const analyze = (sourceDir: string): { unrouted: string[]; endpoints: Endpoint[] } => {
    const files = readPhpFiles(sourceDir);
    const classes = new Map(files.filter((file) => !file.path.endsWith('/Controller.php')).map((file) => [className(file), file]));
    const codes = new Set(files.flatMap((file) => [...violationCodes(file.source), ...exceptionCodes(file.source)]));
    const endpoints = files
        .filter((file) => file.path.endsWith('/Controller.php') && !file.path.startsWith('Modules/ApiDoc/'))
        .flatMap((controller) => controllerEndpoints(controller, classes))
        .sort((a, b) => a.path.localeCompare(b.path) || a.method.localeCompare(b.method));

    const routed = new Set(endpoints.flatMap((endpoint) => endpoint.errors));

    return { unrouted: [...codes].filter((code) => !routed.has(code)).sort(), endpoints };
};

const renderEndpoints = (endpoints: Endpoint[], unrouted: string[]): string => `// Generated by vite-plugins/endpointErrorsSync.ts, do not edit.
// The business errors of every backend route; \`{param:int}\` is a route parameter restricted to digits.
const endpointErrors = [${endpoints
    .map(
        ({ method, path, errors }) =>
            `\n    { method: ${JSON.stringify(method)}, path: ${JSON.stringify(path)}, errors: ${JSON.stringify(errors)} },`
    )
    .join('')}
] as const;

// Error codes that no route declares (auth, routing, routes that are not active ...).
export const unroutedErrors = [${unrouted.map((code) => `\n    ${JSON.stringify(code)},`).join('')}
] as const;

export type BusinessException = (typeof unroutedErrors)[number] | (typeof endpointErrors)[number]['errors'][number];

export default endpointErrors;
`;

/**
 * Generates, from the Symfony backend, the errors of every route (controller `@throws` tags plus the violations of
 * its payload DTO) and the error codes (business exceptions and DTO violation identifiers) no route declares.
 * Dev server only: everything is rebuilt (it is small) whenever a backend PHP file changes,
 * and a generated file is only written if its content actually differs.
 */
export default function endpointErrorsSync(): Plugin {
    return {
        name: 'endpoint-errors-sync',
        apply: 'serve',
        configureServer(server) {
            const { root, logger } = server.config;
            const sourceDir = resolve(root, SOURCE_DIR);
            const outputFile = resolve(root, OUTPUT_FILE);

            const sync = (): void => {
                try {
                    const { unrouted, endpoints } = analyze(sourceDir);
                    const content = renderEndpoints(endpoints, unrouted);

                    if (existsSync(outputFile) && readFileSync(outputFile, 'utf8') === content) return;

                    mkdirSync(dirname(outputFile), { recursive: true });
                    writeFileSync(outputFile, content);
                    logger.info(`${LOG_PREFIX} updated ${relative(root, outputFile)}`, { timestamp: true });
                } catch (error) {
                    logger.warn(`${LOG_PREFIX} sync failed: ${error}`);
                }
            };

            sync();

            // Batches bursts of events (e.g. git checkout) into a single rebuild.
            let timer: NodeJS.Timeout | undefined;
            const schedule = (path: string): void => {
                const relativePath = relative(sourceDir, path);
                if (relativePath.startsWith('..') || isAbsolute(relativePath)) return;

                clearTimeout(timer);
                timer = setTimeout(sync, DEBOUNCE_MS);
            };

            server.watcher.add(sourceDir);
            for (const event of ['add', 'change', 'unlink', 'unlinkDir']) server.watcher.on(event, schedule);
        }
    };
}
