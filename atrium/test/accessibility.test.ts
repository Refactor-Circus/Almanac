import { defineComponent, h } from 'vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import AlmanacLatestEvalRun from '../src/components/AlmanacLatestEvalRun.vue'
import AlmanacLibraryOverview from '../src/components/AlmanacLibraryOverview.vue'
import AlmanacLiveGeneration from '../src/components/AlmanacLiveGeneration.vue'
import DocumentPage from '../src/pages/documents/[document].vue'
import EvalsPage from '../src/pages/evals.vue'
import GenerationsPage from '../src/pages/generations.vue'
import LibraryPage from '../src/pages/library.vue'
import SearchPage from '../src/pages/search.vue'
import { clearAtriumData, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, settle } from '@refactor-circus/atrium/testing'
import { URadioGroup } from '@refactor-circus/atrium/ui'
import {
  DOCUMENT_ID,
  buildingGeneration,
  chunk,
  comparison,
  document,
  draft,
  evalRun,
  evalSet,
  failedVersion,
  filterValues,
  liveGeneration,
  manuals,
  page,
  people,
  retrieveAnswer,
  screenPayload,
  searchAnswer,
  version
} from './data'

/*
 * WCAG 2.2 AA on every Almanac page and widget (AC 18): each form control
 * has a label (1.3.1, 3.3.2, 4.1.2); each icon-only button or link has an
 * accessible name (4.1.2); status badges carry text, not colour alone
 * (1.4.1); and results and errors are announced through `role="status"` /
 * `role="alert"` regions (4.1.3).
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('almanac.library', 'list', '/almanac/library') })
  mockPackageApi('almanac', {
    'GET /collections': { data: [manuals, people] },
    'GET /collections/{collection}/filters': filterValues,
    'GET /documents': page([document, draft]),
    'GET /documents/{document}': { data: document },
    'GET /documents/{document}/versions': { data: [version, failedVersion] },
    'GET /documents/{document}/chunks': page([chunk], 1, 50),
    'POST /documents/{document}/ingest': reply(403),
    'POST /search': searchAnswer,
    'POST /retrieve': retrieveAnswer,
    'GET /evals': { data: [evalSet] },
    'GET /evals/{set}/runs': { data: [evalRun] },
    'GET /generations': { data: [buildingGeneration, liveGeneration] },
    'POST /generations/compare': comparison
  })
})

afterEach(() => {
  resetPackageApis()
})

/**
 * The name assistive technology reads for `element`, from the sources these
 * pages use. A mounted page is not attached to the document, so ids are
 * looked up from the page's own root.
 */
function accessibleName(element: Element): string {
  const root = element.getRootNode() as ParentNode
  const byId = (id: string): Element | null => root.querySelector(`[id="${CSS.escape(id)}"]`)
  const labelledBy = element.getAttribute('aria-labelledby')

  if (labelledBy) {
    return labelledBy.split(' ').map(id => byId(id)?.textContent ?? '').join(' ').trim()
  }

  const label = element.getAttribute('aria-label')

  if (label) {
    return label.trim()
  }

  if (element.id) {
    const forLabel = [...root.querySelectorAll('label')].find(candidate => candidate.htmlFor === element.id)

    if (forLabel) {
      return (forLabel.textContent ?? '').trim()
    }
  }

  const wrapping = element.closest('label')

  if (wrapping) {
    return (wrapping.textContent ?? '').trim()
  }

  // Nuxt UI's radio and checkbox groups put a <fieldset> and its <legend> inside the group.
  const legend = element.querySelector(':scope > fieldset > legend') ?? element.closest('fieldset')?.querySelector('legend')

  if (element.matches('[role="radiogroup"], [role="group"]') && legend) {
    return (legend.textContent ?? '').trim()
  }

  return ''
}

// Reka UI's `data-hidden` inputs (VisuallyHidden, feature "fully-hidden")
// mirror a control's value for native form submission, out of the tab order;
// the visible control they mirror is checked instead.
const CONTROLS = 'input:not([type="hidden"]):not([data-hidden]), textarea, [role="combobox"], [role="checkbox"], [role="radio"], [role="radiogroup"]'

const Widgets = defineComponent({
  setup() {
    return () => h('div', [
      h(AlmanacLibraryOverview, { data: {}, settings: {} }),
      h(AlmanacLiveGeneration, { data: {}, settings: {} }),
      h(AlmanacLatestEvalRun, { data: {}, settings: {} })
    ])
  }
})

async function submit(wrapper: VueWrapper, testid: string): Promise<void> {
  await wrapper.find(`[data-testid="${testid}"]`).trigger('submit')
  await settle()
}

type Prepare = (wrapper: VueWrapper) => Promise<void>

const surfaces: [string, unknown, string, Prepare][] = [
  ['library', LibraryPage, '/almanac/library', async () => undefined],
  ['document', DocumentPage, `/almanac/documents/${DOCUMENT_ID}`, async wrapper => submit(wrapper, 'almanac-ingest-form')],
  ['search playground', SearchPage, '/almanac/search', async wrapper => submit(wrapper, 'almanac-search-form')],
  ['search playground, retrieving', SearchPage, '/almanac/search', async wrapper => {
    wrapper.findComponent(URadioGroup).vm.$emit('update:modelValue', 'passages')
    await settle()
    await submit(wrapper, 'almanac-search-form')
  }],
  ['evals', EvalsPage, '/almanac/evals?set=door-hardware', async () => undefined],
  ['generations', GenerationsPage, '/almanac/generations', async wrapper => {
    await wrapper.find('[data-testid="almanac-point"]').trigger('click')
    await settle()
    await submit(wrapper, 'almanac-compare-form')
  }],
  ['widgets', Widgets, '/', async () => undefined]
]

async function mountSurface(component: unknown, path: string, prepare: Prepare): Promise<VueWrapper> {
  const [pathname, search] = path.split('?') as [string, string | undefined]
  const query = Object.fromEntries(new URLSearchParams(search ?? ''))
  const wrapper = await mountIntegration(component, 'almanac', { route: { path: pathname, query } }) as unknown as VueWrapper
  await settle()
  await prepare(wrapper)

  return wrapper
}

describe.each(surfaces)('the %s', (_, component, path, prepare) => {
  it('labels every form control', async () => {
    const wrapper = await mountSurface(component, path, prepare)

    const unlabelled = [...wrapper.element.querySelectorAll(CONTROLS)]
      .filter(control => accessibleName(control) === '')
      .map(control => control.outerHTML.slice(0, 160))

    expect(unlabelled).toEqual([])
  })

  it('names every icon-only button and link', async () => {
    const wrapper = await mountSurface(component, path, prepare)

    const unnamed = [...wrapper.element.querySelectorAll('button, a')]
      .filter(control => !control.matches('[role="checkbox"], [role="radio"], [role="combobox"]'))
      .filter(control => (control.textContent ?? '').trim() === '' && accessibleName(control) === '')
      .map(control => control.outerHTML.slice(0, 160))

    expect(unnamed).toEqual([])
  })

  it('gives every status badge its meaning in text', async () => {
    const wrapper = await mountSurface(component, path, prepare)

    for (const badge of wrapper.findAll('[data-testid="almanac-status"]')) {
      expect(badge.text()).not.toBe('')
    }
  })
})

describe('announcements', () => {
  it('announces the ingest outcome in a status region and its refusal in an alert region', async () => {
    const wrapper = await mountSurface(DocumentPage, `/almanac/documents/${DOCUMENT_ID}`, surfaces[1]![3])
    const ingest = wrapper.find('[data-testid="almanac-ingest"]')

    expect(ingest.find('[role="status"][data-testid="almanac-status-region"]').exists()).toBe(true)
    expect(ingest.find('[role="alert"][data-testid="almanac-alert-region"]').text()).toMatch(/may not/i)
  })

  it('announces search results in a status region and failures in an alert region', async () => {
    const wrapper = await mountSurface(SearchPage, '/almanac/search', surfaces[2]![3])

    expect(wrapper.find('[role="status"][data-testid="almanac-results-status"]').text()).toContain('1 document found')
    expect(wrapper.find('[role="alert"][data-testid="almanac-alert-region"]').exists()).toBe(true)
  })

  it('announces the comparison in a status region, and has alert regions for pointing and comparing', async () => {
    const wrapper = await mountSurface(GenerationsPage, '/almanac/generations', surfaces[5]![3])

    expect(wrapper.find('[role="status"][data-testid="almanac-compare-status"]').text()).toContain('Content differs')
    expect(wrapper.findAll('[role="alert"][data-testid="almanac-alert-region"]').length).toBeGreaterThanOrEqual(3)
  })
})
