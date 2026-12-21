import { integrationData, useIntegrationQuery } from '@refactor-circus/atrium'
import type { AlmanacCollection, AlmanacEvalRun, AlmanacEvalSet, AlmanacGeneration } from './almanac'

/*
 * The requests Almanac's widgets read, each shared while any widget using
 * it is mounted (one request per dashboard load).
 */

/** A collection with how many documents of it the user may see. */
export interface AlmanacCollectionCount {
  collection: AlmanacCollection
  documents: number
}

/** The newest eval run of any set, with its set. */
export interface AlmanacLatestRun {
  set: AlmanacEvalSet
  run: AlmanacEvalRun
}

/**
 * `collections.index`, then `documents.index` once per collection (one
 * document a page, for its `meta.total`).
 */
export function useAlmanacLibraryOverview() {
  return useIntegrationQuery('almanac', 'almanac.library.overview', async (client): Promise<AlmanacCollectionCount[]> => {
    const collections = integrationData(await client.GET('/collections')).data

    return Promise.all(collections.map(async collection => ({
      collection,
      documents: integrationData(await client.GET('/documents', { params: { query: { collection: collection.collection, per_page: 1 } } })).meta.total
    })))
  })
}

/** `generations.index`: every generation, newest first. */
export function useAlmanacGenerations() {
  return useIntegrationQuery('almanac', 'almanac.generations.index', async (client): Promise<AlmanacGeneration[]> => integrationData(await client.GET('/generations')).data)
}

/**
 * `evals.index`, then `evals.runs.index` for each set (newest first): the
 * newest run of all, or null when no set has run.
 */
export function useAlmanacLatestEvalRun() {
  return useIntegrationQuery('almanac', 'almanac.evals.latest', async (client): Promise<AlmanacLatestRun | null> => {
    const sets = integrationData(await client.GET('/evals')).data
    const newest = await Promise.all(sets.map(async set => {
      const run = integrationData(await client.GET('/evals/{set}/runs', { params: { path: { set: set.set } } })).data[0]

      return run === undefined ? null : { set, run }
    }))

    return newest
      .filter((entry): entry is AlmanacLatestRun => entry !== null)
      .sort((a, b) => Date.parse(b.run.created_at) - Date.parse(a.run.created_at))[0] ?? null
  })
}
