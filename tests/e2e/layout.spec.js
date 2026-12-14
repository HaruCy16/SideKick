const { test, expect } = require('@playwright/test');
const { loginAs } = require('./helpers');

// Runs on desktop and on a mobile viewport (see playwright.config.js).
test.describe('App shell layout', () => {
  test.beforeEach(async ({ page }) => {
    await loginAs(page, 'admin');
    await page.goto('public/admin/projects.php');
  });

  test('sidebar nav icons render', async ({ page }) => {
    const glyph = await page.locator('#sidebar .ti').first().evaluate((el) => getComputedStyle(el, '::before').content);
    expect(glyph, 'icon font did not load').not.toMatch(/^(none|normal|"")$/);
  });

  test('topbar sits beside the sidebar', async ({ page, isMobile }) => {
    test.skip(isMobile, 'desktop layout only');
    const topbar = await page.locator('#topbar').boundingBox();
    expect(topbar.x).toBeGreaterThanOrEqual(256);
  });

  test('mobile sidebar opens with the menu button and closes with Escape', async ({ page, isMobile }) => {
    test.skip(!isMobile, 'mobile only');
    const sidebar = page.locator('#sidebar');
    const offscreen = async () => { const b = await sidebar.boundingBox(); return b.x + b.width <= 0; };
    expect(await offscreen()).toBe(true);
    await page.getByRole('button', { name: 'Open navigation' }).click();
    await expect.poll(offscreen).toBe(false);
    await page.keyboard.press('Escape');
    await expect.poll(offscreen).toBe(true);
  });

  test('theme toggle switches and persists dark mode', async ({ page }) => {
    const isDark = () => page.evaluate(() => document.documentElement.classList.contains('dark'));
    const before = await isDark();
    await page.getByRole('button', { name: 'Toggle dark mode' }).click();
    expect(await isDark()).toBe(!before);
    await page.reload();
    expect(await isDark()).toBe(!before);
  });

  test('no horizontal scrolling', async ({ page }) => {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow).toBeLessThanOrEqual(0);
  });
});
