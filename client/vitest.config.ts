import { defineVitestConfig } from '@nuxt/test-utils/config'
import { resolve } from 'path'

export default defineVitestConfig({
  test: {
    alias: {
      '~~': resolve(import.meta.dirname, './'),
      '~': resolve(import.meta.dirname, './app'),
      '@fixtures': resolve(import.meta.dirname, './tests/fixtures'),
    },
    environment: 'nuxt',
    // You can also use 'jsdom' or 'happy-dom' for lighter tests
    environmentOptions: {
      nuxt: {
        rootDir: './',
        domEnvironment: 'jsdom', // or 'happy-dom'
      },
    },
    include: [
      'tests/unit/**/*.{test,spec}.{js,mjs,cjs,ts,mts,cts,jsx,tsx}',
      // 'app/**/*.{test,spec}.{js,mjs,cjs,ts,mts,cts,jsx,tsx}',
    ],
    exclude: ['**/node_modules/**', '**/cypress/**', '**/playwright/**'],
    // coverage: {
    //   provider: 'v8',
    //   reporter: ['text', 'json-summary', 'html'],
    // },
    server: {
      deps: {
        inline: ['vuetify'],
      },
    },
    setupFiles: ['./tests/unit/setup.ts'],
  },
})
