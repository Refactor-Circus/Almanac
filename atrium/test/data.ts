import type { components } from '../../client/src/schema'
import type { AlmanacPassage, AlmanacRetrieveAnswer, AlmanacSearchAnswer, AlmanacSearchResult } from '../src/components/almanac'
import type { AtriumIntegrationScreenData } from '@refactor-circus/atrium'
import type { PackageCall } from '@refactor-circus/atrium/testing'

/*
 * Almanac payloads for the screen and widget suites, each typed with
 * `satisfies` against the `components` of Almanac's generated schema, or,
 * where the schema types a result as an open object, against the shapes
 * Almanac's PHP result classes answer (`Passage`, `DocumentResult`,
 * `SearchDocumentsResult`, `RetrievePassagesResult`).
 */

type Schemas = components['schemas']

export const DOCUMENT_ID = '9d3c1b2a-0000-4000-8000-000000000001'
export const OTHER_DOCUMENT_ID = '9d3c1b2a-0000-4000-8000-000000000002'
export const GENERATION_ID = '9d3c1b2a-0000-4000-8000-0000000000a1'
export const BUILDING_ID = '9d3c1b2a-0000-4000-8000-0000000000a2'

const at = '2026-12-01T10:00:00+00:00'

export const manuals = {
  collection: 'manuals',
  label: 'Manuals',
  kind: 'documents',
  languages: ['en'],
  default: true,
  filters: [
    { key: 'team', parameter: 'team', label: 'Team', type: 'owner', mode: 'filter' },
    { key: 'product', parameter: 'product', label: 'Product', type: 'taxonomy', mode: 'boost' }
  ],
  tool: null
} satisfies Schemas['CollectionResource']

export const people = {
  collection: 'people',
  label: 'People',
  kind: 'directory',
  languages: ['en', 'de'],
  default: false,
  filters: [],
  tool: 'search-people-tool'
} satisfies Schemas['CollectionResource']

export const filterValues = {
  collection: 'manuals',
  facets: {
    team: [{ value: 'doors', documents: 4 }, { value: 'locks', documents: 2 }],
    product: [{ value: 'closer', documents: 3 }]
  },
  truncated_facets: []
}

export const document = {
  id: DOCUMENT_ID,
  document: 'closer-install',
  collection: 'manuals',
  title: 'Door closer installation',
  description: 'How to fit and adjust a door closer.',
  language: 'en',
  source_type: 'tarmac',
  file_url: 'https://files.test/closer.pdf',
  mime_type: 'application/pdf',
  status: 'published',
  visibility: 'internal',
  version: 'v2',
  version_status: 'indexed',
  chunk_count: 12,
  owners: { team: ['Doors'] },
  terms: { product: ['closer'] },
  effective_at: null,
  expires_at: null,
  external_source: 'erp',
  external_id: 'DOC-17',
  updated_at: at,
  deleted_at: null
} satisfies Schemas['DocumentResource']

export const draft = {
  ...document,
  id: OTHER_DOCUMENT_ID,
  document: 'lock-guide',
  title: 'Lock guide',
  status: 'draft',
  visibility: 'public',
  version: null,
  version_status: null,
  chunk_count: null
} satisfies Schemas['DocumentResource']

export const version = {
  version: 'v2',
  status: 'indexed',
  parser: 'landingai',
  chunker: 'structured',
  tarmac_document: 'tarmac-1',
  tarmac_parse: 'parse-1',
  page_count: 8,
  chunk_count: 12,
  chunks_written: 12,
  failure: null,
  parsed_at: at,
  chunked_at: at,
  indexed_at: at,
  created_at: at
} satisfies Schemas['DocumentVersionResource']

export const failedVersion = {
  ...version,
  version: 'v1',
  status: 'failed',
  chunks_written: 0,
  failure: 'The parse never settled.',
  indexed_at: null
} satisfies Schemas['DocumentVersionResource']

export const chunk = {
  chunk: 'closer-install:v2:3',
  ordinal: 3,
  kind: 'text',
  section: ['Installation', 'Adjusting', 'Backcheck'],
  pages: { start: 4, end: 5 },
  token_count: 210,
  context: 'Door closer installation › Installation › Adjusting › Backcheck',
  text: 'Turn the backcheck valve clockwise to slow the door.'
} satisfies Schemas['DocumentChunkResource']

export const passage = {
  chunk: 'closer-install:v2:3',
  document: 'closer-install',
  title: 'Door closer installation',
  version: 'v2',
  text: 'Turn the backcheck valve clockwise to slow the door.',
  truncated: false,
  section: ['Installation', 'Adjusting', 'Backcheck'],
  kind: 'text',
  pages: { start: 4, end: 5 },
  page_url: 'https://files.test/closer.pdf#page=4',
  citation: { label: 'Door closer installation, pp. 4–5 § Backcheck', url: 'https://files.test/closer.pdf#page=4' }
} satisfies AlmanacPassage

export const result = {
  document: 'closer-install',
  title: 'Door closer installation',
  collection: 'manuals',
  file_url: 'https://files.test/closer.pdf',
  score: 12.3456,
  owners: { team: ['Doors'] },
  terms: { product: ['closer'] },
  updated_at: at,
  passages: [passage]
} satisfies AlmanacSearchResult

export const searchAnswer = {
  search_id: 'search-1',
  collection: 'manuals',
  results: [result],
  facets: { team: [{ value: 'doors', documents: 1 }] },
  truncated_facets: [],
  mode: 'hybrid',
  reranked: true,
  page: 1,
  size: 10
} satisfies AlmanacSearchAnswer

export const retrieveAnswer = {
  search_id: 'search-2',
  collection: 'manuals',
  passages: [{ n: 1, ...passage }],
  sources: [{ document: 'closer-install', title: 'Door closer installation', url: 'https://files.test/closer.pdf' }],
  truncated: true,
  mode: 'lexical',
  reranked: false
} satisfies AlmanacRetrieveAnswer

export const evalSet = {
  set: 'door-hardware',
  collection: 'manuals',
  description: 'Questions fitters ask.',
  level: 'document',
  primary_metric: 'ndcg@10',
  queries: 40,
  created_at: at
} satisfies Schemas['EvalSetResource']

export const otherSet = {
  ...evalSet,
  set: 'locks',
  description: null,
  level: 'chunk',
  primary_metric: 'recall@20',
  queries: 12
} satisfies Schemas['EvalSetResource']

export const evalRun = {
  id: 'run-2',
  target: 'almanac',
  generation: 'almanac_20261201',
  settings: { mode: 'hybrid', rerank: false },
  metrics: {
    overall: { 'ndcg@10': 0.8123, 'recall@100': 0.95, 'mrr@10': 0.7, 'hit@10': 1, 'judged@10': 0.9, 'latency_p50_ms': 12.5, 'latency_p95_ms': 40.25, 'queries': 40 },
    by_kind: {}
  },
  created_at: '2026-12-10T09:00:00+00:00'
} satisfies Schemas['EvalRunResource']

export const olderRun = {
  ...evalRun,
  id: 'run-1',
  target: 'almanac_20261101',
  generation: null,
  metrics: { overall: { 'recall@20': 0.5, 'queries': 12 }, by_kind: {} },
  created_at: '2026-12-02T09:00:00+00:00'
} satisfies Schemas['EvalRunResource']

export const liveGeneration = {
  id: GENERATION_ID,
  name: 'almanac_20261201',
  alias: 'almanac',
  status: 'live',
  pipeline_hash: 'a1b2c3d4e5f6a7b8c9d0',
  pointed_at: '2026-12-02T08:00:00+00:00',
  retired_at: null,
  notes: null,
  created_at: at
} satisfies Schemas['IndexGenerationResource']

export const buildingGeneration = {
  ...liveGeneration,
  id: BUILDING_ID,
  name: 'almanac_20261215',
  status: 'building',
  pointed_at: null,
  notes: 'New chunker',
  created_at: '2026-12-15T08:00:00+00:00'
} satisfies Schemas['IndexGenerationResource']

export const comparison = {
  summary: { 'content-differs': 1, 'match': 5, 'missing': 1 },
  documents: [
    { key: DOCUMENT_ID, slug: 'closer-install', status: 'content-differs', from: 12, to: 12 },
    { key: OTHER_DOCUMENT_ID, slug: 'lock-guide', status: 'missing', from: 4, to: 0 },
    { key: '9d3c1b2a-0000-4000-8000-000000000003', slug: 'hinges', status: 'match', from: 3, to: 3 }
  ],
  truncated: false
}

/** A page of a resource, as `documents.index` and `documents.chunks` answer. */
export function page<T>(data: T[], total = data.length, perPage = 25) {
  return {
    data,
    links: { first: null, last: null, prev: null, next: null },
    meta: { current_page: 1, from: data.length > 0 ? 1 : null, last_page: Math.max(1, Math.ceil(total / perPage)), path: '/', per_page: perPage, to: data.length, total, links: [] }
  }
}

/** An `atrium.screens.show` payload with no extensions. */
export function screenPayload(key: string, kind: 'list' | 'detail', path: string, record: string | null = null): AtriumIntegrationScreenData {
  return { key, kind, path, subject_type: null, record, open_tab: 'overview', tabs: [], sections: {}, rows: {} } as AtriumIntegrationScreenData
}

/** The calls `calls` holds for a method and a route template. */
export function requests(calls: readonly PackageCall[], method: string, route: string): PackageCall[] {
  return calls.filter(call => call.method === method && call.route === route)
}
