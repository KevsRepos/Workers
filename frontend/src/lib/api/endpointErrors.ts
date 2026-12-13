import endpointErrors from '$lib/exceptions/generated/endpointErrors';

type Entry = (typeof endpointErrors)[number];

// The route path of an endpoint: without leading slash and query string.
type RoutePath<E extends string> = E extends `${infer Path}?${string}`
    ? RoutePath<Path>
    : E extends `/${infer Rest}`
      ? Rest
      : E;

type Segments<S extends string> = S extends `${infer Head}/${infer Tail}` ? [Head, ...Segments<Tail>] : [S];

// `{name:int}` only accepts digits, `{name}` any segment, everything else has to be the same literal.
type SegmentMatches<E extends string, P extends string> = P extends `{${string}:int}`
    ? E extends `${number}`
        ? true
        : string extends E
          ? true
          : false
    : P extends `{${string}}`
      ? true
      : E extends P
        ? true
        : false;

type SegmentsMatch<E extends string[], P extends string[]> = E extends [infer EHead extends string, ...infer ETail extends string[]]
    ? P extends [infer PHead extends string, ...infer PTail extends string[]]
        ? SegmentMatches<EHead, PHead> extends true
            ? SegmentsMatch<ETail, PTail>
            : false
        : false
    : P extends []
      ? true
      : false;

type MatchingEntries<M extends string, E extends string> = Entry extends infer X
    ? X extends { method: M; path: infer P extends string }
        ? SegmentsMatch<Segments<RoutePath<E>>, Segments<P>> extends true
            ? X
            : never
        : never
    : never;

// A route without parameters wins over a parametrized one that matches as well (`products/search` vs `products/{id}`).
type MostSpecific<X> = [Exclude<X, { path: `${string}{${string}` }>] extends [never]
    ? X
    : Exclude<X, { path: `${string}{${string}` }>;

/** The business errors the backend route behind `method` + `endpoint` can respond with (generated from the backend). */
export type EndpointErrors<M extends string, E extends string> = MostSpecific<MatchingEntries<M, E>>['errors'][number];

const escapeRegExp = (text: string): string => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

// Routes without parameters first, so they win over a parametrized route that matches as well.
const routes = endpointErrors
    .map(({ method, path, errors }) => {
        const segments = path.split('/');

        return {
            method: method as string,
            errors: errors as readonly string[],
            parameters: segments.filter((segment) => segment.startsWith('{')).length,
            pattern: new RegExp(
                `^${segments
                    .map((segment) => (segment.endsWith(':int}') ? '\\d+' : segment.startsWith('{') ? '[^/]+' : escapeRegExp(segment)))
                    .join('/')}$`
            )
        };
    })
    .sort((a, b) => a.parameters - b.parameters);

/** Runtime counterpart of `EndpointErrors`; `null` if no backend route matches. */
export const endpointErrorsFor = (method: string, endpoint: string): readonly string[] | null => {
    const path = endpoint.split('?')[0].replace(/^\/+/, '');

    return routes.find((route) => route.method === method.toUpperCase() && route.pattern.test(path))?.errors ?? null;
};
