import { ref } from 'vue'
import type { components, operations } from '../../../client/src/schema'
import { AtriumIntegrationError, atriumStatus, useAtriumIntegration, type AtriumIntegrationClient } from '@refactor-circus/atrium'

/*
 * Shared pieces of Almanac's screens and widgets: the payload types from the
 * package's generated `client/src/schema.d.ts` (and, where the document types
 * a result loosely, the shapes Almanac's PHP result classes answer), the
 * client, a runner for changes, and the display rules (paths, citations,
 * status badges).
 */

type Schemas = components['schemas']

export type AlmanacClient = AtriumIntegrationClient<'almanac'>
export type AlmanacCollection = Schemas['CollectionResource']
export type AlmanacCollectionFilter = AlmanacCollection['filters'][number]
export type AlmanacDocument = Schemas['DocumentResource']
export type AlmanacDocumentStatus = Schemas['DocumentStatus']
export type AlmanacVersion = Schemas['DocumentVersionResource']
export type AlmanacChunk = Schemas['DocumentChunkResource']
export type AlmanacEvalSet = Schemas['EvalSetResource']
export type AlmanacEvalRun = Schemas['EvalRunResource']
export type AlmanacGeneration = Schemas['IndexGenerationResource']
export type AlmanacGenerationStatus = AlmanacGeneration['status']
export type AlmanacRetrievalMode = Schemas['RetrievalMode']
export type AlmanacExpansion = Schemas['Expansion']

/** `documents.index`'s query parameters. */
export type AlmanacDocumentsQuery = NonNullable<operations['almanac.documents.index']['parameters']['query']>

/** What `collections.filters` answers: each filter's values with document counts. */
export type AlmanacFilterValues = operations['almanac.collections.filters']['responses'][200]['content']['application/json']

/** What `documents.ingest` answers. */
export type AlmanacIngestOutcome = operations['almanac.documents.ingest']['responses'][202]['content']['application/json']

/** What `generations.compare` answers. */
export type AlmanacComparison = operations['almanac.generations.compare']['responses'][200]['content']['application/json']

/** A facet: the values of one filter, each with how many documents hold it. */
export type AlmanacFacets = Record<string, { value: string, documents: number }[]>

/**
 * A passage, as `Passage::toArray()` answers it (the document types it as
 * an open object): one chunk, or a matched chunk expanded to its
 * neighbours or section, with its pages and citation. `n` numbers a
 * retrieved passage from 1.
 */
export interface AlmanacPassage {
  n?: number
  chunk: string
  document: string
  title: string
  version: string
  text: string
  truncated: boolean
  section: string[]
  kind: string
  pages: { start: number, end: number }
  page_url: string | null
  citation: { label: string, url: string | null }
  chunks?: string[]
  highlights?: string[]
}

/** A ranked document of a search, as `DocumentResult::toArray()` answers it. */
export interface AlmanacSearchResult {
  document: string
  title: string
  collection: string
  file_url: string | null
  score: number
  owners: Record<string, string[]>
  terms: Record<string, string[]>
  updated_at: string | null
  passages: AlmanacPassage[]
}

/** What `search` answers, as `SearchDocumentsResult::toArray()` builds it. */
export interface AlmanacSearchAnswer {
  search_id: string
  collection: string
  results: AlmanacSearchResult[]
  facets: AlmanacFacets
  truncated_facets: string[]
  mode: string | null
  reranked: boolean
  page: number
  size: number
  rerank_failed?: boolean
}

/** What `retrieve` answers, as `RetrievePassagesResult::toArray()` builds it. */
export interface AlmanacRetrieveAnswer {
  search_id: string
  collection: string
  passages: AlmanacPassage[]
  sources: { document: string, title: string, url: string | null }[]
  truncated: boolean
  mode: string
  reranked: boolean
  context?: string
  rerank_failed?: boolean
}

/** A page of a resource, as `documents.index` and `documents.chunks` answer. */
export interface AlmanacPage<T> {
  data: T[]
  meta: { current_page: number, last_page: number, per_page: number, total: number }
}

/** The publication states a document can be in. */
export const ALMANAC_DOCUMENT_STATUSES = ['draft', 'published', 'withdrawn'] as const

/** How search finds candidates. */
export const ALMANAC_MODES = ['hybrid', 'lexical', 'semantic', 'linear'] as const

/** How much context a retrieved passage brings back. */
export const ALMANAC_EXPANSIONS = ['none', 'neighbors', 'section'] as const

/** How many documents the library lists a page. */
export const ALMANAC_PAGE_SIZE = 25

/** How many chunks the document screen lists a page. */
export const ALMANAC_CHUNK_PAGE_SIZE = 50

/**
 * The Almanac client, signed by the app's auth adapter; null while the
 * integration is not active (the page then shows as unavailable).
 */
export function useAlmanac(): AlmanacClient | null {
  return useAtriumIntegration('almanac').client
}

/**
 * The layer path of a document's page: by its uuid, or by its slug and
 * collection (a search result carries only those), which the page resolves
 * to the document.
 */
export function almanacDocumentPath(id: string, collection?: string | null): string {
  const path = `/almanac/documents/${encodeURIComponent(id)}`

  return collection ? `${path}?collection=${encodeURIComponent(collection)}` : path
}

/** The pages a chunk or passage spans: "p. 3" or "pp. 3–5". */
export function almanacPages(pages: { start: number, end: number }): string {
  return pages.start === pages.end ? `p. ${pages.start}` : `pp. ${pages.start}–${pages.end}`
}

/** A section path as one line: "Installation › Adjusting › Backcheck". */
export function almanacSection(section: readonly string[]): string {
  return section.join(' › ')
}

export type AlmanacBadgeColor = 'success' | 'info' | 'warning' | 'error' | 'neutral' | 'primary'

/**
 * The colour of a document, version or generation status. The badge always
 * carries the status as text too (WCAG 1.4.1), so colour is never the only
 * signal.
 */
export function almanacStatusColor(status: string | null | undefined): AlmanacBadgeColor {
  switch (status) {
    case 'published':
    case 'live':
    case 'indexed':
    case 'match':
      return 'success'
    case 'building':
    case 'parsing':
    case 'parsed':
    case 'chunked':
    case 'pending':
      return 'info'
    case 'draft':
    case 'retired':
    case 'superseded':
      return 'neutral'
    case 'withdrawn':
    case 'missing-unpublished':
    case 'extra':
    case 'chunk-count-differs':
      return 'warning'
    case 'failed':
    case 'unparseable':
    case 'missing':
    case 'content-differs':
      return 'error'
    default:
      return 'neutral'
  }
}

/** A metric value as the evals screen shows it: three decimals, or the count as is. */
export function almanacMetric(value: unknown): string {
  if (typeof value !== 'number') {
    return '—'
  }

  return Number.isInteger(value) ? String(value) : value.toFixed(3)
}

/** A latency as the evals screen shows it: one decimal. */
export function almanacMs(value: unknown): string {
  return typeof value === 'number' ? value.toFixed(1) : '—'
}

/** A run's overall metrics (`metrics.overall`), by name. */
export function almanacOverall(run: Pick<AlmanacEvalRun, 'metrics'>): Record<string, unknown> {
  const overall = (run.metrics as { overall?: unknown }).overall

  return typeof overall === 'object' && overall !== null ? overall as Record<string, unknown> : {}
}

/** The data of an `openapi-fetch` answer, or an `AtriumIntegrationError` carrying its status and body. */
export function almanacData<T>(result: { data?: unknown, error?: unknown, response: Response }): T {
  if (!result.response.ok) {
    throw new AtriumIntegrationError(result.response.status, result.error)
  }

  return result.data as T
}

/**
 * A value the generated schema types too narrowly, sent as Almanac
 * validates it (`filters` and `boosts` are documented as lists of lists,
 * and validated as a map of a filter's name to its values).
 */
export function almanacLoosely<T>(value: unknown): T {
  return value as T
}

/** The message an error carries: the API's `message`, else the error's own. */
export function almanacMessage(error: unknown): string {
  const body = (error instanceof AtriumIntegrationError ? error.body : null) as { message?: unknown } | null

  return typeof body?.message === 'string' ? body.message : error instanceof Error ? error.message : String(error)
}

/**
 * Runs a request against Almanac. A 403 sets `forbidden`; any other failure
 * sets `message` (a 422's first field error, else the API's message).
 * `run()` resolves whether the request succeeded.
 */
export function useAlmanacAction() {
  const message = ref<string | null>(null)
  const forbidden = ref(false)
  const busy = ref(false)

  function reset(): void {
    message.value = null
    forbidden.value = false
  }

  async function run(action: () => Promise<unknown>): Promise<boolean> {
    busy.value = true
    reset()

    try {
      await action()
      return true
    } catch (error) {
      const body = (error instanceof AtriumIntegrationError ? error.body : null) as { errors?: Record<string, string[]> } | null

      if (atriumStatus(error) === 403) {
        forbidden.value = true
      } else {
        message.value = Object.values(body?.errors ?? {})[0]?.[0] ?? almanacMessage(error)
      }

      return false
    } finally {
      busy.value = false
    }
  }

  return { message, forbidden, busy, run, reset }
}
