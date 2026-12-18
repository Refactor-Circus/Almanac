import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { searchAlmanacDocuments } from '../src/components/search'
import type { AtriumSearchSource } from '@refactor-circus/atrium'
import { useAtrium, useAtriumSearch } from '@refactor-circus/atrium'
import { integrationEntry, integrationShell, mockAtriumApi, mockPackageApi, reply, resetPackageApis, useShell, withSetup } from '@refactor-circus/atrium/testing'
import { passage, requests, result, searchAnswer } from './data'

/*
 * The `almanac` search source (AC 17): ⌘K asks `search` for `q`, its size
 * capped at the shell's `search.per_source`, and links each document to its
 * page by slug and collection, under the source's label.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: unknown) => Promise<unknown>>()
}))

mockAtriumApi(api)

const source: AtriumSearchSource = { key: 'almanac', integration: 'almanac', label: 'Documents', icon: 'i-lucide-file-text' }

beforeEach(async () => {
  api.mockReset()
  api.mockResolvedValue({ data: [] })

  await useShell(integrationShell([integrationEntry('almanac')], { search: { min_length: 2, sources: [source], per_source: 2 } }))
})

afterEach(() => {
  resetPackageApis()
})

describe('the almanac search source', () => {
  it('is registered under its key', async () => {
    const atrium = await withSetup(() => useAtrium())

    expect(atrium.searchSources.get('almanac')).toBe(searchAlmanacDocuments)
  })

  it('posts q to search, sized at search.per_source, and links each document to its page', async () => {
    const other = { ...result, document: 'people-guide', title: 'People guide', collection: 'people', passages: [] }
    const calls = mockPackageApi('almanac', { 'POST /search': { ...searchAnswer, results: [result, other, result] } })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('backcheck')

    expect(requests(calls, 'POST', '/search').map(call => call.body)).toEqual([{ query: 'backcheck', size: 2 }])

    const results = search.results.value
    expect(results).toHaveLength(2)
    expect(results[0]).toEqual({
      title: 'Door closer installation',
      subtitle: passage.citation.label,
      icon: 'i-lucide-file-text',
      group: 'Documents',
      link: { path: '/almanac/documents/closer-install?collection=manuals', external: false }
    })
    expect(results[1]).toMatchObject({ title: 'People guide', subtitle: 'people', link: { path: '/almanac/documents/people-guide?collection=people' } })
  })

  it('is dropped without failing the search when Almanac answers 403', async () => {
    mockPackageApi('almanac', { 'POST /search': reply(403) })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('backcheck')

    expect(search.results.value).toEqual([])
  })

  it('asks nothing while Almanac is not active', async () => {
    await useShell(integrationShell([integrationEntry('almanac', { active: false })], { search: { min_length: 2, sources: [source], per_source: 2 } }))
    const calls = mockPackageApi('almanac', { 'POST /search': searchAnswer })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('backcheck')

    expect(calls).toEqual([])
  })
})
