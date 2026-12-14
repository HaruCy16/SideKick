<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/layout/ui.php';

$notice = null;
if (isset($_GET['expired'])) $notice = ['warning', 'Your session expired. Please sign in again.'];
if (isset($_GET['forbidden'])) $notice = ['error', "You don't have access to that page. Sign in with an account that does."];
if (isset($_GET['registered'])) $notice = ['success', 'Account created. You can sign in now.'];

$demo_accounts = [
    'admin' => ['Admin', 'admin@test.com', 'AdminPass123!', 'shield-lock'],
    'manager' => ['Manager', 'manager@test.com', 'ManagerPass123!', 'briefcase'],
    'freelancer' => ['Freelancer', 'freelancer@test.com', 'FreelancerPass123!', 'code'],
    'client' => ['Client', 'client@test.com', 'ClientPass123!', 'building-store'],
];
$prefill = $demo_accounts[$_GET['demo'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in · SideKick</title>
<?php sk_head_assets(); ?>
</head>
<body class="min-h-screen bg-white dark:bg-slate-950">
<div class="flex min-h-screen">
  <?php require __DIR__ . '/../includes/layout/auth_brand.php'; ?>

  <main class="flex flex-1 flex-col">
    <div class="flex h-16 items-center justify-between px-6 sm:px-10">
      <a href="<?= e(sk_url('')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="ti ti-arrow-left" aria-hidden="true"></i> Home
      </a>
      <button type="button" class="btn-icon" data-theme-toggle aria-label="Toggle dark mode">
        <i class="ti ti-moon text-xl dark:hidden" aria-hidden="true"></i><i class="ti ti-sun text-xl hidden dark:inline" aria-hidden="true"></i>
      </button>
    </div>

    <div class="flex flex-1 items-center justify-center px-6 pb-12 sm:px-10">
      <div class="w-full max-w-sm">
        <a href="<?= e(sk_url('')) ?>" class="mb-8 flex items-center gap-2.5 lg:hidden">
          <span class="flex h-9 w-9 items-center justify-center rounded-md bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white">SK</span>
          <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">SideKick</span>
        </a>

        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Sign in to SideKick</h1>
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
          New here? <a href="<?= e(sk_url('public/register.php')) ?>" class="font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Create an account</a>
        </p>

        <?php if ($notice): [$tone, $msg] = $notice; ?>
          <div class="mt-6 flex gap-2.5 rounded-md border p-3 text-sm <?= [
              'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-300',
              'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-300',
              'error' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300',
          ][$tone] ?>" role="status">
            <i class="ti ti-<?= $tone === 'success' ? 'circle-check' : 'alert-circle' ?> mt-px text-base" aria-hidden="true"></i><span><?= e($msg) ?></span>
          </div>
        <?php endif; ?>

        <div id="formError" hidden role="alert" class="mt-6 flex gap-2.5 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300">
          <i class="ti ti-alert-circle mt-px text-base" aria-hidden="true"></i><span id="formErrorText"></span>
        </div>

        <form id="loginForm" class="mt-6 space-y-5" novalidate>
          <div>
            <label for="email" class="label">Email</label>
            <input type="email" id="email" name="email" class="input input-lg" autocomplete="email" required
                   placeholder="you@company.com" value="<?= e($prefill[1] ?? '') ?>">
          </div>
          <div>
            <div class="mb-1.5 flex items-center justify-between">
              <label for="passwordInput" class="label mb-0">Password</label>
              <a href="<?= e(sk_url('public/forgot-password.php')) ?>" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Forgot password?</a>
            </div>
            <div class="relative">
              <input type="password" id="passwordInput" name="password" class="input input-lg pr-12" autocomplete="current-password" required
                     placeholder="Your password" value="<?= e($prefill[2] ?? '') ?>">
              <button type="button" id="passwordToggle" class="btn-icon absolute right-1 top-1/2 -translate-y-1/2" aria-label="Show password" aria-pressed="false">
                <i class="ti ti-eye text-lg" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg w-full">Sign in</button>
        </form>

        <div class="mt-10">
          <div class="flex items-center gap-3 text-xs font-medium uppercase tracking-wider text-slate-400">
            <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>Try a demo account<span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
          </div>
          <div class="mt-4 grid grid-cols-2 gap-2">
            <?php foreach ($demo_accounts as $key => [$label, $email, $pass, $icon]): ?>
              <button type="button" class="btn btn-secondary h-11 justify-start" data-demo-email="<?= e($email) ?>" data-demo-pass="<?= e($pass) ?>">
                <i class="ti ti-<?= e($icon) ?> text-base text-indigo-500" aria-hidden="true"></i><?= e($label) ?>
              </button>
            <?php endforeach; ?>
          </div>
          <p class="mt-3 text-center text-xs text-slate-400">Fills in the credentials. All demo data is fictional.</p>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const DASHBOARDS = {
  admin: '/SideKick/public/admin/dashboard.php',
  manager: '/SideKick/public/project_manager/dashboard.php',
  freelancer: '/SideKick/public/freelancer/dashboard.php',
  client: '/SideKick/public/client/dashboard.php',
};
const form = document.getElementById('loginForm');
const email = document.getElementById('email');
const password = document.getElementById('passwordInput');
const submitBtn = form.querySelector('button[type="submit"]');

function showError(msg) {
  document.getElementById('formErrorText').textContent = msg;
  document.getElementById('formError').hidden = !msg;
}

document.getElementById('passwordToggle').addEventListener('click', (e) => {
  const btn = e.currentTarget;
  const show = password.type === 'password';
  password.type = show ? 'text' : 'password';
  btn.setAttribute('aria-pressed', String(show));
  btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  btn.querySelector('i').className = 'ti ' + (show ? 'ti-eye-off' : 'ti-eye') + ' text-lg';
});

document.querySelectorAll('[data-demo-email]').forEach((b) =>
  b.addEventListener('click', () => {
    email.value = b.dataset.demoEmail;
    password.value = b.dataset.demoPass;
    showError('');
    submitBtn.focus();
  })
);

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  showError('');
  if (!email.value.trim() || !password.value) {
    showError('Enter your email and password.');
    (email.value.trim() ? password : email).focus();
    return;
  }
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="ti ti-loader-2 animate-spin" aria-hidden="true"></i> Signing in…';
  const res = await SK.api('/SideKick/api/auth/login.php', {
    method: 'POST',
    body: JSON.stringify({ email: email.value.trim(), password: password.value }),
  });
  if (res && res.ok && res.data.success) {
    window.location.href = DASHBOARDS[res.data.data.role] || '/SideKick/public/login.php';
    return;
  }
  showError((res && res.data && res.data.message) || 'Something went wrong. Please try again.');
  submitBtn.disabled = false;
  submitBtn.textContent = 'Sign in';
  password.select();
});
</script>
</body>
</html>
