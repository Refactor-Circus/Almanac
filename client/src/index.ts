import createClient, { type Client, type ClientOptions } from 'openapi-fetch';

// `tsc` emits no output for the generated `schema.d.ts`, so the import goes
// through `../src/` and resolves the same way from `src/` and from `dist/`.
import type { components, paths } from '../src/schema.js';

export type { components, operations, paths } from '../src/schema.js';

/**
 * Options for `createAlmanacClient`: openapi-fetch's own (`fetch`,
 * `headers`, `credentials`, ...), with `baseUrl` required.
 */
export type AlmanacClientOptions = ClientOptions & {
  baseUrl: string;
};

/** A typed fetch client for Almanac's JSON API. */
export type AlmanacClient = Client<paths>;

/** Every schema of the API (resources and request bodies), by name. */
export type AlmanacSchemas = components['schemas'];

/**
 * Create a client for Almanac's JSON API.
 *
 * `baseUrl` is the URL of the host's `almanac.routes.prefix`, for example
 * `https://app.test/api/almanac`: the document's paths are relative to it.
 *
 * ```ts
 * const almanac = createAlmanacClient({ baseUrl: '/api/almanac', credentials: 'include' });
 * const { data } = await almanac.POST('/retrieve', { body: { query: 'adjust the backcheck' } });
 * ```
 */
export function createAlmanacClient(options: AlmanacClientOptions): AlmanacClient {
  return createClient<paths>(options);
}
