<script setup lang="ts">
import AlmanacNotices from './AlmanacNotices.vue'
import { almanacData, useAlmanac, useAlmanacAction, type AlmanacIngestOutcome } from './almanac'

/**
 * The ingest action of `almanac.document` (`documents.ingest`): write the
 * document's stored chunks now, re-chunk them, or (with "Parse again")
 * start a new parse run. The outcome is announced in a status region; a
 * refusal or failure in an alert region.
 */
const props = defineProps<{ documentId: string }>()
const emit = defineEmits<{ ingested: [outcome: AlmanacIngestOutcome] }>()

const { t } = useI18n()
const client = useAlmanac()
const action = useAlmanacAction()

const form = reactive({ reparse: false, rechunk: false })
const notice = ref<string | null>(null)

async function ingest(): Promise<void> {
  notice.value = null
  let outcome: AlmanacIngestOutcome | null = null

  if (client && await action.run(async () => {
    outcome = almanacData<AlmanacIngestOutcome>(await client.POST('/documents/{document}/ingest', {
      params: { path: { document: props.documentId } },
      body: { reparse: form.reparse, rechunk: form.rechunk }
    }))
  }) && outcome !== null) {
    const done: AlmanacIngestOutcome = outcome

    notice.value = t(`almanac.ingest.outcome.${done.outcome}`, { written: done.written, unchanged: done.unchanged, removed: done.removed })
    emit('ingested', done)
  }
}
</script>

<template>
  <UCard data-testid="almanac-ingest">
    <template #header>
      <h2 class="font-medium">{{ t('almanac.ingest.title') }}</h2>
    </template>
    <UForm :state="form" class="flex flex-col gap-3" data-testid="almanac-ingest-form" @submit="ingest">
      <p class="text-sm text-muted">{{ t('almanac.ingest.description') }}</p>
      <UCheckbox v-model="form.reparse" :label="t('almanac.ingest.reparse')" :description="t('almanac.ingest.reparse_hint')" data-testid="almanac-ingest-reparse" />
      <UCheckbox v-model="form.rechunk" :label="t('almanac.ingest.rechunk')" :description="t('almanac.ingest.rechunk_hint')" data-testid="almanac-ingest-rechunk" />
      <UButton type="submit" icon="i-lucide-refresh-cw" class="self-start" :label="t('almanac.ingest.submit')" :loading="action.busy.value" data-testid="almanac-ingest-submit" />
      <AlmanacNotices :notice="notice" :message="action.message.value" :forbidden="action.forbidden.value" />
    </UForm>
  </UCard>
</template>
