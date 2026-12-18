<script setup lang="ts">
import { almanacStatusColor } from './almanac'

/**
 * A document, version, generation or comparison status as a badge: the
 * status in words ("Published", "Live", "Content differs"), coloured by
 * meaning, so colour is never the only signal (WCAG 1.4.1). A status this
 * module has no words for shows as the API names it.
 */
const props = defineProps<{ status: string | null | undefined }>()

const { t, te } = useI18n()

const label = computed(() => {
  const status = props.status ?? 'none'
  const key = `almanac.status.${status}`

  return te(key) ? t(key) : status
})
</script>

<template>
  <UBadge
    :color="almanacStatusColor(props.status)"
    variant="subtle"
    :label="label"
    :data-status="props.status ?? 'none'"
    data-testid="almanac-status"
  />
</template>
