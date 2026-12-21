<script setup lang="ts">
import AlmanacStatusBadge from './AlmanacStatusBadge.vue'
import { useAlmanacGenerations } from './useAlmanacWidgets'

/**
 * The `almanac.live-generation` widget: the generation the alias points at,
 * since when, and how many newer ones are still building. PHP sends it
 * `data: {}`.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t, locale } = useI18n()
const { data: generations, status, forbidden } = useAlmanacGenerations()

const live = computed(() => generations.value?.find(generation => generation.status === 'live') ?? null)
const building = computed(() => generations.value?.filter(generation => generation.status === 'building').length ?? 0)
const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="almanac-live-generation">
    <p class="text-sm font-medium">{{ t('almanac.widgets.live_generation') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="generations === null" class="h-10" />

    <UEmpty
      v-else-if="live === null"
      icon="i-lucide-layers"
      :title="t('almanac.widgets.no_live_generation')"
      size="xs"
      variant="naked"
      data-testid="almanac-no-live"
    />

    <div v-else class="flex flex-col gap-1 text-sm" data-testid="almanac-live">
      <span class="flex items-center gap-2">
        <span class="truncate font-mono font-medium">{{ live.name }}</span>
        <AlmanacStatusBadge :status="live.status" />
      </span>
      <span class="text-muted">{{ t('almanac.generations.alias', { alias: live.alias }) }}</span>
      <span v-if="live.pointed_at" class="text-muted">{{ t('almanac.widgets.pointed_since', { at: dates.format(new Date(live.pointed_at)) }) }}</span>
    </div>

    <p v-if="building > 0" class="text-sm text-muted" data-testid="almanac-building">
      <ULink to="/almanac/generations" class="underline-offset-2 hover:underline">{{ t('almanac.widgets.building', building) }}</ULink>
    </p>
  </div>
</template>
