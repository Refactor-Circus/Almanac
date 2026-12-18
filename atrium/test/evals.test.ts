import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import EvalsPage from '../src/pages/evals.vue'
import { clearAtriumData, expectAccessible, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, settle, tableRows, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { evalRun, evalSet, otherSet, requests, screenPayload } from './data'

/*
 * `almanac.evals` (AC 16): the eval sets (`evals.index`) and, for the set
 * chosen, its runs with their metrics (`evals.runs.index`): the set's
 * primary metric, the others, latency and query count.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /evals': { data: [evalSet, otherSet] },
    'GET /evals/{set}/runs': { data: [evalRun] },
    ...routes
  })
}

async function mountEvals(query: Record<string, string> = {}): Promise<VueWrapper> {
  const wrapper = await mountIntegration(EvalsPage, 'almanac', { route: { path: '/almanac/evals', query } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.evals', 'list', '/almanac/evals') })
})

afterEach(async () => {
  resetPackageApis()
  await useRouter().replace({ query: {} })
})

describe('the eval sets', () => {
  it('lists each set with what it judges and its primary metric', async () => {
    const calls = almanac()
    const wrapper = await mountEvals()

    const rows = tableRows(wrapper, 'almanac-sets-table')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.text()).toContain('door-hardware')
    expect(rows[0]!.text()).toContain('Questions fitters ask.')
    expect(rows[0]!.text()).toContain('Documents')
    expect(rows[0]!.text()).toContain('ndcg@10')
    expect(rows[1]!.text()).toContain('Chunks')
    expect(requests(calls, 'GET', '/evals/{set}/runs')).toEqual([])

    await expectAccessible(wrapper)
  })

  it('shows a set\'s runs with their metrics, and keeps the set in the page\'s query', async () => {
    const calls = almanac()
    const wrapper = await mountEvals()

    await wrapper.findAll('[data-testid="almanac-show-runs"]')[0]!.trigger('click')
    await settle()

    expect(requests(calls, 'GET', '/evals/{set}/runs').map(call => call.path)).toEqual(['/evals/door-hardware/runs'])
    expect(useRouter().currentRoute.value.query).toEqual({ set: 'door-hardware' })

    const runs = tableRows(wrapper, 'almanac-runs-table')
    expect(runs).toHaveLength(1)
    expect(runs[0]!.text()).toContain('almanac')
    expect(runs[0]!.text()).toContain('Generation almanac_20261201')
    expect(runs[0]!.find('[data-testid="almanac-run-primary"]').text()).toBe('0.812')
    expect(runs[0]!.find('[data-testid="almanac-run-metrics"]').text()).toBe('recall@100 0.950 · mrr@10 0.700 · hit@10 1 · judged@10 0.900')
    expect(runs[0]!.text()).toContain('12.5 / 40.3 ms')

    await expectAccessible(wrapper)
  })

  it('opens on the set in the page\'s query', async () => {
    const calls = almanac()
    await mountEvals({ set: 'locks' })

    expect(requests(calls, 'GET', '/evals/{set}/runs').map(call => call.path)).toEqual(['/evals/locks/runs'])
  })

  it('says so when a set has not run, and when the runs fail to load', async () => {
    almanac({ 'GET /evals/{set}/runs': { data: [] } })
    expect((await mountEvals({ set: 'locks' })).find('[data-testid="almanac-no-runs"]').exists()).toBe(true)

    resetPackageApis()
    almanac({ 'GET /evals/{set}/runs': reply(500) })
    expect((await mountEvals({ set: 'locks' })).find('[role="alert"][data-testid="almanac-runs-error"]').exists()).toBe(true)
  })

  it('shows the no-access notice on a 403, and a retry when the sets fail to load', async () => {
    almanac({ 'GET /evals': reply(403) })
    const refused = await mountEvals()
    expect(refused.find('[data-testid="almanac-sets-table"]').exists()).toBe(false)
    expect(refused.text()).toMatch(/access/i)

    resetPackageApis()
    almanac({ 'GET /evals': reply(500) })
    expect((await mountEvals()).find('[data-testid="almanac-retry"]').exists()).toBe(true)

    await expectAccessible(refused)
  })
})
