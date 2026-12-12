const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',
  timeout: 30000,
 use: {
  baseURL: 'http://127.0.0.1:8000',
  headless: true,
  screenshot: 'only-on-failure',
  trace: 'retain-on-failure',
},
  projects: [
    {
      name: 'chromium',
      use: { browserName: 'chromium' },
    },
  ],
});