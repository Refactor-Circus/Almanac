<script setup lang="ts">
import AlmanacEvals from '../components/AlmanacEvals.vue'

/**
 * `almanac.evals`: the eval sets and their runs with metrics, from
 * Almanac's API, inside the extensions other packages registered for the
 * screen (`atrium.screens.show`).
 */
const { t } = useI18n()

useHead({ title: () => t('almanac.evals.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('almanac.evals.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="almanac.evals">
        <AlmanacEvals />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
