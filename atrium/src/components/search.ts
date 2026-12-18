import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { AtriumSearchResult } from '@refactor-circus/atrium'
import { almanacDocumentPath, type AlmanacSearchAnswer } from './almanac'

/**
 * The `almanac` search source, run by ⌘K beside Atrium's own search:
 * `search` for `q` in the default collection, `size` capped at the shell's
 * `search.per_source`, each document linking to its page (by slug and
 * collection, which a search result carries), subtitled with its best
 * passage's citation, else its collection. Its results fall under the
 * source's label (`Documents`).
 *
 * A failure rejects, so ⌘K drops this source and keeps the others.
 */
export async function searchAlmanacDocuments(q: string, { limit }: { limit: number }): Promise<AtriumSearchResult[]> {
  const { client } = useAtriumIntegration('almanac')

  if (!client) {
    return []
  }

  const answer = integrationData(await client.POST('/search', { body: { query: q, size: limit } })) as unknown as AlmanacSearchAnswer

  return answer.results.slice(0, limit).map(result => ({
    title: result.title,
    subtitle: result.passages[0]?.citation.label ?? result.collection,
    icon: 'i-lucide-file-text',
    group: null,
    link: { path: almanacDocumentPath(result.document, result.collection), external: false }
  }))
}
