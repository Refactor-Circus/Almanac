import createClient from 'openapi-fetch';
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
export function createAlmanacClient(options) {
    return createClient(options);
}
