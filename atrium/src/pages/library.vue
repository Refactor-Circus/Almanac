<script setup lang="ts">
import AlmanacLibrary from '../components/AlmanacLibrary.vue'

/**
 * `almanac.library`: the collections and the documents the user may see,
 * filtered by collection and status, from Almanac's API, inside the
 * extensions other packages registered for the screen
 * (`atrium.screens.show`).
 */
const { t } = useI18n()

useHead({ title: () => t('almanac.library.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('almanac.library.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="almanac.library">
        <AlmanacLibrary />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
