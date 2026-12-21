<script setup lang="ts">
import AlmanacDocument from '../../components/AlmanacDocument.vue'

/**
 * `almanac.document`: one document, from Almanac's API, inside the
 * extensions other packages registered for the screen (`atrium.screens.show`,
 * with the document's id as its record). `?collection=` says which
 * collection a slug is in.
 */
const { t } = useI18n()
const route = useRoute()

const documentId = computed(() => String(route.params.document ?? ''))
const collection = computed(() => typeof route.query.collection === 'string' ? route.query.collection : null)

useHead({ title: () => t('almanac.document.heading') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('almanac.document.heading')">
        <template #leading>
          <UButton to="/almanac/library" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('almanac.library.title')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="almanac.document" :record="documentId">
        <AlmanacDocument :key="`${collection ?? ''}:${documentId}`" :document-id="documentId" :collection="collection" />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
