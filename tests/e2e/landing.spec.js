const { test, expect } = require('@playwright/test');

test.describe('Landing page', () => {
  test('renders the hero and links into the app', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await page.goto('/SideKick/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Plan clearly.');
    await page.getByRole('link', { name: /Try the live demo/ }).click();
    await expect(page).toHaveURL(/login\.php/);
    expect(errors).toEqual([]);
  });

  test('demo role links prefill the login form', async ({ page }) => {
    await page.goto('/SideKick/');
    await page.getByRole('link', { name: 'Freelancer', exact: true }).click();
    await expect(page.locator('#email')).toHaveValue('freelancer@test.com');
  });

  test('signed-in visitors get a dashboard button instead of sign-up', async ({ page }) => {
    await page.request.post('api/auth/login.php', { data: { email: 'manager@test.com', password: 'ManagerPass123!' } });
    await page.goto('/SideKick/');
    await page.getByRole('link', { name: /Open your dashboard/ }).click();
    await expect(page).toHaveURL(/project_manager\/dashboard\.php/);
  });

  test('product screenshots load', async ({ page }) => {
    await page.goto('/SideKick/');
    for (const img of await page.locator('#features img:visible').all()) {
      await img.scrollIntoViewIfNeeded();
      await expect.poll(() => img.evaluate((i) => i.complete && i.naturalWidth > 0)).toBe(true);
    }
  });
});
