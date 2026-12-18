<script setup lang="ts">
import AlmanacSearch from '../components/AlmanacSearch.vue'

/**
 * `almanac.search`: a playground for document search and passage
 * retrieval, from Almanac's API, inside the extensions other packages
 * registered for the screen (`atrium.screens.show`).
 */
const { t } = useI18n()

useHead({ title: () => t('almanac.search.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('almanac.search.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="almanac.search">
        <AlmanacSearch />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
