import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import DocumentPage from '../src/pages/documents/[document].vue'
import { chooseOption, clearAtriumData, expectAccessible, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, setChecked, settle, tableRows, type PackageCall, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { DOCUMENT_ID, chunk, document, draft, failedVersion, page, requests, screenPayload, version } from './data'

/*
 * `almanac.document` (AC 16): a document's metadata (`documents.show`), its
 * versions (`documents.versions`), its chunks with section path and pages
 * (`documents.chunks`), and the ingest action (`documents.ingest`, with
 * "Parse again" sending `reparse`), its outcome in a status region and a
 * refusal in an alert region.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function almanac(routes: PackageRoutes<'almanac'> = {}): PackageCall[] {
  return mockPackageApi('almanac', {
    'GET /documents/{document}': { data: document },
    'GET /documents/{document}/versions': { data: [version, failedVersion] },
    'GET /documents/{document}/chunks': page([chunk], 1, 50),
    'POST /documents/{document}/ingest': { id: DOCUMENT_ID, document: 'closer-install', collection: 'manuals', outcome: 'started', written: 0, unchanged: 0, removed: 0 },
    ...routes
  })
}

async function mountDocument(id = DOCUMENT_ID, query: Record<string, string> = {}): Promise<VueWrapper> {
  const wrapper = await mountIntegration(DocumentPage, 'almanac', { route: { path: `/almanac/documents/${id}`, query } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.document', 'detail', '/almanac/documents/:document', DOCUMENT_ID) })
})

afterEach(() => {
  resetPackageApis()
})

describe('loading', () => {
  it('shows the document\'s metadata with its status in words', async () => {
    const calls = almanac()
    const wrapper = await mountDocument()

    expect(requests(calls, 'GET', '/documents/{document}')[0]!.path).toBe(`/documents/${DOCUMENT_ID}`)
    expect(api).toHaveBeenCalledWith('/screens/almanac.document', { query: { record: DOCUMENT_ID, tab: undefined } })
    expect(wrapper.find('[data-testid="almanac-document-title"]').text()).toBe('Door closer installation')

    const details = wrapper.find('[data-testid="almanac-details"]')
    expect(details.text()).toContain('closer-install')
    expect(details.text()).toContain('Internal')
    expect(details.text()).toContain('Tarmac')
    expect(details.text()).toContain('team: Doors')
    expect(details.text()).toContain('erp · DOC-17')
    expect(details.find('[data-testid="almanac-status"]').text()).toBe('Published')

    await expectAccessible(wrapper)
  })

  it('lists the versions with where each is in ingest, and why one failed', async () => {
    almanac()
    const wrapper = await mountDocument()

    const rows = tableRows(wrapper, 'almanac-versions-table')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.text()).toContain('v2')
    expect(rows[0]!.text()).toContain('12 of 12')
    expect(rows[0]!.text()).toContain('landingai · structured')
    expect(rows[0]!.find('[data-testid="almanac-status"]').text()).toBe('Indexed')
    expect(rows[1]!.find('[data-testid="almanac-status"]').text()).toBe('Failed')
    expect(rows[1]!.find('[data-testid="almanac-version-failure"]').text()).toBe('The parse never settled.')

    await expectAccessible(wrapper)
  })

  it('lists the chunks with their section path and page citation, and loads another version\'s', async () => {
    const calls = almanac()
    const wrapper = await mountDocument()

    expect(requests(calls, 'GET', '/documents/{document}/chunks')[0]!.query).toEqual({ per_page: '50' })

    const chunks = wrapper.findAll('[data-testid="almanac-chunk"]')
    expect(chunks).toHaveLength(1)
    expect(chunks[0]!.find('[data-testid="almanac-chunk-section"]').text()).toBe('Installation › Adjusting › Backcheck')
    expect(chunks[0]!.find('[data-testid="almanac-chunk-pages"]').text()).toBe('pp. 4–5')
    expect(chunks[0]!.text()).toContain('210 tokens')
    expect(chunks[0]!.text()).toContain('Turn the backcheck valve')
    expect(wrapper.find('[data-testid="almanac-chunk-count"]').text()).toBe('1 chunk')

    await chooseOption(wrapper, 'almanac-chunk-version', 'v1')
    await settle()

    expect(requests(calls, 'GET', '/documents/{document}/chunks').at(-1)!.query).toEqual({ per_page: '50', version: 'v1' })

    await expectAccessible(wrapper)
  })

  it('resolves a slug in a collection through documents.index', async () => {
    const calls = almanac({ 'GET /documents': page([draft, document]) })
    await mountDocument('closer-install', { collection: 'manuals' })

    expect(requests(calls, 'GET', '/documents')[0]!.query).toEqual({ collection: 'manuals', query: 'closer-install', per_page: '100' })
    expect(requests(calls, 'GET', '/documents/{document}')[0]!.path).toBe(`/documents/${DOCUMENT_ID}`)
  })

  it('says so when the document does not exist, and shows the no-access notice on a 403', async () => {
    almanac({ 'GET /documents/{document}': reply(404) })
    expect((await mountDocument()).find('[data-testid="almanac-not-found"]').exists()).toBe(true)

    resetPackageApis()
    almanac({ 'GET /documents': page([draft]) })
    expect((await mountDocument('closer-install', { collection: 'manuals' })).find('[data-testid="almanac-not-found"]').exists()).toBe(true)

    resetPackageApis()
    almanac({ 'GET /documents/{document}': reply(403) })
    const refused = await mountDocument()
    expect(refused.find('[data-testid="almanac-details"]').exists()).toBe(false)
    expect(refused.text()).toMatch(/access/i)

    await expectAccessible(refused)
  })
})

describe('ingest', () => {
  it('ingests with the options chosen, announces the outcome and reloads the versions', async () => {
    const calls = almanac()
    const wrapper = await mountDocument()

    await setChecked(wrapper, 'almanac-ingest-reparse', true)
    await wrapper.find('[data-testid="almanac-ingest-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'POST', '/documents/{document}/ingest').map(call => [call.path, call.body])).toEqual([
      [`/documents/${DOCUMENT_ID}/ingest`, { reparse: true, rechunk: false }]
    ])
    expect(wrapper.find('[role="status"] [data-testid="almanac-notice"]').text()).toContain('A parse run started')
    expect(requests(calls, 'GET', '/documents/{document}/versions')).toHaveLength(2)

    await expectAccessible(wrapper)
  })

  it('words what was written', async () => {
    almanac({ 'POST /documents/{document}/ingest': { id: DOCUMENT_ID, document: 'closer-install', collection: 'manuals', outcome: 'written', written: 3, unchanged: 9, removed: 1 } })
    const wrapper = await mountDocument()

    await wrapper.find('[data-testid="almanac-ingest-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="almanac-notice"]').text()).toBe('Written: 3 chunks written, 9 unchanged, 1 removed.')

    await expectAccessible(wrapper)
  })

  it('puts a refusal in the alert region', async () => {
    almanac({ 'POST /documents/{document}/ingest': reply(403) })
    const wrapper = await mountDocument()

    await wrapper.find('[data-testid="almanac-ingest-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="almanac-notice"]').exists()).toBe(false)
    expect(wrapper.find('[role="alert"] [data-testid="almanac-forbidden"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })

  it('puts a failure\'s message in the alert region', async () => {
    almanac({ 'POST /documents/{document}/ingest': reply(422, { message: 'Invalid.', errors: { reparse: ['The reparse field must be true or false.'] } }) })
    const wrapper = await mountDocument()

    await wrapper.find('[data-testid="almanac-ingest-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[role="alert"] [data-testid="almanac-error"]').text()).toBe('The reparse field must be true or false.')

    await expectAccessible(wrapper)
  })
})
