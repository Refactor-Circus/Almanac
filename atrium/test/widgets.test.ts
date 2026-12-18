import { defineComponent, h } from 'vue'
import { afterEach, describe, expect, it } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import AlmanacLatestEvalRun from '../src/components/AlmanacLatestEvalRun.vue'
import AlmanacLibraryOverview from '../src/components/AlmanacLibraryOverview.vue'
import AlmanacLiveGeneration from '../src/components/AlmanacLiveGeneration.vue'
import { useAtrium } from '@refactor-circus/atrium'
import { expectAccessible, mockPackageApi, mountIntegration, reply, resetPackageApis, settle, type PackageCall, type PackageRoutes, withSetup } from '@refactor-circus/atrium/testing'
import { buildingGeneration, evalRun, evalSet, liveGeneration, manuals, olderRun, otherSet, page, people, requests } from './data'

/*
 * Almanac's widgets (AC 17): `almanac.library-overview` counts each
 * collection's documents, `almanac.live-generation` shows the generation the
 * alias points at, `almanac.latest-eval-run` the newest run of any set. PHP
 * sends each `data: {}`. A 403 renders the no-access card; any other
 * failure the error card.
 */

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /collections': { data: [manuals, people] },
    'GET /documents': call => page([], call.query.collection === 'manuals' ? 14 : 3, 1),
    'GET /generations': { data: [buildingGeneration, liveGeneration] },
    'GET /evals': { data: [evalSet, otherSet] },
    'GET /evals/{set}/runs': call => ({ data: call.path === '/evals/door-hardware/runs' ? [evalRun] : [olderRun] }),
    ...routes
  })
}

const Dashboard = defineComponent({
  setup() {
    return () => h('div', [
      h(AlmanacLibraryOverview, { data: {}, settings: {} }),
      h(AlmanacLiveGeneration, { data: {}, settings: {} }),
      h(AlmanacLatestEvalRun, { data: {}, settings: {} })
    ])
  }
})

let mounted: VueWrapper | null = null

async function mountDashboard(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(Dashboard, 'almanac')
  await settle()

  mounted = wrapper as unknown as VueWrapper

  return mounted
}

afterEach(() => {
  mounted?.unmount()
  mounted = null
  resetPackageApis()
})

describe('registration', () => {
  it('registers the three widgets under their keys', async () => {
    const atrium = await withSetup(() => useAtrium())

    expect(atrium.widgets.get('almanac.library-overview')).toBe(AlmanacLibraryOverview)
    expect(atrium.widgets.get('almanac.live-generation')).toBe(AlmanacLiveGeneration)
    expect(atrium.widgets.get('almanac.latest-eval-run')).toBe(AlmanacLatestEvalRun)
  })
})

describe('almanac.library-overview', () => {
  it('counts each collection\'s documents from one document a page, linking to the filtered library', async () => {
    const calls = almanac()
    const wrapper = await mountDashboard()

    expect(requests(calls, 'GET', '/documents').map(call => call.query)).toEqual([
      { collection: 'manuals', per_page: '1' },
      { collection: 'people', per_page: '1' }
    ])

    const rows = wrapper.findAll('[data-testid="almanac-collection-count"]')
    expect(rows.map(row => row.text())).toEqual(['Manuals14 documents', 'People3 documents'])
    expect(rows[0]!.find('a').attributes('href')).toBe('/almanac/library?collection=manuals')

    await expectAccessible(wrapper)
  })

  it('says so when no collection is configured', async () => {
    almanac({ 'GET /collections': { data: [] } })
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="almanac-no-collections"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('almanac.live-generation', () => {
  it('shows the live generation with its status in words, and how many are building', async () => {
    almanac()
    const wrapper = await mountDashboard()

    const live = wrapper.find('[data-testid="almanac-live"]')
    expect(live.text()).toContain('almanac_20261201')
    expect(live.text()).toContain('Alias almanac')
    expect(live.find('[data-testid="almanac-status"]').text()).toBe('Live')
    expect(wrapper.find('[data-testid="almanac-building"]').text()).toBe('1 generation building')

    await expectAccessible(wrapper)
  })

  it('says so when no generation is live', async () => {
    almanac({ 'GET /generations': { data: [buildingGeneration] } })
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="almanac-no-live"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('almanac.latest-eval-run', () => {
  it('shows the newest run of any set with its set\'s primary metric, linking to the set\'s runs', async () => {
    const calls = almanac()
    const wrapper = await mountDashboard()

    expect(requests(calls, 'GET', '/evals/{set}/runs').map(call => call.path)).toEqual(['/evals/door-hardware/runs', '/evals/locks/runs'])

    const latest = wrapper.find('[data-testid="almanac-latest-run"]')
    expect(latest.text()).toContain('door-hardware')
    expect(latest.text()).toContain('ndcg@10')
    expect(wrapper.find('[data-testid="almanac-latest-primary"]').text()).toBe('0.812')
    expect(latest.find('a').attributes('href')).toBe('/almanac/evals?set=door-hardware')

    await expectAccessible(wrapper)
  })

  it('says so when no set has run', async () => {
    almanac({ 'GET /evals/{set}/runs': { data: [] } })
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="almanac-no-runs"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('failures', () => {
  it('shows the no-access card on each widget when Almanac answers 403', async () => {
    almanac({ 'GET /collections': reply(403), 'GET /generations': reply(403), 'GET /evals': reply(403) })
    const wrapper = await mountDashboard()

    expect(wrapper.findAll('[data-testid="almanac-collection-count"]')).toHaveLength(0)
    expect(wrapper.text()).not.toContain('failed to load')
    expect(wrapper.text().match(/access/gi)?.length).toBeGreaterThanOrEqual(3)

    await expectAccessible(wrapper)
  })

  it('shows the error card on each widget when Almanac fails', async () => {
    almanac({ 'GET /collections': reply(500), 'GET /generations': reply(500), 'GET /evals': reply(500) })
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="almanac-live"]').exists()).toBe(false)
    expect(wrapper.text().match(/failed to load/g)).toHaveLength(3)
    expect(wrapper.findAll('[role="alert"]').length).toBeGreaterThanOrEqual(3)

    await expectAccessible(wrapper)
  })
})
