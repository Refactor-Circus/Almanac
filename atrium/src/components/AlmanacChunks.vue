<script setup lang="ts">
import {
  ALMANAC_CHUNK_PAGE_SIZE,
  almanacData,
  almanacPages,
  almanacSection,
  useAlmanac,
  type AlmanacChunk,
  type AlmanacPage,
  type AlmanacVersion
} from './almanac'

/**
 * A document's stored chunks (`documents.chunks`), in reading order, a page
 * at a time: each with its kind, section path, the pages it cites and its
 * token count, then its text. The version shown is the current one unless
 * another is chosen.
 */
const props = defineProps<{ documentId: string, versions: AlmanacVersion[] }>()

const { t } = useI18n()
const client = useAlmanac()

const version = ref('')
const page = ref(1)
const chunks = shallowRef<AlmanacChunk[]>([])
const total = ref(0)
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)

const versionItems = computed(() => props.versions.map(item => ({ value: item.version, label: item.version })))

async function load(): Promise<void> {
  if (!client) {
    loaded.value = true
    return
  }

  try {
    const query: { per_page: number, version?: string, page?: number } = { per_page: ALMANAC_CHUNK_PAGE_SIZE }

    if (version.value !== '') {
      query.version = version.value
    }

    if (page.value > 1) {
      query.page = page.value
    }

    const answer = almanacData<AlmanacPage<AlmanacChunk>>(await client.GET('/documents/{document}/chunks', { params: { path: { document: props.documentId }, query } }))

    chunks.value = answer.data
    total.value = answer.meta.total
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
    chunks.value = []
  } finally {
    loaded.value = true
  }
}

async function chooseVersion(value: unknown): Promise<void> {
  version.value = typeof value === 'string' ? value : ''
  page.value = 1
  await load()
}

async function goTo(target: number): Promise<void> {
  page.value = target
  await load()
}

void load()
</script>

<template>
  <UCard data-testid="almanac-chunks">
    <template #header>
      <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 class="font-medium">{{ t('almanac.chunks.title') }}</h2>
        <UFormField :label="t('almanac.chunks.version')" name="version" class="min-w-48">
          <AtriumSelect :model-value="version" :items="versionItems" :blank="t('almanac.chunks.current_version')" class="w-full" data-testid="almanac-chunk-version" @update:model-value="chooseVersion" />
        </UFormField>
      </div>
    </template>

    <AtriumNoAccess v-if="forbidden" compact />

    <USkeleton v-else-if="!loaded" class="h-24" />

    <AtriumState v-else-if="failed" kind="error" compact :title="t('almanac.chunks.load_failed')" data-testid="almanac-chunks-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" @click="load()" />
    </AtriumState>

    <UEmpty v-else-if="chunks.length === 0" icon="i-lucide-blocks" :title="t('almanac.chunks.none')" variant="naked" size="sm" data-testid="almanac-no-chunks" />

    <div v-else class="flex flex-col gap-4">
      <p class="text-sm text-muted" data-testid="almanac-chunk-count">{{ t('almanac.chunks.count', total) }}</p>

      <ol class="flex flex-col gap-3">
        <li v-for="chunk in chunks" :key="chunk.chunk" class="flex flex-col gap-1 rounded-md border border-default p-3" data-testid="almanac-chunk">
          <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
            <span class="font-mono">#{{ chunk.ordinal }}</span>
            <UBadge color="neutral" variant="outline" size="sm" :label="chunk.kind" />
            <span v-if="chunk.section.length > 0" data-testid="almanac-chunk-section">{{ almanacSection(chunk.section) }}</span>
            <span data-testid="almanac-chunk-pages">{{ almanacPages(chunk.pages) }}</span>
            <span>{{ t('almanac.chunks.tokens', chunk.token_count) }}</span>
          </div>
          <p class="whitespace-pre-line text-sm">{{ chunk.text }}</p>
          <p class="font-mono text-xs text-muted">{{ chunk.chunk }}</p>
        </li>
      </ol>

      <UPagination
        v-if="total > ALMANAC_CHUNK_PAGE_SIZE"
        :page="page"
        :total="total"
        :items-per-page="ALMANAC_CHUNK_PAGE_SIZE"
        class="self-end"
        data-testid="almanac-chunk-pagination"
        @update:page="goTo"
      />
    </div>
  </UCard>
</template>
