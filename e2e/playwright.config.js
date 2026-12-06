// Playwright dipakai dalam mode API (APIRequestContext): tidak perlu browser / "playwright install".
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list'], ['html', { open: 'never' }], ['junit', { outputFile: 'results/junit.xml' }]],
  use: {
    baseURL: process.env.BASE_URL || 'http://127.0.0.1:8000',
    extraHTTPHeaders: { Accept: 'application/json' },
  },
});
