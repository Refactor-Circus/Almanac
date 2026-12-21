import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import GenerationsPage from '../src/pages/generations.vue'
import { chooseOption, clearAtriumData, expectAccessible, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, selectItems, setChecked, settle, tableRows, type PackageCall, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { BUILDING_ID, buildingGeneration, comparison, liveGeneration, requests, screenPayload } from './data'

/*
 * `almanac.generations` (AC 16): the index generations
 * (`generations.index`); pointing the alias at a building one
 * (`generations.point`, `force` to skip the eval gate), a refusal of the
 * gate in an alert region; and comparing two (`generations.compare`), the
 * counts per outcome and the documents that differ in a status region.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /generations': { data: [buildingGeneration, liveGeneration] },
    'POST /generations/{generation}/point': { data: { ...buildingGeneration, status: 'live' } },
    'POST /generations/compare': comparison,
    ...routes
  })
}

async function mountGenerations(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(GenerationsPage, 'almanac', { route: { path: '/almanac/generations' } })
  await settle()

  return wrapper as unknown as VueWrapper
}

async function openPoint(wrapper: VueWrapper): Promise<void> {
  await wrapper.find('[data-testid="almanac-point"]').trigger('click')
  await settle()
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.generations', 'list', '/almanac/generations') })
})

afterEach(() => {
  resetPackageApis()
})

describe('the generations', () => {
  it('lists each generation with its status in words, offering to point only a building one', async () => {
    almanac()
    const wrapper = await mountGenerations()

    const rows = tableRows(wrapper, 'almanac-generations-table')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.text()).toContain('almanac_20261215')
    expect(rows[0]!.text()).toContain('New chunker')
    expect(rows[0]!.text()).toContain('a1b2c3d4e5f6')
    expect(rows[0]!.find('[data-testid="almanac-status"]').text()).toBe('Building')
    expect(rows[1]!.find('[data-testid="almanac-status"]').text()).toBe('Live')
    expect(rows[0]!.find('[data-testid="almanac-point"]').attributes('aria-label')).toBe('Point alias here: almanac_20261215')
    expect(rows[1]!.find('[data-testid="almanac-point"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })

  it('shows the no-access notice on a 403', async () => {
    almanac({ 'GET /generations': reply(403) })
    const wrapper = await mountGenerations()

    expect(wrapper.find('[data-testid="almanac-generations-table"]').exists()).toBe(false)
    expect(wrapper.text()).toMatch(/access/i)

    await expectAccessible(wrapper)
  })
})

describe('pointing the alias', () => {
  it('points through the eval gate, announces it and reloads', async () => {
    const calls = almanac()
    const wrapper = await mountGenerations()

    await openPoint(wrapper)
    await wrapper.find('[data-testid="almanac-point-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'POST', '/generations/{generation}/point').map(call => [call.path, call.body])).toEqual([[`/generations/${BUILDING_ID}/point`, {}]])
    expect(wrapper.find('[role="status"] [data-testid="almanac-notice"]').text()).toBe('almanac now points at almanac_20261215.')
    expect(wrapper.find('[data-testid="almanac-point-card"]').exists()).toBe(false)
    expect(requests(calls, 'GET', '/generations')).toHaveLength(2)

    await expectAccessible(wrapper)
  })

  it('sends force when the gate is skipped', async () => {
    const calls = almanac()
    const wrapper = await mountGenerations()

    await openPoint(wrapper)
    await setChecked(wrapper, 'almanac-point-force', true)
    await wrapper.find('[data-testid="almanac-point-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'POST', '/generations/{generation}/point')[0]!.body).toEqual({ force: true })

    await expectAccessible(wrapper)
  })

  it('puts the gate\'s refusal in the alert region, keeping the form open', async () => {
    almanac({ 'POST /generations/{generation}/point': reply(422, { message: 'Gate failed.', errors: { generation: ['ndcg@10 dropped by 0.05 against the live run.'] } }) })
    const wrapper = await mountGenerations()

    await openPoint(wrapper)
    await wrapper.find('[data-testid="almanac-point-form"]').trigger('submit')
    await settle()

    const card = wrapper.find('[data-testid="almanac-point-card"]')
    expect(card.find('[role="alert"] [data-testid="almanac-error"]').text()).toBe('ndcg@10 dropped by 0.05 against the live run.')

    await expectAccessible(wrapper)
  })

  it('puts a refusal in the alert region', async () => {
    almanac({ 'POST /generations/{generation}/point': reply(403) })
    const wrapper = await mountGenerations()

    await openPoint(wrapper)
    await wrapper.find('[data-testid="almanac-point-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="almanac-point-card"] [role="alert"] [data-testid="almanac-forbidden"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('comparing two generations', () => {
  it('compares the two chosen, with the counts per outcome in words and the documents that differ', async () => {
    const calls = almanac()
    const wrapper = await mountGenerations()

    expect(selectItems(wrapper, 'almanac-compare-from').map(item => item.label)).toEqual(['almanac_20261215 (Building)', 'almanac_20261201 (Live)'])

    await chooseOption(wrapper, 'almanac-compare-from', 'almanac_20261201')
    await chooseOption(wrapper, 'almanac-compare-to', 'almanac_20261215')
    await setChecked(wrapper, 'almanac-compare-coverage', true)
    await wrapper.find('[data-testid="almanac-compare-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'POST', '/generations/compare').map(call => call.body)).toEqual([{ from: 'almanac_20261201', to: 'almanac_20261215', coverage_only: true }])

    const summary = wrapper.findAll('[role="status"] [data-testid="almanac-compare-summary"]').map(row => row.text())
    expect(summary).toEqual(['Content differs1', 'Match5', 'Missing1'])

    const documents = wrapper.findAll('[data-testid="almanac-compare-document"]').map(row => row.text())
    expect(documents).toEqual(['closer-installContent differs12 → 12 chunks', 'lock-guideMissing4 → 0 chunks'])

    await expectAccessible(wrapper)
  })

  it('puts a validation message in the alert region', async () => {
    almanac({ 'POST /generations/compare': reply(422, { message: 'Invalid.', errors: { to: ['The to field and from must be different.'] } }) })
    const wrapper = await mountGenerations()

    await wrapper.find('[data-testid="almanac-compare-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="almanac-compare"] [role="alert"] [data-testid="almanac-error"]').text()).toBe('The to field and from must be different.')

    await expectAccessible(wrapper)
  })
})
