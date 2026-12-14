const { test, expect } = require('@playwright/test');
const { ACCOUNTS, loginAs } = require('./helpers');

// Expected numbers come from database/init/02-seed.sql. Reset the DB
// (`npm run docker:reset-db`) if these drift after manual testing.
const EXPECT = {
  admin:      { projects: 8, tasks: 26, notes: 2, canEdit: true,  movable: true,  stat: ['Revenue collected', '$19,150'] },
  manager:    { projects: 4, tasks: 16, notes: 3, canEdit: true,  movable: true,  stat: ['Open tasks', '9'] },
  freelancer: { projects: 3, tasks: 8,  notes: 3, canEdit: false, movable: true,  stat: ['Completed tasks', '3'] },
  client:     { projects: 3, tasks: 11, notes: 2, canEdit: false, movable: false, stat: ['Outstanding', '$4,725'] },
};

for (const [role, exp] of Object.entries(EXPECT)) {
  test.describe(`${role} sees their own slice`, () => {
    test.beforeEach(async ({ page }) => loginAs(page, role));
    const url = (p) => `public/${ACCOUNTS[role].folder}/${p}.php`;

    test('dashboard shows role-specific figures', async ({ page }) => {
      await page.goto(url('dashboard'));
      const card = page.locator('#stats-grid .card', { hasText: exp.stat[0] });
      await expect(card).toContainText(exp.stat[1]);
    });

    test('projects are scoped and editing matches the role', async ({ page }) => {
      await page.goto(url('projects'));
      await expect(page.locator('#projectsList article')).toHaveCount(exp.projects);
      await expect(page.getByRole('button', { name: 'New project' })).toHaveCount(exp.canEdit ? 1 : 0);
      await expect(page.locator('#projectsList [aria-label^="Edit "]')).toHaveCount(exp.canEdit ? exp.projects : 0);
    });

    test('task board is scoped and read-only for clients', async ({ page }) => {
      await page.goto(url('tasks'));
      await expect(page.locator('[data-task]')).toHaveCount(exp.tasks);
      await expect(page.locator('[data-task] select')).toHaveCount(exp.movable ? exp.tasks : 0);
    });

    test('notes are private to the user', async ({ page }) => {
      await page.goto(url('notes'));
      await expect(page.locator('#noteCountLabel')).toHaveText(`${exp.notes} notes`);
    });
  });
}

test('managers cannot edit projects they do not manage', async ({ page }) => {
  await loginAs(page, 'manager');
  const res = await page.request.post('api/projects/update.php', { data: { project_id: 5, name: 'Hijacked' } });
  expect(res.status()).toBe(403);
});

test('freelancers cannot move tasks assigned to someone else', async ({ page }) => {
  await loginAs(page, 'freelancer');
  const res = await page.request.post('api/tasks/update.php', { data: { task_id: 15, status: 'completed' } });
  expect(res.status()).toBe(403);
});

test('a note can be created, linked to a project and deleted', async ({ page }) => {
  await loginAs(page, 'client');
  await page.goto(`public/client/notes.php`);
  await page.getByRole('button', { name: 'New note' }).click();
  await page.locator('#f_title').fill('E2E note');
  await page.locator('#f_project').selectOption({ label: 'Brand Guidelines' });
  await page.locator('#f_content').fill('Created by Playwright');
  await page.locator('#submitBtn').click();
  await expect(page.locator('#noteViewer')).toContainText('Brand Guidelines');
  page.once('dialog', (d) => d.accept());
  await page.locator('#noteViewer').getByRole('button', { name: 'Delete' }).click();
  await expect(page.locator('#noteCountLabel')).toHaveText('2 notes');
});
