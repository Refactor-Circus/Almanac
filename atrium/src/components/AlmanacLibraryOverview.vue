<script setup lang="ts">
import { useAlmanacLibraryOverview } from './useAlmanacWidgets'

/**
 * The `almanac.library-overview` widget: each collection with how many
 * documents of it the user may see, linking to the library filtered by it.
 * PHP sends it `data: {}`.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t } = useI18n()
const { data: counts, status, forbidden } = useAlmanacLibraryOverview()
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="almanac-library-overview">
    <p class="text-sm font-medium">{{ t('almanac.widgets.library_overview') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="counts === null" class="h-10" />

    <UEmpty
      v-else-if="counts.length === 0"
      icon="i-lucide-library"
      :title="t('almanac.widgets.no_collections')"
      size="xs"
      variant="naked"
      data-testid="almanac-no-collections"
    />

    <ul v-else class="flex flex-col gap-2">
      <li
        v-for="row in counts"
        :key="row.collection.collection"
        class="flex items-center justify-between gap-2 text-sm"
        data-testid="almanac-collection-count"
      >
        <ULink :to="`/almanac/library?collection=${encodeURIComponent(row.collection.collection)}`" class="truncate underline-offset-2 hover:underline">{{ row.collection.label }}</ULink>
        <span class="shrink-0 font-semibold tabular-nums">{{ t('almanac.widgets.document_count', row.documents) }}</span>
      </li>
    </ul>
  </div>
</template>
