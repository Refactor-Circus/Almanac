/// <reference types="vite/client" />
import type { paths } from '../../client/src/schema'

// Types `useAtriumIntegration('almanac')`, `useIntegrationQuery('almanac', …)` and
// `mockPackageApi('almanac', …)` by Almanac's API.
declare module '@refactor-circus/atrium' {
  interface AtriumIntegrationPaths {
    almanac: paths
  }
}
