import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, expect, it } from 'vitest'
import almanac, { screens } from '../src/atrium'
import AlmanacLatestEvalRun from '../src/components/AlmanacLatestEvalRun.vue'
import AlmanacLibraryOverview from '../src/components/AlmanacLibraryOverview.vue'
import AlmanacLiveGeneration from '../src/components/AlmanacLiveGeneration.vue'
import { ALMANAC_DOCUMENT_STATUSES, ALMANAC_EXPANSIONS, ALMANAC_MODES } from '../src/components/almanac'
import { searchAlmanacDocuments } from '../src/components/search'
import locale from '../src/locales/almanac.en.json'
import { expectIntegrationManifest, hasI18nKey, missingI18nKeys, useRouter, withSetup } from '@refactor-circus/atrium/testing'

// Read through a variable: Vite rewrites `new URL('…', import.meta.url)`
// into a served asset URL, which `fileURLToPath()` refuses.
const here = import.meta.url

/*
 * Almanac's integration manifest (`src/integration.json`) and the module
 * that renders it (AC 16, 17): the manifest passes the checks Atrium makes
 * when it registers it; every screen and nav path it declares has its page;
 * `src/atrium.ts` maps each screen key to that page's route and registers a
 * component for every widget and a resolver for every search source; and
 * every i18n key the module uses exists.
 */

interface Declarations {
  key: string
  version: number
  features: string[]
  navigation: { path: string }[]
  widgets: { key: string, component?: string }[]
  settings?: unknown
  search_sources: { key: string, label: string }[]
  screens: { key: string, kind: string, path: string }[]
  hooks?: unknown
}

const manifest = expectIntegrationManifest('src/integration.json', 'almanac') as unknown as Declarations

const indexSource = readFileSync(fileURLToPath(new URL('../src/atrium.ts', here)), 'utf8')

function declaredPath(path: string): string {
  return path.replace(/\(\)/g, '')
}

describe('the almanac manifest', () => {
  it('declares five screens, four nav links, three widgets and one search source', () => {
    expect(manifest.key).toBe('almanac')
    expect(manifest.version).toBe(1)
    expect(manifest.features).toEqual(['almanac.atrium'])
    expect(manifest.screens.map(screen => [screen.key, screen.kind, screen.path])).toEqual([
      ['almanac.library', 'list', '/almanac/library'],
      ['almanac.document', 'detail', '/almanac/documents/:document'],
      ['almanac.search', 'detail', '/almanac/search'],
      ['almanac.evals', 'list', '/almanac/evals'],
      ['almanac.generations', 'list', '/almanac/generations']
    ])
    expect(manifest.navigation.map(item => item.path)).toEqual(['/almanac/library', '/almanac/search', '/almanac/evals', '/almanac/generations'])
    expect(manifest.widgets.map(widget => widget.component ?? widget.key)).toEqual([
      'almanac.library-overview',
      'almanac.live-generation',
      'almanac.latest-eval-run'
    ])
    expect(manifest.settings).toBeUndefined()
    expect(manifest.hooks).toBeUndefined()
    expect(manifest.search_sources.map(source => [source.key, source.label])).toEqual([['almanac', 'Documents']])
  })

  it('has a screens entry in src/atrium.ts for every screen key, and nothing else', () => {
    expect(Object.keys(screens).sort()).toEqual(manifest.screens.map(screen => screen.key).sort())
  })

  it('has a page for every screen, at the path the manifest declares', async () => {
    const routes = (await withSetup(() => useRouter())).getRoutes()

    for (const screen of manifest.screens) {
      const route = routes.find(candidate => candidate.name === screens[screen.key])

      expect(route, screen.key).toBeDefined()
      expect(declaredPath(route!.path), screen.key).toBe(screen.path)
    }
  })

  it('resolves each path to its page', async () => {
    const router = await withSetup(() => useRouter())

    expect(manifest.navigation.map(item => router.resolve(item.path).name)).toEqual([
      screens['almanac.library'],
      screens['almanac.search'],
      screens['almanac.evals'],
      screens['almanac.generations']
    ])
    expect(router.resolve('/almanac/documents/9d3c1b2a').name).toBe(screens['almanac.document'])
  })
})

describe('the almanac registrations', () => {
  it('registers a component for each widget and a resolver for each search source, and nothing else', () => {
    expect(Object.keys(almanac.widgets ?? {})).toEqual(manifest.widgets.map(widget => widget.component ?? widget.key))
    expect(almanac.widgets?.['almanac.library-overview']).toBe(AlmanacLibraryOverview)
    expect(almanac.widgets?.['almanac.live-generation']).toBe(AlmanacLiveGeneration)
    expect(almanac.widgets?.['almanac.latest-eval-run']).toBe(AlmanacLatestEvalRun)
    expect(Object.keys(almanac.searchSources ?? {})).toEqual(manifest.search_sources.map(source => source.key))
    expect(almanac.searchSources?.['almanac']).toBe(searchAlmanacDocuments)
    expect(Object.keys(almanac.extensions ?? {})).toEqual([])
    expect(Object.keys(almanac.settingsPanels ?? {})).toEqual([])
    expect(Object.keys(almanac.liveResolvers ?? {})).toEqual([])
  })

  it('lists what it does not build at the top of src/atrium.ts', () => {
    expect(indexSource.startsWith('// Not built (decided during build, pending owner review)')).toBe(true)
    expect(indexSource).toContain('documents.purge')
    expect(indexSource).toContain('evals.judgments')
    expect(indexSource).toContain('generations.retire')
  })
})

describe('the almanac strings', () => {
  it('uses only t() keys its locale file holds', () => {
    expect(missingI18nKeys('almanac')).toEqual([])
  })

  it('words every key the module builds at run time', () => {
    const keys = [
      ...ALMANAC_DOCUMENT_STATUSES.map(status => `almanac.status.${status}`),
      ...['pending', 'parsing', 'parsed', 'chunked', 'indexed', 'unparseable', 'failed', 'superseded'].map(status => `almanac.status.${status}`),
      ...['building', 'live', 'retired'].map(status => `almanac.status.${status}`),
      ...['match', 'missing', 'missing-unpublished', 'extra', 'chunk-count-differs', 'content-differs'].map(status => `almanac.status.${status}`),
      ...['documents', 'directory'].map(kind => `almanac.collection_kind.${kind}`),
      ...['public', 'internal', 'restricted'].map(visibility => `almanac.visibility.${visibility}`),
      ...['url', 'disk', 'tarmac', 'inline'].map(source => `almanac.source_type.${source}`),
      ...ALMANAC_MODES.map(mode => `almanac.mode.${mode}`),
      ...ALMANAC_EXPANSIONS.map(expand => `almanac.expand.${expand}`),
      ...['written', 'rechunked', 'started', 'removed', 'skipped'].map(outcome => `almanac.ingest.outcome.${outcome}`),
      ...['document', 'chunk'].map(level => `almanac.evals.level_${level}`)
    ]

    for (const key of keys) {
      expect(hasI18nKey(locale, key), key).toBe(true)
    }
  })
})
