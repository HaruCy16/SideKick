const ACCOUNTS = {
  admin:      { email: 'admin@test.com',      password: 'AdminPass123!',      folder: 'admin' },
  manager:    { email: 'manager@test.com',    password: 'ManagerPass123!',    folder: 'project_manager' },
  freelancer: { email: 'freelancer@test.com', password: 'FreelancerPass123!', folder: 'freelancer' },
  client:     { email: 'client@test.com',     password: 'ClientPass123!',     folder: 'client' },
};

const PAGES = ['dashboard', 'projects', 'notes', 'tasks', 'analytics', 'team', 'settings'];

/** Log in through the API; the session cookie is shared with `page`. */
async function loginAs(page, role) {
  const { email, password } = ACCOUNTS[role];
  const res = await page.request.post('api/auth/login.php', { data: { email, password } });
  if (!res.ok()) throw new Error(`Login as ${role} failed: ${res.status()}`);
}

/** Collect uncaught JS errors and failed same-origin requests for a page. */
function watchErrors(page) {
  const errors = [];
  page.on('pageerror', (e) => errors.push(`JS: ${e.message}`));
  page.on('response', (r) => {
    if (r.status() >= 400 && r.url().includes('/SideKick/')) errors.push(`HTTP ${r.status()}: ${r.url()}`);
  });
  return errors;
}

/** PHP notices/warnings leaked into the HTML. */
async function phpErrorsIn(page) {
  const html = await page.content();
  return [...html.matchAll(/<b>(Warning|Notice|Deprecated|Fatal error)<\/b>:\s*([^<]+)/g)].map((m) => `${m[1]}: ${m[2].trim()}`);
}

module.exports = { ACCOUNTS, PAGES, loginAs, watchErrors, phpErrorsIn };
