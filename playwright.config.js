// @ts-check
const { defineConfig, devices } = require('@playwright/test');

// Run against the Docker stack: `docker compose up -d` first.
// Override with BASE_URL=http://localhost/SideKick/ to test a XAMPP install.
module.exports = defineConfig({
  testDir: './tests/e2e',
  fullyParallel: true,
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL: process.env.BASE_URL || 'http://localhost:8090/SideKick/',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'mobile', use: { ...devices['Pixel 7'] }, testMatch: /(layout|landing)\.spec\.js/ },
  ],
});
