<script setup lang="ts">
import AlmanacNotices from './AlmanacNotices.vue'
import AlmanacPassage from './AlmanacPassage.vue'
import {
  ALMANAC_EXPANSIONS,
  ALMANAC_MODES,
  almanacData,
  almanacDocumentPath,
  almanacLoosely,
  useAlmanac,
  useAlmanacAction,
  type AlmanacCollection,
  type AlmanacExpansion,
  type AlmanacFacets,
  type AlmanacFilterValues,
  type AlmanacRetrievalMode,
  type AlmanacRetrieveAnswer,
  type AlmanacSearchAnswer
} from './almanac'

/**
 * The body of `almanac.search`, a playground for Almanac's retrieval: a
 * query run as a document search (`search`: ranked documents with their best
 * passages and facet counts) or a passage retrieval (`retrieve`: numbered
 * passages with citations and their sources), in a chosen collection, mode
 * (`hybrid`, `lexical`, `semantic` or `linear`) and with reranking on or
 * off. The collection's filters (`collections.filters`) are offered with
 * their values and counts: a filter-mode filter restricts the results, a
 * boost-mode one ranks its values higher. What ran is announced in a status
 * region; a refusal or failure in an alert region.
 */
const { t } = useI18n()
const client = useAlmanac()
const action = useAlmanacAction()

type Kind = 'documents' | 'passages'

const form = reactive({
  kind: 'documents' as Kind,
  query: '',
  collection: '',
  mode: '',
  rerank: false,
  expand: 'none' as AlmanacExpansion
})

const collections = shallowRef<AlmanacCollection[]>([])
const facets = shallowRef<AlmanacFacets>({})
/** The values chosen for each filter, by the filter's key. */
const chosen = ref<Record<string, string[]>>({})
const searched = shallowRef<AlmanacSearchAnswer | null>(null)
const retrieved = shallowRef<AlmanacRetrieveAnswer | null>(null)

const kindItems = computed(() => [
  { value: 'documents', label: t('almanac.search.kind_documents') },
  { value: 'passages', label: t('almanac.search.kind_passages') }
])
const collectionItems = computed(() => collections.value.map(collection => ({ value: collection.collection, label: collection.label })))
const modeItems = computed(() => ALMANAC_MODES.map(mode => ({ value: mode, label: t(`almanac.mode.${mode}`) })))
const expandItems = computed(() => ALMANAC_EXPANSIONS.map(expand => ({ value: expand, label: t(`almanac.expand.${expand}`) })))

/** The collection searched: the chosen one, else the default. */
const collection = computed<AlmanacCollection | null>(() => collections.value.find(item => form.collection === '' ? item.default : item.collection === form.collection) ?? null)

/** The collection's filters that hold values, each with its values as checkbox items. */
const filterGroups = computed(() => (collection.value?.filters ?? [])
  .map(filter => ({
    filter,
    items: (facets.value[filter.key] ?? []).map(facet => ({ value: facet.value, label: t('almanac.search.facet_value', { value: facet.value, count: facet.documents }) }))
  }))
  .filter(group => group.items.length > 0))

/** What ran, for the status region. */
const summary = computed(() => {
  if (searched.value) {
    return t('almanac.search.found_documents', { count: searched.value.results.length, mode: modeLabel(searched.value.mode) }, searched.value.results.length)
  }

  if (retrieved.value) {
    return t('almanac.search.found_passages', { count: retrieved.value.passages.length, mode: modeLabel(retrieved.value.mode) }, retrieved.value.passages.length)
  }

  return ''
})

const reranked = computed(() => searched.value?.reranked ?? retrieved.value?.reranked ?? false)
const rerankFailed = computed(() => searched.value?.rerank_failed ?? retrieved.value?.rerank_failed ?? false)

function modeLabel(mode: string | null): string {
  return mode !== null && (ALMANAC_MODES as readonly string[]).includes(mode) ? t(`almanac.mode.${mode}`) : t('almanac.search.default_mode')
}

async function loadCollections(): Promise<void> {
  if (!client) {
    return
  }

  try {
    collections.value = almanacData<{ data: AlmanacCollection[] }>(await client.GET('/collections')).data
  } catch (error) {
    action.forbidden.value = atriumStatus(error) === 403
  }

  await loadFacets()
}

/** The values of the searched collection's filters, with document counts. */
async function loadFacets(): Promise<void> {
  chosen.value = {}
  facets.value = {}

  if (!client || collection.value === null) {
    return
  }

  try {
    facets.value = almanacData<AlmanacFilterValues>(await client.GET('/collections/{collection}/filters', { params: { path: { collection: collection.value.collection } } })).facets
  } catch {
    // The playground still searches; it just offers no filter values.
    facets.value = {}
  }
}

async function chooseCollection(value: unknown): Promise<void> {
  form.collection = typeof value === 'string' ? value : ''
  await loadFacets()
}

/** The chosen values of the filters in `mode`, by the name the API takes. */
function chosenIn(mode: 'filter' | 'boost'): Record<string, string[]> {
  return Object.fromEntries((collection.value?.filters ?? [])
    .filter(filter => filter.mode === mode && (chosen.value[filter.key]?.length ?? 0) > 0)
    .map(filter => [filter.parameter, chosen.value[filter.key]!]))
}

function setChosen(key: string, values: unknown): void {
  chosen.value = { ...chosen.value, [key]: Array.isArray(values) ? values.filter((value): value is string => typeof value === 'string') : [] }
}

async function run(): Promise<void> {
  if (!client) {
    return
  }

  const shared = {
    query: form.query.trim(),
    rerank: form.rerank,
    filters: almanacLoosely<string[][]>(chosenIn('filter')),
    boosts: almanacLoosely<string[][]>(chosenIn('boost')),
    ...(form.collection !== '' ? { collection: form.collection } : {}),
    ...((ALMANAC_MODES as readonly string[]).includes(form.mode) ? { mode: form.mode as AlmanacRetrievalMode } : {})
  }

  searched.value = null
  retrieved.value = null

  await action.run(async () => {
    if (form.kind === 'passages') {
      retrieved.value = almanacData<AlmanacRetrieveAnswer>(await client.POST('/retrieve', { body: { ...shared, expand: form.expand } }))
    } else {
      const answer = almanacData<AlmanacSearchAnswer>(await client.POST('/search', { body: { ...shared, query: shared.query === '' ? null : shared.query } }))

      searched.value = answer
      facets.value = { ...facets.value, ...answer.facets }
    }
  })
}

void loadCollections()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="almanac-search">
    <UCard>
      <UForm :state="form" role="search" :aria-label="t('almanac.search.form_label')" class="flex flex-col gap-4" data-testid="almanac-search-form" @submit="run">
        <URadioGroup v-model="form.kind" :legend="t('almanac.search.kind')" :items="kindItems" orientation="horizontal" data-testid="almanac-search-kind" />

        <UFormField :label="t('almanac.search.query')" name="query">
          <UInput v-model="form.query" type="search" class="w-full" data-testid="almanac-search-query" />
        </UFormField>

        <div class="grid items-start gap-3 sm:grid-cols-3">
          <UFormField :label="t('almanac.search.collection')" name="collection">
            <AtriumSelect :model-value="form.collection" :items="collectionItems" :blank="t('almanac.search.default_collection')" class="w-full" data-testid="almanac-search-collection" @update:model-value="chooseCollection" />
          </UFormField>
          <UFormField :label="t('almanac.search.mode')" name="mode">
            <AtriumSelect v-model="form.mode" :items="modeItems" :blank="t('almanac.search.default_mode')" class="w-full" data-testid="almanac-search-mode" />
          </UFormField>
          <UFormField v-if="form.kind === 'passages'" :label="t('almanac.search.expand')" name="expand">
            <AtriumSelect v-model="form.expand" :items="expandItems" class="w-full" data-testid="almanac-search-expand" />
          </UFormField>
        </div>

        <UCheckbox v-model="form.rerank" :label="t('almanac.search.rerank')" :description="t('almanac.search.rerank_hint')" data-testid="almanac-search-rerank" />

        <div v-if="filterGroups.length > 0" class="grid gap-4 sm:grid-cols-2" data-testid="almanac-search-filters">
          <UCheckboxGroup
            v-for="group in filterGroups"
            :key="group.filter.key"
            :model-value="chosen[group.filter.key] ?? []"
            :legend="group.filter.mode === 'boost' ? t('almanac.search.boost_legend', { label: group.filter.label }) : group.filter.label"
            :items="group.items"
            :data-testid="`almanac-search-filter-${group.filter.key}`"
            @update:model-value="setChosen(group.filter.key, $event)"
          />
        </div>

        <UButton type="submit" icon="i-lucide-search" class="self-start" :label="form.kind === 'passages' ? t('almanac.search.retrieve') : t('almanac.search.submit')" :loading="action.busy.value" data-testid="almanac-search-submit" />
      </UForm>
    </UCard>

    <div role="status" aria-live="polite" class="flex flex-col gap-2 empty:hidden" data-testid="almanac-results-status">
      <p v-if="summary" class="text-sm font-medium" data-testid="almanac-results-summary">
        {{ summary }}<template v-if="reranked"> · {{ t('almanac.search.reranked') }}</template>
      </p>
      <UAlert v-if="rerankFailed" color="warning" variant="subtle" icon="i-lucide-triangle-alert" :title="t('almanac.search.rerank_failed')" data-testid="almanac-rerank-failed" />
    </div>

    <AlmanacNotices :message="action.message.value" :forbidden="action.forbidden.value" />

    <section v-if="searched" :aria-label="t('almanac.search.results')" class="flex flex-col gap-3" data-testid="almanac-results">
      <UEmpty v-if="searched.results.length === 0" icon="i-lucide-search-x" :title="t('almanac.search.no_results')" variant="naked" data-testid="almanac-no-results" />
      <UCard v-for="result in searched.results" :key="`${result.collection}:${result.document}`" data-testid="almanac-result">
        <template #header>
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <ULink :to="almanacDocumentPath(result.document, result.collection)" class="font-medium underline-offset-2 hover:underline" data-testid="almanac-result-link">{{ result.title }}</ULink>
            <span class="text-xs text-muted">{{ result.collection }} · {{ t('almanac.search.score', { score: result.score.toFixed(3) }) }}</span>
          </div>
        </template>
        <ol class="flex flex-col gap-3">
          <li v-for="passage in result.passages" :key="passage.chunk">
            <AlmanacPassage :passage="passage" />
          </li>
        </ol>
      </UCard>
    </section>

    <section v-if="retrieved" :aria-label="t('almanac.search.passages')" class="flex flex-col gap-3" data-testid="almanac-passages">
      <UEmpty v-if="retrieved.passages.length === 0" icon="i-lucide-search-x" :title="t('almanac.search.no_passages')" variant="naked" data-testid="almanac-no-passages" />
      <ol v-else class="flex flex-col gap-3">
        <li v-for="passage in retrieved.passages" :key="passage.chunk">
          <UCard>
            <AlmanacPassage :passage="passage" />
          </UCard>
        </li>
      </ol>
      <p v-if="retrieved.truncated" class="text-sm text-muted" data-testid="almanac-passages-truncated">{{ t('almanac.search.truncated') }}</p>
      <UCard v-if="retrieved.sources.length > 0" data-testid="almanac-sources">
        <template #header>
          <h2 class="font-medium">{{ t('almanac.search.sources') }}</h2>
        </template>
        <ol class="flex list-decimal flex-col gap-1 pl-5 text-sm">
          <li v-for="source in retrieved.sources" :key="source.document" data-testid="almanac-source">
            <ULink v-if="source.url" :to="source.url" target="_blank" class="underline-offset-2 hover:underline">{{ source.title }}</ULink>
            <span v-else>{{ source.title }}</span>
          </li>
        </ol>
      </UCard>
    </section>
  </div>
</template>
