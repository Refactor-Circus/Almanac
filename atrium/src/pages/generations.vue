<script setup lang="ts">
import AlmanacGenerations from '../components/AlmanacGenerations.vue'

/**
 * `almanac.generations`: the index generations, pointing the alias at one
 * and comparing two, from Almanac's API, inside the extensions other
 * packages registered for the screen (`atrium.screens.show`).
 */
const { t } = useI18n()

useHead({ title: () => t('almanac.generations.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('almanac.generations.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="almanac.generations">
        <AlmanacGenerations />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
