import { useTestModule } from '@refactor-circus/atrium/testing'
import Almanac from '../src/atrium'

// Almanac's registrations, strings and routes, in every test file's app.
useTestModule(Almanac)
