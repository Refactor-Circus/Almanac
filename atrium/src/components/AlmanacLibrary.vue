<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import AlmanacStatusBadge from './AlmanacStatusBadge.vue'
import {
  ALMANAC_DOCUMENT_STATUSES,
  ALMANAC_PAGE_SIZE,
  almanacData,
  almanacDocumentPath,
  useAlmanac,
  type AlmanacCollection,
  type AlmanacDocument,
  type AlmanacDocumentsQuery,
  type AlmanacPage
} from './almanac'

/**
 * The body of `almanac.library`: the configured collections
 * (`collections.index`), each a filter for the documents below, and the
 * documents the user may see (`documents.index`: every one for managers,
 * else the published ones they may read), filtered by collection, status
 * and a title or slug search, a page at a time. The filters live in the
 * page's query (`?collection=manuals&status=published`), so a link can open
 * a filtered list.
 */
const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const client = useAlmanac()

type FilterKey = 'collection' | 'status' | 'query'

function queryString(key: FilterKey): string {
  const value = route.query[key]

  return typeof value === 'string' ? value : ''
}

const filters = reactive({ collection: queryString('collection'), status: queryString('status'), query: queryString('query') })
/** The filters the list shows: what is typed applies only on submit. */
const applied = ref({ ...filters })
const page = ref(1)

const collections = shallowRef<AlmanacCollection[]>([])
const documents = shallowRef<AlmanacDocument[]>([])
const total = ref(0)
/** The first load has answered. */
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)

const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }))

const collectionItems = computed(() => collections.value.map(collection => ({ value: collection.collection, label: collection.label })))
const statusItems = computed(() => ALMANAC_DOCUMENT_STATUSES.map(status => ({ value: status, label: t(`almanac.status.${status}`) })))

const columns = computed<TableColumn<AlmanacDocument>[]>(() => [
  { id: 'title', header: t('almanac.library.document') },
  { id: 'collection', header: t('almanac.library.collection') },
  { id: 'status', header: t('almanac.library.status') },
  { id: 'version', header: t('almanac.library.version') },
  { id: 'chunks', header: t('almanac.library.chunks') },
  { id: 'updated', header: t('almanac.library.updated') }
])

function collectionLabel(key: string): string {
  return collections.value.find(collection => collection.collection === key)?.label ?? key
}

/** `documents.index`'s query: the applied filters that are set, and the page. */
function query(): AlmanacDocumentsQuery {
  const sent: AlmanacDocumentsQuery = { per_page: ALMANAC_PAGE_SIZE }

  if (applied.value.collection !== '') {
    sent.collection = applied.value.collection
  }

  if ((ALMANAC_DOCUMENT_STATUSES as readonly string[]).includes(applied.value.status)) {
    sent.status = applied.value.status as AlmanacDocument['status']
  }

  if (applied.value.query.trim() !== '') {
    sent.query = applied.value.query.trim()
  }

  if (page.value > 1) {
    sent.page = page.value
  }

  return sent
}

async function loadCollections(): Promise<void> {
  if (!client) {
    return
  }

  try {
    collections.value = almanacData<{ data: AlmanacCollection[] }>(await client.GET('/collections')).data
  } catch {
    // The documents load reports the failure; the filter just offers no collections.
    collections.value = []
  }
}

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    const answer = almanacData<AlmanacPage<AlmanacDocument>>(await client.GET('/documents', { params: { query: query() } }))

    documents.value = answer.data
    total.value = answer.meta.total
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
    documents.value = []
  } finally {
    loaded.value = true
  }
}

async function applyFilters(): Promise<void> {
  applied.value = { ...filters }
  page.value = 1

  const keys: FilterKey[] = ['collection', 'status', 'query']
  const kept = Object.fromEntries(Object.entries(route.query).filter(([key]) => !(keys as string[]).includes(key)))
  const set = Object.fromEntries(keys.filter(key => applied.value[key] !== '').map(key => [key, applied.value[key]]))

  await router.replace({ query: { ...kept, ...set } })
  await load()
}

async function showCollection(key: string): Promise<void> {
  filters.collection = key
  await applyFilters()
}

async function resetFilters(): Promise<void> {
  Object.assign(filters, { collection: '', status: '', query: '' })
  await applyFilters()
}

async function goTo(target: number): Promise<void> {
  page.value = target
  await load()
}

void loadCollections()
void load()
</script>

<template>
  <div class="flex flex-col gap-4" data-testid="almanac-library">
    <AtriumNoAccess v-if="forbidden" />

    <template v-else>
      <section v-if="collections.length > 0" :aria-label="t('almanac.library.collections')" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-testid="almanac-collections">
        <UCard v-for="collection in collections" :key="collection.collection" data-testid="almanac-collection">
          <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between gap-2">
              <h2 class="truncate font-medium">{{ collection.label }}</h2>
              <UBadge v-if="collection.default" color="primary" variant="subtle" :label="t('almanac.library.default')" />
            </div>
            <p class="text-sm text-muted">
              {{ t(`almanac.collection_kind.${collection.kind}`) }} · {{ collection.languages.join(', ') }}
            </p>
            <UButton
              size="sm"
              variant="outline"
              icon="i-lucide-filter"
              class="self-start"
              :label="t('almanac.library.show_documents')"
              :aria-label="t('almanac.library.show_documents_of', { collection: collection.label })"
              data-testid="almanac-show-collection"
              @click="showCollection(collection.collection)"
            />
          </div>
        </UCard>
      </section>

      <UForm :state="filters" role="search" :aria-label="t('almanac.library.filter_label')" class="grid items-start gap-3 sm:grid-cols-4" data-testid="almanac-filters" @submit="applyFilters">
        <UFormField :label="t('almanac.library.search')" name="query">
          <UInput v-model="filters.query" type="search" class="w-full" data-testid="almanac-filter-query" />
        </UFormField>
        <UFormField :label="t('almanac.library.collection')" name="collection">
          <AtriumSelect v-model="filters.collection" :items="collectionItems" :blank="t('almanac.library.all_collections')" class="w-full" data-testid="almanac-filter-collection" />
        </UFormField>
        <UFormField :label="t('almanac.library.status')" name="status">
          <AtriumSelect v-model="filters.status" :items="statusItems" :blank="t('almanac.library.all_statuses')" class="w-full" data-testid="almanac-filter-status" />
        </UFormField>
        <div class="mt-field-label flex gap-2">
          <UButton type="submit" variant="outline" icon="i-lucide-search" :label="t('almanac.library.filter')" data-testid="almanac-filter" />
          <UButton color="neutral" variant="ghost" icon="i-lucide-x" :label="t('almanac.library.reset')" data-testid="almanac-reset" @click="resetFilters" />
        </div>
      </UForm>

      <USkeleton v-if="!loaded" class="h-32" />

      <AtriumState v-else-if="failed" kind="error" :title="t('almanac.library.load_failed')" data-testid="almanac-load-error">
        <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" data-testid="almanac-retry" @click="load()" />
      </AtriumState>

      <template v-else>
        <UTable :data="documents" :columns="columns" :caption="t('almanac.library.documents')" class="rounded-md border border-default" data-testid="almanac-documents-table">
          <template #empty>
            <UEmpty icon="i-lucide-library" :title="t('almanac.library.none')" variant="naked" data-testid="almanac-no-documents" />
          </template>
          <template #title-cell="{ row }">
            <span class="flex flex-col">
              <ULink :to="almanacDocumentPath(row.original.id)" class="font-medium underline-offset-2 hover:underline" data-testid="almanac-document-link">
                {{ row.original.title }}
              </ULink>
              <span class="font-mono text-xs text-muted">{{ row.original.document }}</span>
            </span>
          </template>
          <template #collection-cell="{ row }">
            {{ collectionLabel(row.original.collection) }}
          </template>
          <template #status-cell="{ row }">
            <AlmanacStatusBadge :status="row.original.status" />
          </template>
          <template #version-cell="{ row }">
            <span class="flex flex-wrap items-center gap-1">
              <span class="font-mono text-xs">{{ row.original.version ?? '—' }}</span>
              <AlmanacStatusBadge v-if="row.original.version_status" :status="row.original.version_status" />
            </span>
          </template>
          <template #chunks-cell="{ row }">
            <span class="tabular-nums">{{ row.original.chunk_count ?? '—' }}</span>
          </template>
          <template #updated-cell="{ row }">
            {{ dates.format(new Date(row.original.updated_at)) }}
          </template>
        </UTable>

        <UPagination
          v-if="total > ALMANAC_PAGE_SIZE"
          :page="page"
          :total="total"
          :items-per-page="ALMANAC_PAGE_SIZE"
          class="self-end"
          data-testid="almanac-pagination"
          @update:page="goTo"
        />
      </template>
    </template>
  </div>
</template>
