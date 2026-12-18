<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import AlmanacNotices from './AlmanacNotices.vue'
import AlmanacStatusBadge from './AlmanacStatusBadge.vue'
import {
  almanacData,
  useAlmanac,
  useAlmanacAction,
  type AlmanacComparison,
  type AlmanacGeneration
} from './almanac'

/**
 * The body of `almanac.generations`: the index generations newest first
 * (`generations.index`); pointing the alias at one (`generations.point`,
 * behind the eval gate unless forced); and comparing two indexes on a
 * sample of documents (`generations.compare`), the counts per outcome and
 * the documents that differ. Outcomes are announced in status regions;
 * refusals and failures (a 422 when the eval gate holds) in alert regions.
 */
const { t, locale } = useI18n()
const client = useAlmanac()
const pointing = useAlmanacAction()
const comparing = useAlmanacAction()

const generations = shallowRef<AlmanacGeneration[]>([])
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)

/** The generation about to be pointed at, with the point form open. */
const target = shallowRef<AlmanacGeneration | null>(null)
const force = ref(false)
const pointed = ref<string | null>(null)

const compareForm = reactive({ from: '', to: '', coverage_only: false })
const comparison = shallowRef<AlmanacComparison | null>(null)

const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))
const generationItems = computed(() => generations.value.map(generation => ({ value: generation.name, label: `${generation.name} (${t(`almanac.status.${generation.status}`)})` })))

const columns = computed<TableColumn<AlmanacGeneration>[]>(() => [
  { id: 'name', header: t('almanac.generations.name') },
  { id: 'status', header: t('almanac.generations.status') },
  { id: 'pipeline', header: t('almanac.generations.pipeline') },
  { id: 'pointed', header: t('almanac.generations.pointed_at') },
  { id: 'created', header: t('almanac.generations.created_at') },
  { id: 'actions', header: t('almanac.generations.actions') }
])

const differing = computed(() => (comparison.value?.documents ?? []).filter(document => document.status !== 'match'))

function dated(at: string | null | undefined): string {
  return at ? dates.value.format(new Date(at)) : '—'
}

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    generations.value = almanacData<{ data: AlmanacGeneration[] }>(await client.GET('/generations')).data
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
  } finally {
    loaded.value = true
  }
}

function startPoint(generation: AlmanacGeneration): void {
  target.value = generation
  force.value = false
  pointed.value = null
  pointing.reset()
}

function cancelPoint(): void {
  target.value = null
}

async function point(): Promise<void> {
  const generation = target.value

  if (!client || generation === null) {
    return
  }

  pointed.value = null

  if (await pointing.run(async () => almanacData(await client.POST('/generations/{generation}/point', {
    params: { path: { generation: generation.id } },
    body: force.value ? { force: true } : {}
  })))) {
    target.value = null
    pointed.value = t('almanac.generations.pointed', { name: generation.name, alias: generation.alias })
    await load()
  }
}

async function compare(): Promise<void> {
  if (!client) {
    return
  }

  comparison.value = null

  await comparing.run(async () => {
    comparison.value = almanacData<AlmanacComparison>(await client.POST('/generations/compare', {
      body: { from: compareForm.from, to: compareForm.to, coverage_only: compareForm.coverage_only }
    }))
  })
}

void load()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="almanac-generations">
    <AtriumNoAccess v-if="forbidden" />

    <USkeleton v-else-if="!loaded" class="h-32" />

    <AtriumState v-else-if="failed" kind="error" :title="t('almanac.generations.load_failed')" data-testid="almanac-load-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" data-testid="almanac-retry" @click="load()" />
    </AtriumState>

    <template v-else>
      <AlmanacNotices :notice="pointed" :message="target ? null : pointing.message.value" :forbidden="target ? false : pointing.forbidden.value" />

      <UTable :data="generations" :columns="columns" :caption="t('almanac.generations.title')" class="rounded-md border border-default" data-testid="almanac-generations-table">
        <template #empty>
          <UEmpty icon="i-lucide-layers" :title="t('almanac.generations.none')" variant="naked" data-testid="almanac-no-generations" />
        </template>
        <template #name-cell="{ row }">
          <span class="flex flex-col">
            <span class="font-mono text-xs font-medium">{{ row.original.name }}</span>
            <span class="text-xs text-muted">{{ t('almanac.generations.alias', { alias: row.original.alias }) }}</span>
            <span v-if="row.original.notes" class="text-xs text-muted">{{ row.original.notes }}</span>
          </span>
        </template>
        <template #status-cell="{ row }">
          <AlmanacStatusBadge :status="row.original.status" />
        </template>
        <template #pipeline-cell="{ row }">
          <span class="font-mono text-xs">{{ row.original.pipeline_hash.slice(0, 12) }}</span>
        </template>
        <template #pointed-cell="{ row }">
          {{ dated(row.original.pointed_at) }}
        </template>
        <template #created-cell="{ row }">
          {{ dated(row.original.created_at) }}
        </template>
        <template #actions-cell="{ row }">
          <UButton
            v-if="row.original.status === 'building'"
            size="sm"
            variant="outline"
            icon="i-lucide-arrow-right-left"
            :label="t('almanac.generations.point')"
            :aria-label="t('almanac.generations.point_at', { name: row.original.name })"
            data-testid="almanac-point"
            @click="startPoint(row.original)"
          />
        </template>
      </UTable>

      <UCard v-if="target" data-testid="almanac-point-card">
        <template #header>
          <h2 class="font-medium">{{ t('almanac.generations.point_at', { name: target.name }) }}</h2>
        </template>
        <UForm :state="{ force }" class="flex flex-col gap-3" data-testid="almanac-point-form" @submit="point">
          <p class="text-sm text-muted">{{ t('almanac.generations.point_description', { alias: target.alias }) }}</p>
          <UCheckbox v-model="force" :label="t('almanac.generations.force')" :description="t('almanac.generations.force_hint')" data-testid="almanac-point-force" />
          <div class="flex gap-2">
            <UButton type="submit" icon="i-lucide-check" :label="t('almanac.generations.point_confirm')" :loading="pointing.busy.value" data-testid="almanac-point-confirm" />
            <UButton color="neutral" variant="ghost" :label="t('almanac.cancel')" data-testid="almanac-point-cancel" @click="cancelPoint" />
          </div>
          <AlmanacNotices :message="pointing.message.value" :forbidden="pointing.forbidden.value" />
        </UForm>
      </UCard>

      <UCard data-testid="almanac-compare">
        <template #header>
          <h2 class="font-medium">{{ t('almanac.generations.compare') }}</h2>
        </template>
        <UForm :state="compareForm" class="flex flex-col gap-3" data-testid="almanac-compare-form" @submit="compare">
          <p class="text-sm text-muted">{{ t('almanac.generations.compare_description') }}</p>
          <div class="grid items-start gap-3 sm:grid-cols-2">
            <UFormField :label="t('almanac.generations.from')" name="from" required>
              <AtriumSelect v-model="compareForm.from" :items="generationItems" class="w-full" data-testid="almanac-compare-from" />
            </UFormField>
            <UFormField :label="t('almanac.generations.to')" name="to" required>
              <AtriumSelect v-model="compareForm.to" :items="generationItems" class="w-full" data-testid="almanac-compare-to" />
            </UFormField>
          </div>
          <UCheckbox v-model="compareForm.coverage_only" :label="t('almanac.generations.coverage_only')" data-testid="almanac-compare-coverage" />
          <UButton type="submit" icon="i-lucide-git-compare" class="self-start" :label="t('almanac.generations.compare_submit')" :loading="comparing.busy.value" data-testid="almanac-compare-submit" />
        </UForm>

        <div class="mt-4 flex flex-col gap-3">
          <div role="status" aria-live="polite" class="empty:hidden" data-testid="almanac-compare-status">
            <div v-if="comparison" class="flex flex-col gap-2" data-testid="almanac-comparison">
              <p class="text-sm font-medium">{{ t('almanac.generations.compared', { from: compareForm.from, to: compareForm.to }) }}</p>
              <ul class="flex flex-wrap gap-2">
                <li v-for="(count, status) in comparison.summary" :key="status" class="flex items-center gap-1 text-sm" data-testid="almanac-compare-summary">
                  <AlmanacStatusBadge :status="String(status)" />
                  <span class="tabular-nums">{{ count }}</span>
                </li>
              </ul>
              <p v-if="comparison.truncated" class="text-sm text-muted">{{ t('almanac.generations.compare_truncated') }}</p>
            </div>
          </div>
          <AlmanacNotices :message="comparing.message.value" :forbidden="comparing.forbidden.value" />

          <ul v-if="differing.length > 0" class="flex flex-col gap-1" :aria-label="t('almanac.generations.differing')" data-testid="almanac-compare-documents">
            <li v-for="document in differing" :key="document.key" class="flex flex-wrap items-center gap-2 text-sm" data-testid="almanac-compare-document">
              <span class="font-mono text-xs">{{ document.slug }}</span>
              <AlmanacStatusBadge :status="document.status" />
              <span class="text-xs text-muted">{{ t('almanac.generations.chunk_counts', { from: document.from, to: document.to }) }}</span>
            </li>
          </ul>
        </div>
      </UCard>
    </template>
  </div>
</template>
