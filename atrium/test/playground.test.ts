import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import SearchPage from '../src/pages/search.vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, selectItems, setChecked, settle, type PackageCall, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { URadioGroup } from '@refactor-circus/atrium/ui'
import { filterValues, manuals, people, requests, retrieveAnswer, screenPayload, searchAnswer } from './data'

/*
 * `almanac.search` (AC 16): the playground posts a query to `search` or
 * `retrieve` with the chosen collection, mode, rerank and filter values
 * (filter-mode filters in `filters`, boost-mode ones in `boosts`, by the
 * name the API takes), shows the ranked documents with their passages and
 * citations, or the numbered passages and their sources, and announces what
 * ran in a status region.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /collections': { data: [manuals, people] },
    'GET /collections/{collection}/filters': call => call.path === '/collections/manuals/filters' ? filterValues : { collection: 'people', facets: {}, truncated_facets: [] },
    'POST /search': searchAnswer,
    'POST /retrieve': retrieveAnswer,
    ...routes
  })
}

async function mountPlayground(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(SearchPage, 'almanac', { route: { path: '/almanac/search' } })
  await settle()

  return wrapper as unknown as VueWrapper
}

async function submit(wrapper: VueWrapper): Promise<void> {
  await wrapper.find('[data-testid="almanac-search-form"]').trigger('submit')
  await settle()
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.search', 'detail', '/almanac/search') })
})

afterEach(() => {
  resetPackageApis()
})

describe('the search form', () => {
  it('offers the collections, the four modes and the default collection\'s filter values', async () => {
    const calls = almanac()
    const wrapper = await mountPlayground()

    expect(requests(calls, 'GET', '/collections/{collection}/filters').map(call => call.path)).toEqual(['/collections/manuals/filters'])
    expect(selectItems(wrapper, 'almanac-search-collection').map(item => item.label)).toEqual(['Default collection', 'Manuals', 'People'])
    expect(selectItems(wrapper, 'almanac-search-mode').map(item => item.value)).toEqual(['', 'hybrid', 'lexical', 'semantic', 'linear'])
    expect(wrapper.find('[data-testid="almanac-search-filter-team"]').text()).toContain('doors (4)')
    expect(wrapper.find('[data-testid="almanac-search-filter-product"]').text()).toContain('Product (ranks higher)')

    await expectAccessible(wrapper)
  })

  it('loads the filter values of the collection chosen', async () => {
    const calls = almanac()
    const wrapper = await mountPlayground()

    await chooseOption(wrapper, 'almanac-search-collection', 'people')
    await settle()

    expect(requests(calls, 'GET', '/collections/{collection}/filters').at(-1)!.path).toBe('/collections/people/filters')
    expect(wrapper.find('[data-testid="almanac-search-filters"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })
})

describe('searching documents', () => {
  it('posts the query, mode, rerank and filters, and shows each result with its passages and citations', async () => {
    const calls = almanac()
    const wrapper = await mountPlayground()

    await findInput(wrapper, 'almanac-search-query').setValue('adjust the backcheck')
    await chooseOption(wrapper, 'almanac-search-mode', 'linear')
    await setChecked(wrapper, 'almanac-search-rerank', true)
    await setChecked(wrapper, 'almanac-search-filter-team', true)
    await submit(wrapper)

    expect(requests(calls, 'POST', '/search').map(call => call.body)).toEqual([{
      query: 'adjust the backcheck',
      rerank: true,
      filters: { team: ['doors'] },
      boosts: {},
      mode: 'linear'
    }])

    expect(wrapper.find('[role="status"] [data-testid="almanac-results-summary"]').text()).toBe('1 document found (Hybrid (reciprocal rank fusion)) · reranked')

    const results = wrapper.findAll('[data-testid="almanac-result"]')
    expect(results).toHaveLength(1)
    expect(results[0]!.find('[data-testid="almanac-result-link"]').attributes('href')).toBe('/almanac/documents/closer-install?collection=manuals')
    expect(results[0]!.text()).toContain('score 12.346')

    const passage = results[0]!.find('[data-testid="almanac-passage"]')
    expect(passage.find('[data-testid="almanac-passage-section"]').text()).toBe('Installation › Adjusting › Backcheck')
    expect(passage.find('[data-testid="almanac-passage-pages"]').text()).toBe('pp. 4–5')
    expect(passage.find('[data-testid="almanac-citation"]').text()).toBe('Door closer installation, pp. 4–5 § Backcheck')
    expect(passage.find('[data-testid="almanac-citation"]').attributes('href')).toBe('https://files.test/closer.pdf#page=4')

    await expectAccessible(wrapper)
  })

  it('sends filter values by the filter\'s mode: filters restrict, boosts rank', async () => {
    const calls = almanac()
    const wrapper = await mountPlayground()

    const team = wrapper.findAllComponents({ name: 'CheckboxGroup' }).find(group => group.attributes('data-testid') === 'almanac-search-filter-team')!
    const product = wrapper.findAllComponents({ name: 'CheckboxGroup' }).find(group => group.attributes('data-testid') === 'almanac-search-filter-product')!
    team.vm.$emit('update:modelValue', ['doors', 'locks'])
    product.vm.$emit('update:modelValue', ['closer'])
    await settle()
    await submit(wrapper)

    expect(requests(calls, 'POST', '/search')[0]!.body).toEqual({
      query: null,
      rerank: false,
      filters: { team: ['doors', 'locks'] },
      boosts: { product: ['closer'] }
    })

    await expectAccessible(wrapper)
  })

  it('says so when reranking failed or nothing matched', async () => {
    almanac({ 'POST /search': { ...searchAnswer, results: [], reranked: false, rerank_failed: true } })
    const wrapper = await mountPlayground()

    await submit(wrapper)

    expect(wrapper.find('[role="status"] [data-testid="almanac-rerank-failed"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="almanac-no-results"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('retrieving passages', () => {
  it('posts to retrieve with the expansion, and shows the numbered passages and their sources', async () => {
    const calls = almanac()
    const wrapper = await mountPlayground()

    wrapper.findComponent(URadioGroup).vm.$emit('update:modelValue', 'passages')
    await settle()
    await findInput(wrapper, 'almanac-search-query').setValue('backcheck')
    await chooseOption(wrapper, 'almanac-search-collection', 'manuals')
    await chooseOption(wrapper, 'almanac-search-expand', 'section')
    await submit(wrapper)

    expect(requests(calls, 'POST', '/retrieve').map(call => call.body)).toEqual([{
      query: 'backcheck',
      rerank: false,
      filters: {},
      boosts: {},
      collection: 'manuals',
      expand: 'section'
    }])
    expect(requests(calls, 'POST', '/search')).toEqual([])

    expect(wrapper.find('[role="status"] [data-testid="almanac-results-summary"]').text()).toBe('1 passage retrieved (Lexical (BM25))')
    expect(wrapper.find('[data-testid="almanac-passage-number"]').text()).toBe('[1]')
    expect(wrapper.find('[data-testid="almanac-citation"]').text()).toBe('Door closer installation, pp. 4–5 § Backcheck')
    expect(wrapper.findAll('[data-testid="almanac-source"]').map(source => source.text())).toEqual(['Door closer installation'])
    expect(wrapper.find('[data-testid="almanac-passages-truncated"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('failures', () => {
  it('puts a refusal in the alert region', async () => {
    almanac({ 'POST /search': reply(403) })
    const wrapper = await mountPlayground()

    await submit(wrapper)

    expect(wrapper.find('[role="alert"] [data-testid="almanac-forbidden"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="almanac-results"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })

  it('puts a validation message in the alert region', async () => {
    almanac({ 'POST /retrieve': reply(422, { message: 'The query field is required.', errors: { query: ['The query field is required.'] } }) })
    const wrapper = await mountPlayground()

    wrapper.findComponent(URadioGroup).vm.$emit('update:modelValue', 'passages')
    await settle()
    await submit(wrapper)

    expect(wrapper.find('[role="alert"] [data-testid="almanac-error"]').text()).toBe('The query field is required.')

    await expectAccessible(wrapper)
  })
})
