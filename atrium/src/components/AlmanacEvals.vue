<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import {
  almanacData,
  almanacMetric,
  almanacMs,
  almanacOverall,
  useAlmanac,
  type AlmanacEvalRun,
  type AlmanacEvalSet
} from './almanac'

/**
 * The body of `almanac.evals`: the eval sets (`evals.index`) and, for the
 * set chosen, its runs newest first with their overall metrics
 * (`evals.runs.index`): the set's primary metric, then the others the run
 * scored, its latency and how many queries ran. The chosen set lives in the
 * page's query (`?set=door-hardware`).
 */
const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const client = useAlmanac()

const sets = shallowRef<AlmanacEvalSet[]>([])
const runs = shallowRef<AlmanacEvalRun[]>([])
const chosen = ref(typeof route.query.set === 'string' ? route.query.set : '')
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)
const runsLoaded = ref(false)
const runsFailed = ref(false)

const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))
const set = computed(() => sets.value.find(item => item.set === chosen.value) ?? null)

/** The metrics a run shows besides its primary one (latency and query count have their own columns). */
const SEPARATE = ['latency_p50_ms', 'latency_p95_ms', 'queries']

const setColumns = computed<TableColumn<AlmanacEvalSet>[]>(() => [
  { id: 'set', header: t('almanac.evals.set') },
  { id: 'collection', header: t('almanac.evals.collection') },
  { id: 'level', header: t('almanac.evals.level') },
  { id: 'primary', header: t('almanac.evals.primary_metric') },
  { id: 'queries', header: t('almanac.evals.queries') },
  { id: 'runs', header: t('almanac.evals.runs') }
])

const runColumns = computed<TableColumn<AlmanacEvalRun>[]>(() => [
  { id: 'created', header: t('almanac.evals.ran_at') },
  { id: 'target', header: t('almanac.evals.target') },
  { id: 'primary', header: set.value?.primary_metric ?? t('almanac.evals.primary_metric') },
  { id: 'metrics', header: t('almanac.evals.other_metrics') },
  { id: 'latency', header: t('almanac.evals.latency') },
  { id: 'queries', header: t('almanac.evals.queries') }
])

function otherMetrics(run: AlmanacEvalRun): string {
  const primary = set.value?.primary_metric

  return Object.entries(almanacOverall(run))
    .filter(([name]) => name !== primary && !SEPARATE.includes(name))
    .map(([name, value]) => `${name} ${almanacMetric(value)}`)
    .join(' · ') || '—'
}

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    sets.value = almanacData<{ data: AlmanacEvalSet[] }>(await client.GET('/evals')).data
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
  } finally {
    loaded.value = true
  }

  if (set.value) {
    await loadRuns()
  }
}

async function loadRuns(): Promise<void> {
  runsLoaded.value = false

  if (!client || !set.value) {
    return
  }

  try {
    runs.value = almanacData<{ data: AlmanacEvalRun[] }>(await client.GET('/evals/{set}/runs', { params: { path: { set: set.value.set } } })).data
    runsFailed.value = false
  } catch {
    runs.value = []
    runsFailed.value = true
  } finally {
    runsLoaded.value = true
  }
}

async function choose(key: string): Promise<void> {
  chosen.value = key
  await router.replace({ query: { ...route.query, set: key } })
  await loadRuns()
}

void load()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="almanac-evals">
    <AtriumNoAccess v-if="forbidden" />

    <USkeleton v-else-if="!loaded" class="h-32" />

    <AtriumState v-else-if="failed" kind="error" :title="t('almanac.evals.load_failed')" data-testid="almanac-load-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" data-testid="almanac-retry" @click="load()" />
    </AtriumState>

    <template v-else>
      <UTable :data="sets" :columns="setColumns" :caption="t('almanac.evals.sets')" class="rounded-md border border-default" data-testid="almanac-sets-table">
        <template #empty>
          <UEmpty icon="i-lucide-flask-conical" :title="t('almanac.evals.no_sets')" variant="naked" data-testid="almanac-no-sets" />
        </template>
        <template #set-cell="{ row }">
          <span class="flex flex-col">
            <span class="font-medium">{{ row.original.set }}</span>
            <span v-if="row.original.description" class="text-xs text-muted">{{ row.original.description }}</span>
          </span>
        </template>
        <template #level-cell="{ row }">
          {{ t(`almanac.evals.level_${row.original.level}`) }}
        </template>
        <template #primary-cell="{ row }">
          <span class="font-mono text-xs">{{ row.original.primary_metric }}</span>
        </template>
        <template #queries-cell="{ row }">
          <span class="tabular-nums">{{ row.original.queries ?? '—' }}</span>
        </template>
        <template #runs-cell="{ row }">
          <UButton
            size="sm"
            :variant="row.original.set === chosen ? 'solid' : 'outline'"
            icon="i-lucide-list"
            :label="t('almanac.evals.show_runs')"
            :aria-label="t('almanac.evals.show_runs_of', { set: row.original.set })"
            :aria-pressed="row.original.set === chosen"
            data-testid="almanac-show-runs"
            @click="choose(row.original.set)"
          />
        </template>
      </UTable>

      <UCard v-if="set" data-testid="almanac-runs">
        <template #header>
          <h2 class="font-medium">{{ t('almanac.evals.runs_of', { set: set.set }) }}</h2>
        </template>

        <USkeleton v-if="!runsLoaded" class="h-24" />

        <AtriumState v-else-if="runsFailed" kind="error" compact :title="t('almanac.evals.runs_failed')" data-testid="almanac-runs-error">
          <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('almanac.retry')" @click="loadRuns()" />
        </AtriumState>

        <UTable v-else :data="runs" :columns="runColumns" :caption="t('almanac.evals.runs_of', { set: set.set })" data-testid="almanac-runs-table">
          <template #empty>
            <UEmpty icon="i-lucide-flask-conical" :title="t('almanac.evals.no_runs')" variant="naked" size="sm" data-testid="almanac-no-runs" />
          </template>
          <template #created-cell="{ row }">
            {{ dates.format(new Date(row.original.created_at)) }}
          </template>
          <template #target-cell="{ row }">
            <span class="flex flex-col">
              <span class="font-mono text-xs">{{ row.original.target }}</span>
              <span v-if="row.original.generation" class="text-xs text-muted">{{ t('almanac.evals.generation', { generation: row.original.generation }) }}</span>
            </span>
          </template>
          <template #primary-cell="{ row }">
            <span class="font-semibold tabular-nums" data-testid="almanac-run-primary">{{ almanacMetric(almanacOverall(row.original)[set.primary_metric]) }}</span>
          </template>
          <template #metrics-cell="{ row }">
            <span class="text-xs tabular-nums" data-testid="almanac-run-metrics">{{ otherMetrics(row.original) }}</span>
          </template>
          <template #latency-cell="{ row }">
            <span class="text-xs tabular-nums">{{ t('almanac.evals.latency_value', { p50: almanacMs(almanacOverall(row.original).latency_p50_ms), p95: almanacMs(almanacOverall(row.original).latency_p95_ms) }) }}</span>
          </template>
          <template #queries-cell="{ row }">
            <span class="tabular-nums">{{ almanacMetric(almanacOverall(row.original).queries) }}</span>
          </template>
        </UTable>
      </UCard>
    </template>
  </div>
</template>
