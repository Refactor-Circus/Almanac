import type { RouteRecordRaw } from 'vue-router'

/**
 * Almanac's pages, added to Atrium's router before its first navigation.
 * Names follow Nuxt's file-based ones (`pages/{pkg}/documents/[document].vue`
 * -> `{pkg}-documents-document`), which the screen declarations name.
 */
export const routes: RouteRecordRaw[] = [
  { path: '/almanac/library', name: 'almanac-library', component: () => import('./pages/library.vue') },
  { path: '/almanac/documents/:document', name: 'almanac-documents-document', component: () => import('./pages/documents/[document].vue') },
  { path: '/almanac/search', name: 'almanac-search', component: () => import('./pages/search.vue') },
  { path: '/almanac/evals', name: 'almanac-evals', component: () => import('./pages/evals.vue') },
  { path: '/almanac/generations', name: 'almanac-generations', component: () => import('./pages/generations.vue') }
]
