import { defineConfig, devices } from '@playwright/test'
import { config } from 'dotenv'

// Load test environment variables globally for all tests
config({ path: '.env.test' })

export default defineConfig({
  testDir: './tests/e2e/specs',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 1,
  workers: 1,
  reporter: 'list',

  use: {
    baseURL: 'http://localhost/app/',
    trace: 'on-first-retry',
    viewport: { width: 1600, height: 1000 },
  },

  projects: [
    { name: 'setup', testMatch: /.*\.setup\.ts/, testDir: './tests/e2e/setup' },
    {
      name: 'chromium',
      dependencies: ['setup'],
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1600, height: 1000 },
      },
    },
    {
      name: 'firefox',
      dependencies: ['setup'],
      use: {
        ...devices['Desktop Firefox'],
        viewport: { width: 1600, height: 1000 },
      },
    },
    {
      name: 'webkit',
      dependencies: ['setup'],
      use: {
        ...devices['Desktop Safari'],
        viewport: { width: 1600, height: 1000 },
      },
    },
    {
      name: 'Microsoft Edge',
      dependencies: ['setup'],
      use: {
        ...devices['Desktop Edge'],
        channel: 'msedge',
        viewport: { width: 1600, height: 1000 },
      }, // or 'msedge-dev'
    },
  ],

  // webServer: {
  //   command: 'npm run dev',
  //   url: 'http://localhost',
  //   reuseExistingServer: !process.env.CI,
  // },
})
