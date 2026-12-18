<script setup lang="ts">
import type { AtriumDetailsItem } from '@refactor-circus/atrium'
import type { TableColumn } from '@refactor-circus/atrium/ui'
import AlmanacChunks from './AlmanacChunks.vue'
import AlmanacIngest from './AlmanacIngest.vue'
import AlmanacStatusBadge from './AlmanacStatusBadge.vue'
import {
  almanacData,
  useAlmanac,
  type AlmanacDocument,
  type AlmanacPage,
  type AlmanacVersion
} from './almanac'

/**
 * The body of `almanac.document`: one document (`documents.show`) and its
 * metadata, its content versions and where each is in ingest
 * (`documents.versions`), its stored chunks with their section path and
 * pages, and the ingest action. `documentId` is the document's uuid, or its
 * slug: with `collection` (a search result links that way) the slug is
 * looked up in that collection through `documents.index`, since
 * `documents.show` reads a bare slug in the default collection only.
 */
const props = defineProps<{ documentId: string, collection?: string | null }>()

const { t, locale } = useI18n()
const client = useAlmanac()

const document = shallowRef<AlmanacDocument | null>(null)
const versions = shallowRef<AlmanacVersion[]>([])
const loaded = ref(false)
const failed = ref(false)
const missing = ref(false)
const refused = ref(false)

/** The loaded document as a list of one, so it stays non-null in every slot. */
const shown = computed(() => document.value === null ? [] : [document.value])
const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))

const versionColumns = computed<TableColumn<AlmanacVersion>[]>(() => [
  { id: 'version', header: t('almanac.document.version') },
  { id: 'status', header: t('almanac.document.version_status') },
  { id: 'pages', header: t('almanac.document.page_count') },
  { id: 'chunks', header: t('almanac.document.chunks_written') },
  { id: 'pipeline', header: t('almanac.document.pipeline') },
  { id: 'indexed', header: t('almanac.document.indexed_at') }
])

function dated(at: string | null | undefined): string {
  return at ? dates.value.format(new Date(at)) : '—'
}

/** The uuid to load: the route's id, or the slug's document in `collection`. */
async function resolveId(): Promise<string | null> {
  if (!client || !props.collection) {
    return props.documentId
  }

  const answer = almanacData<AlmanacPage<AlmanacDocument>>(await client.GET('/documents', {
    params: { query: { collection: props.collection, query: props.documentId, per_page: 100 } }
  }))

  return answer.data.find(candidate => candidate.document === props.documentId && candidate.collection === props.collection)?.id ?? null
}

async function loadVersions(id: string): Promise<void> {
  if (!client) {
    return
  }

  versions.value = almanacData<{ data: AlmanacVersion[] }>(await client.GET('/documents/{document}/versions', { params: { path: { document: id } } })).data
}

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    const id = await resolveId()

    if (id === null) {
      missing.value = true
      return
    }

    document.value = almanacData<{ data: AlmanacDocument }>(await client.GET('/documents/{document}', { params: { path: { document: id } } })).data
    await loadVersions(document.value.id)
    failed.value = false
    missing.value = false
  } catch (error) {
    const status = atriumStatus(error)

    refused.value = status === 403
    missing.value = status === 404
    failed.value = status !== 403 && status !== 404
  } finally {
    loaded.value = true
  }
}

async function ingested(): Promise<void> {
  if (document.value) {
    await loadVersions(document.value.id).catch(() => undefined)
  }
}

/** Owners or terms as one line: "team: Doors, Hardware · region: EU". */
function valuesLine(values: Record<string, unknown>): string {
  return Object.entries(values)
    .map(([key, value]) => `${key}: ${Array.isArray(value) ? value.join(', ') : String(value)}`)
    .join(' · ') || '—'
}

function detailItems(item: AlmanacDocument): AtriumDetailsItem[] {
  return [
    { key: 'slug', label: t('almanac.document.slug'), value: item.document, mono: true },
    { key: 'collection', label: t('almanac.document.collection'), value: item.collection },
    { key: 'status', label: t('almanac.document.status') },
    { key: 'visibility', label: t('almanac.document.visibility'), value: t(`almanac.visibility.${item.visibility}`) },
    { key: 'language', label: t('almanac.document.language'), value: item.language },
    { key: 'source', label: t('almanac.document.source'), value: t(`almanac.source_type.${item.source_type}`) },
    { key: 'mime_type', label: t('almanac.document.mime_type'), value: item.mime_type ?? '—' },
    { key: 'file', label: t('almanac.document.file'), value: item.file_url ?? '—', href: item.file_url ?? undefined },
    { key: 'version', label: t('almanac.document.current_version'), value: item.version ?? '—', mono: true },
    { key: 'chunk_count', label: t('almanac.document.chunk_count'), value: item.chunk_count ?? '—' },
    { key: 'owners', label: t('almanac.document.owners'), value: valuesLine(item.owners) },
    { key: 'terms', label: t('almanac.document.terms'), value: valuesLine(item.terms) },
    { key: 'effective', label: t('almanac.document.effective_at'), value: dated(item.effective_at) },
    { key: 'expires', label: t('almanac.document.expires_at'), value: dated(item.expires_at) },
    { key: 'external', label: t('almanac.document.external'), value: [item.external_source, item.external_id].filter(Boolean).join(' · ') || '—' },
    { key: 'updated', label: t('almanac.document.updated_at'), value: dated(item.updated_at) },
    { key: 'id', label: t('almanac.document.id'), value: item.id, mono: true }
  ]
}

void load()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="almanac-document">
    <AtriumNoAccess v-if="refused" />

    <USkeleton v-else-if="!loaded" class="h-48" />

    <AtriumState v-else-if="missing" icon="i-lucide-search-x" :title="t('almanac.document.not_found')" data-testid="almanac-not-found">
      <UButton size="sm" variant="outline" icon="i-lucide-arrow-left" to="/almanac/library" :label="t('almanac.library.title')" />
    </AtriumState>

    <AtriumState v-else-if="failed || document === null" kind="error" :title="t('almanac.document.load_failed')" data-testid="almanac-load-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" data-testid="almanac-retry" @click="load()" />
    </AtriumState>

    <template v-else>
      <template v-for="item in shown" :key="item.id">
        <AtriumPageHeader :title="item.title" :description="item.description ?? null">
          <template #title>
            <span class="truncate" data-testid="almanac-document-title">{{ item.title }}</span>
          </template>
        </AtriumPageHeader>

        <UCard>
          <AtriumDetails :items="detailItems(item)" data-testid="almanac-details">
            <template #status>
              <AlmanacStatusBadge :status="item.status" />
            </template>
          </AtriumDetails>
        </UCard>

        <AlmanacIngest :document-id="item.id" @ingested="ingested" />

        <UCard data-testid="almanac-versions">
          <template #header>
            <h2 class="font-medium">{{ t('almanac.document.versions') }}</h2>
          </template>
          <UTable :data="versions" :columns="versionColumns" :caption="t('almanac.document.versions')" data-testid="almanac-versions-table">
            <template #empty>
              <UEmpty icon="i-lucide-file-clock" :title="t('almanac.document.no_versions')" variant="naked" size="sm" data-testid="almanac-no-versions" />
            </template>
            <template #version-cell="{ row }">
              <span class="font-mono text-xs">{{ row.original.version }}</span>
            </template>
            <template #status-cell="{ row }">
              <span class="flex flex-col gap-1">
                <AlmanacStatusBadge :status="row.original.status" />
                <span v-if="row.original.failure" class="text-xs text-error" data-testid="almanac-version-failure">{{ row.original.failure }}</span>
              </span>
            </template>
            <template #pages-cell="{ row }">
              <span class="tabular-nums">{{ row.original.page_count ?? '—' }}</span>
            </template>
            <template #chunks-cell="{ row }">
              <span class="tabular-nums">{{ t('almanac.document.chunks_of', { written: row.original.chunks_written, count: row.original.chunk_count }) }}</span>
            </template>
            <template #pipeline-cell="{ row }">
              <span class="text-xs text-muted">{{ [row.original.parser, row.original.chunker].filter(Boolean).join(' · ') || '—' }}</span>
            </template>
            <template #indexed-cell="{ row }">
              {{ dated(row.original.indexed_at) }}
            </template>
          </UTable>
        </UCard>

        <AlmanacChunks :document-id="item.id" :versions="versions" />
      </template>
    </template>
  </div>
</template>
