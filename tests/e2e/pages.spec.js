const { test, expect } = require('@playwright/test');
const { ACCOUNTS, PAGES, loginAs, watchErrors, phpErrorsIn } = require('./helpers');

// Every page for every role: loads, no PHP warnings, no JS errors, no 404 API calls.
// A full-page screenshot of each is attached to the HTML report for design review.
for (const role of Object.keys(ACCOUNTS)) {
  test.describe(`${role} pages`, () => {
    test.beforeEach(async ({ page }) => loginAs(page, role));

    for (const name of PAGES) {
      test(`${name} renders without errors`, async ({ page }, info) => {
        const errors = watchErrors(page);
        const res = await page.goto(`public/${ACCOUNTS[role].folder}/${name}.php`);
        await page.waitForLoadState('load');
        await page.waitForTimeout(600);

        await info.attach(`${role}-${name}.png`, { body: await page.screenshot({ fullPage: true }), contentType: 'image/png' });

        expect(res.status()).toBe(200);
        await expect(page).not.toHaveURL(/login\.php/);
        expect.soft(await phpErrorsIn(page), 'PHP warnings in output').toEqual([]);
        expect.soft(errors, 'JS errors / failed requests').toEqual([]);
      });
    }

    test('dashboard shows real stats from the API', async ({ page }) => {
      await page.goto(`public/${ACCOUNTS[role].folder}/dashboard.php`);
      await expect(page.locator('#stats-grid .tabular').first()).toBeVisible({ timeout: 5000 });
      await expect(page.locator('#loadError')).toBeHidden();
    });
  });
}
