import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import LibraryPage from '../src/pages/library.vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, selectItems, settle, tableRows, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { UPagination } from '@refactor-circus/atrium/ui'
import { DOCUMENT_ID, document, draft, manuals, page, people, requests, screenPayload } from './data'

/*
 * `almanac.library` (AC 16): the collections from `collections.index`, and
 * the documents from `documents.index`, filtered by collection, status and
 * a title or slug search, a page at a time, each linking to its page.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /collections': { data: [manuals, people] },
    'GET /documents': page([document, draft]),
    ...routes
  })
}

async function mountLibrary(query: Record<string, string> = {}): Promise<VueWrapper> {
  const wrapper = await mountIntegration(LibraryPage, 'almanac', { route: { path: '/almanac/library', query } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.library', 'list', '/almanac/library') })
})

afterEach(async () => {
  resetPackageApis()
  vi.restoreAllMocks()
  await useRouter().replace({ query: {} })
})

describe('the library', () => {
  it('lists the collections and the documents, each linking to its page with its status in words', async () => {
    const calls = almanac()
    const wrapper = await mountLibrary()

    expect(requests(calls, 'GET', '/documents')[0]!.query).toEqual({ per_page: '25' })
    expect(api).toHaveBeenCalledWith('/screens/almanac.library', { query: { record: undefined, tab: undefined } })

    const collections = wrapper.findAll('[data-testid="almanac-collection"]')
    expect(collections.map(card => card.find('h2').text())).toEqual(['Manuals', 'People'])
    expect(collections[0]!.text()).toContain('Default')
    expect(collections[1]!.text()).toContain('Directory · en, de')

    const rows = tableRows(wrapper, 'almanac-documents-table')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.text()).toContain('Door closer installation')
    expect(rows[0]!.text()).toContain('closer-install')
    expect(rows[0]!.text()).toContain('Manuals')
    expect(rows[0]!.find('[data-testid="almanac-document-link"]').attributes('href')).toBe(`/almanac/documents/${DOCUMENT_ID}`)
    expect(rows[0]!.findAll('[data-testid="almanac-status"]').map(badge => badge.text())).toEqual(['Published', 'Indexed'])
    expect(rows[1]!.find('[data-testid="almanac-status"]').text()).toBe('Draft')

    await expectAccessible(wrapper)
  })

  it('sends the collection, status and search as query parameters and keeps them in the page\'s query', async () => {
    const calls = almanac()
    const wrapper = await mountLibrary()

    expect(selectItems(wrapper, 'almanac-filter-collection').map(item => item.label)).toEqual(['All collections', 'Manuals', 'People'])
    expect(selectItems(wrapper, 'almanac-filter-status').map(item => item.label)).toEqual(['All statuses', 'Draft', 'Published', 'Withdrawn'])

    await findInput(wrapper, 'almanac-filter-query').setValue('closer')
    await chooseOption(wrapper, 'almanac-filter-collection', 'manuals')
    await chooseOption(wrapper, 'almanac-filter-status', 'published')
    await wrapper.find('[data-testid="almanac-filters"]').trigger('submit')
    await settle()

    expect(requests(calls, 'GET', '/documents').at(-1)!.query).toEqual({ per_page: '25', collection: 'manuals', status: 'published', query: 'closer' })
    expect(useRouter().currentRoute.value.query).toEqual({ collection: 'manuals', status: 'published', query: 'closer' })

    await expectAccessible(wrapper)
  })

  it('filters by a collection from its card', async () => {
    const calls = almanac()
    const wrapper = await mountLibrary()

    await wrapper.findAll('[data-testid="almanac-show-collection"]')[1]!.trigger('click')
    await settle()

    expect(requests(calls, 'GET', '/documents').at(-1)!.query).toEqual({ per_page: '25', collection: 'people' })

    await expectAccessible(wrapper)
  })

  it('opens filtered from the page\'s query', async () => {
    const calls = almanac()
    await mountLibrary({ collection: 'people', status: 'withdrawn' })

    expect(requests(calls, 'GET', '/documents')[0]!.query).toEqual({ per_page: '25', collection: 'people', status: 'withdrawn' })
  })

  it('pages when there are more documents than fit', async () => {
    const calls = almanac({ 'GET /documents': page([document], 60) })
    const wrapper = await mountLibrary()

    const pagination = wrapper.findComponent(UPagination)
    expect(pagination.exists()).toBe(true)

    pagination.vm.$emit('update:page', 2)
    await settle()

    expect(requests(calls, 'GET', '/documents').at(-1)!.query).toEqual({ per_page: '25', page: '2' })

    await expectAccessible(wrapper)
  })

  it('says so when nothing matches, and offers a retry when the load fails', async () => {
    almanac({ 'GET /documents': page([]) })
    expect((await mountLibrary()).find('[data-testid="almanac-no-documents"]').exists()).toBe(true)

    resetPackageApis()
    almanac({ 'GET /documents': reply(500) })
    const failed = await mountLibrary()
    expect(failed.find('[role="alert"][data-testid="almanac-load-error"]').exists()).toBe(true)
    expect(failed.find('[data-testid="almanac-retry"]').exists()).toBe(true)

    await expectAccessible(failed)
  })

  it('shows the no-access notice on a 403', async () => {
    almanac({ 'GET /documents': reply(403) })
    const wrapper = await mountLibrary()

    expect(wrapper.find('[data-testid="almanac-documents-table"]').exists()).toBe(false)
    expect(wrapper.text()).toMatch(/access/i)

    await expectAccessible(wrapper)
  })
})
