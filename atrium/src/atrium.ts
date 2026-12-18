// Not built (decided during build, pending owner review):
// - Writes beyond ingest and point (spec "Out of scope"): registering,
//   editing, withdrawing, deleting or purging documents
//   (`documents.store`, `documents.update`, `documents.withdraw`,
//   `documents.destroy`, `documents.purge`), importing eval sets and running
//   them (`evals.store`, `evals.runs.store`), recording judgments
//   (`evals.judgments`), and creating or retiring generations
//   (`generations.store`, `generations.retire`) stay on the API, MCP and
//   console.
// - Reading a passage or page in context (`chunks.show`,
//   `documents.pages.show`): citations link to the cited page of the file
//   (`page_url`) instead.
// - The audit history (`history.index`): Keen's own history screens cover it.
// - Choosing the point gate's baseline run (`baseline` on
//   `generations.point`): the gate uses its default; "Skip the eval gate"
//   sends `force`.
// - Search options beyond the playground's: date ranges, phrases,
//   highlights, boxes, paging, `top_k`, `max_per_document`, `token_budget`
//   and the `context` format of `retrieve`.

import AlmanacLatestEvalRun from './components/AlmanacLatestEvalRun.vue'
import AlmanacLibraryOverview from './components/AlmanacLibraryOverview.vue'
import AlmanacLiveGeneration from './components/AlmanacLiveGeneration.vue'
import { searchAlmanacDocuments } from './components/search'
import './atrium.css'
import { defineAtriumModule, mergeAtriumMessages } from '@refactor-circus/atrium'
import almanac_en from './locales/almanac.en.json'
import { routes } from './routes'

/**
 * Almanac (refactor-circus/almanac): the document library and its hybrid
 * search. Its pages call Almanac's API through
 * `useAtriumIntegration('almanac')`; its three widgets read the collections,
 * generations and eval runs; its search source finds documents in ⌘K. It
 * declares no settings panel, extension or live nav resolver.
 */
export const screens: Record<string, string> = {
  'almanac.library': 'almanac-library',
  'almanac.document': 'almanac-documents-document',
  'almanac.search': 'almanac-search',
  'almanac.evals': 'almanac-evals',
  'almanac.generations': 'almanac-generations'
}

/**
 * Almanac's Atrium module: everything above, registered while the almanac
 * integration is active.
 */
export default defineAtriumModule({
  key: 'almanac',
  routes,
  screens,
  widgets: {
    'almanac.library-overview': AlmanacLibraryOverview,
    'almanac.live-generation': AlmanacLiveGeneration,
    'almanac.latest-eval-run': AlmanacLatestEvalRun
  },
  searchSources: {
    'almanac': searchAlmanacDocuments
  },
  messages: { en: mergeAtriumMessages(almanac_en) }
})
