const { test, expect } = require('@playwright/test');
const { ACCOUNTS } = require('./helpers');

test.describe('Authentication', () => {
  test('login page shows the form', async ({ page }) => {
    await page.goto('public/login.php');
    await expect(page.locator('#email')).toBeVisible();
    await expect(page.locator('#email')).toHaveAttribute('type', 'email');
  });

  for (const [role, acc] of Object.entries(ACCOUNTS)) {
    test(`${role} logs in through the form and lands on the ${role} dashboard`, async ({ page }) => {
      await page.goto('public/login.php');
      await page.locator('#email').fill(acc.email);
      await page.locator('#passwordInput').fill(acc.password);
      await page.locator('button[type=submit]').click();
      await expect(page).toHaveURL(new RegExp(`/public/${acc.folder}/dashboard\\.php`));
    });
  }

  test('wrong password shows an inline error and stays on login', async ({ page }) => {
    await page.goto('public/login.php');
    await page.locator('#email').fill('admin@test.com');
    await page.locator('#passwordInput').fill('wrong-password');
    await page.locator('button[type=submit]').click();
    await expect(page.getByRole('alert')).toContainText('Invalid email or password');
    await expect(page).toHaveURL(/login\.php/);
  });

  test('demo account button fills the form and signs in', async ({ page }) => {
    await page.goto('public/login.php');
    await page.getByRole('button', { name: 'Client' }).click();
    await expect(page.locator('#email')).toHaveValue('client@test.com');
    await page.locator('button[type=submit]').click();
    await expect(page).toHaveURL(/\/public\/client\/dashboard\.php/);
  });

  test('protected page redirects anonymous users to login', async ({ page }) => {
    await page.goto('public/admin/projects.php');
    await expect(page).toHaveURL(/login\.php/);
  });

  test('a freelancer cannot open admin pages', async ({ page }) => {
    await page.request.post('api/auth/login.php', { data: { email: ACCOUNTS.freelancer.email, password: ACCOUNTS.freelancer.password } });
    await page.goto('public/admin/projects.php');
    await expect(page).toHaveURL(/login\.php\?forbidden=1/);
  });
});

test.describe('Security checks', () => {
  test('check_session reports anonymous users as logged out', async ({ request }) => {
    const res = await request.get('api/auth/check_session.php');
    expect(res.status(), 'get_current_user() is PHP built-in, so this is always "authenticated"').toBe(401);
  });

  test('public registration cannot create an admin account', async ({ request }) => {
    const email = `selfadmin_${Date.now()}@e2e.test`;
    const res = await request.post('api/auth/register.php', {
      data: { first_name: 'Eve', last_name: 'Admin', email, password: 'Password123!', password_confirm: 'Password123!', role: 'admin' },
    });
    expect(res.status(), 'register.php accepts role=admin').toBeGreaterThanOrEqual(400);
  });

  test('a client cannot change the status of a task', async ({ page }) => {
    await page.request.post('api/auth/login.php', { data: { email: ACCOUNTS.client.email, password: ACCOUNTS.client.password } });
    const res = await page.request.post('api/tasks/update.php', { data: { task_id: 3, status: 'pending' } });
    expect(res.status(), 'status-only updates skip the permission check').toBe(403);
  });
});
