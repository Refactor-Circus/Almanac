<script setup lang="ts">
import { almanacPages, almanacSection, type AlmanacPassage } from './almanac'

/**
 * A passage as search and retrieval answer it: its number when retrieved
 * (`[1]`), its citation (title, pages, last heading), linking to the cited
 * page of the file when there is one, its section path and its text.
 */
defineProps<{ passage: AlmanacPassage }>()

const { t } = useI18n()
</script>

<template>
  <article class="flex flex-col gap-1" data-testid="almanac-passage">
    <p class="flex flex-wrap items-baseline gap-2 text-sm font-medium">
      <span v-if="passage.n !== undefined" class="font-mono" data-testid="almanac-passage-number">[{{ passage.n }}]</span>
      <ULink v-if="passage.citation.url" :to="passage.citation.url" target="_blank" class="underline-offset-2 hover:underline" data-testid="almanac-citation">{{ passage.citation.label }}</ULink>
      <span v-else data-testid="almanac-citation">{{ passage.citation.label }}</span>
    </p>
    <p class="flex flex-wrap gap-2 text-xs text-muted">
      <span v-if="passage.section.length > 0" data-testid="almanac-passage-section">{{ almanacSection(passage.section) }}</span>
      <span data-testid="almanac-passage-pages">{{ almanacPages(passage.pages) }}</span>
    </p>
    <p class="whitespace-pre-line text-sm" data-testid="almanac-passage-text">{{ passage.text }}<template v-if="passage.truncated"> {{ t('almanac.search.passage_truncated') }}</template></p>
  </article>
</template>
