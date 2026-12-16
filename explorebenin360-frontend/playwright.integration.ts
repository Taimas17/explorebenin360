import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: './integration',
  workers: 1,
  timeout: 60000,
  expect: { timeout: 12000 },
  reporter: 'list',
  use: {
    baseURL: 'http://localhost:5175',
    launchOptions: { executablePath: process.env.CHROMIUM_PATH },
  },
  webServer: {
    command: 'npm run dev -- --host 127.0.0.1',
    url: 'http://127.0.0.1:5175',
    env: { VITE_API_BASE_URL: '/api/v1' },
  },
})
