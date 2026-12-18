<script setup lang="ts">
import { almanacMetric, almanacOverall } from './almanac'
import { useAlmanacLatestEvalRun } from './useAlmanacWidgets'

/**
 * The `almanac.latest-eval-run` widget: the newest run of any eval set,
 * with its set's primary metric, what it ran against and when, linking to
 * the set's runs. PHP sends it `data: {}`.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t, locale } = useI18n()
const { data: latest, status, forbidden } = useAlmanacLatestEvalRun()

const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="almanac-latest-eval-run">
    <p class="text-sm font-medium">{{ t('almanac.widgets.latest_eval_run') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="status !== 'success' && latest === null" class="h-10" />

    <UEmpty
      v-else-if="latest === null"
      icon="i-lucide-flask-conical"
      :title="t('almanac.widgets.no_runs')"
      size="xs"
      variant="naked"
      data-testid="almanac-no-runs"
    />

    <div v-else class="flex flex-col gap-1 text-sm" data-testid="almanac-latest-run">
      <ULink :to="`/almanac/evals?set=${encodeURIComponent(latest.set.set)}`" class="font-medium underline-offset-2 hover:underline">{{ latest.set.set }}</ULink>
      <span class="flex items-baseline gap-2">
        <span class="text-muted">{{ latest.set.primary_metric }}</span>
        <span class="text-lg font-semibold tabular-nums" data-testid="almanac-latest-primary">{{ almanacMetric(almanacOverall(latest.run)[latest.set.primary_metric]) }}</span>
      </span>
      <span class="text-muted">{{ t('almanac.widgets.ran_against', { target: latest.run.target, at: dates.format(new Date(latest.run.created_at)) }) }}</span>
    </div>
  </div>
</template>
