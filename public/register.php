<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/layout/ui.php';
$brand_heading = 'Set up your workspace in under a minute.';
$brand_copy = 'Join as a freelancer, client or project manager. Your dashboard adapts to your role.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create account · SideKick</title>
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
      <div class="w-full max-w-md">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Create your account</h1>
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
          Already have one? <a href="<?= e(sk_url('public/login.php')) ?>" class="font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Sign in</a>
        </p>

        <div id="formError" hidden role="alert" class="mt-6 flex gap-2.5 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300">
          <i class="ti ti-alert-circle mt-px text-base" aria-hidden="true"></i><span id="formErrorText"></span>
        </div>

        <form id="registerForm" class="mt-6 space-y-5" novalidate>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label for="firstName" class="label">First name</label>
              <input type="text" id="firstName" class="input" autocomplete="given-name" required>
            </div>
            <div>
              <label for="lastName" class="label">Last name</label>
              <input type="text" id="lastName" class="input" autocomplete="family-name" required>
            </div>
          </div>

          <div>
            <label for="email" class="label">Work email</label>
            <input type="email" id="email" class="input" autocomplete="email" required placeholder="you@company.com">
          </div>

          <fieldset>
            <legend class="label">I'm joining as</legend>
            <div class="grid grid-cols-3 gap-2">
              <?php foreach (['freelancer' => ['Freelancer', 'code'], 'client' => ['Client', 'building-store'], 'manager' => ['Manager', 'briefcase']] as $val => [$label, $icon]): ?>
                <label class="flex cursor-pointer flex-col items-center gap-1.5 rounded-md border border-slate-200 px-2 py-3 text-center text-sm font-medium text-slate-700 transition-colors hover:border-slate-300 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500 dark:border-slate-700 dark:text-slate-300 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-500/10 dark:has-[:checked]:text-indigo-300">
                  <input type="radio" name="role" value="<?= e($val) ?>" class="sr-only" <?= $val === 'freelancer' ? 'checked' : '' ?>>
                  <i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i><?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <div>
            <label for="password" class="label">Password</label>
            <div class="relative">
              <input type="password" id="password" class="input pr-12" autocomplete="new-password" required aria-describedby="strengthText pwReqs">
              <button type="button" id="passwordToggle" class="btn-icon absolute right-0 top-0" aria-label="Show password" aria-pressed="false"><i class="ti ti-eye text-lg" aria-hidden="true"></i></button>
            </div>
            <div id="strengthMeter" class="mt-2 grid grid-cols-4 gap-1" aria-hidden="true">
              <span class="h-1 rounded-full bg-slate-200 dark:bg-slate-800"></span><span class="h-1 rounded-full bg-slate-200 dark:bg-slate-800"></span>
              <span class="h-1 rounded-full bg-slate-200 dark:bg-slate-800"></span><span class="h-1 rounded-full bg-slate-200 dark:bg-slate-800"></span>
            </div>
            <p id="strengthText" class="help" aria-live="polite">Use at least 8 characters.</p>
            <ul id="pwReqs" class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
              <li id="req-length" class="flex items-center gap-1.5"><i class="ti ti-circle text-sm" aria-hidden="true"></i>8+ characters</li>
              <li id="req-upper" class="flex items-center gap-1.5"><i class="ti ti-circle text-sm" aria-hidden="true"></i>Uppercase letter</li>
              <li id="req-lower" class="flex items-center gap-1.5"><i class="ti ti-circle text-sm" aria-hidden="true"></i>Lowercase letter</li>
              <li id="req-number" class="flex items-center gap-1.5"><i class="ti ti-circle text-sm" aria-hidden="true"></i>Number</li>
            </ul>
          </div>

          <div>
            <label for="confirmPassword" class="label">Confirm password</label>
            <div class="relative">
              <input type="password" id="confirmPassword" class="input pr-12" autocomplete="new-password" required>
              <button type="button" id="confirmPasswordToggle" class="btn-icon absolute right-0 top-0" aria-label="Show password" aria-pressed="false"><i class="ti ti-eye text-lg" aria-hidden="true"></i></button>
            </div>
            <p id="matchError" class="field-error" hidden>Passwords don't match.</p>
          </div>

          <div>
            <label class="flex items-start gap-2.5 text-sm text-slate-600 dark:text-slate-400">
              <input type="checkbox" id="terms" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
              <span>I agree to the Terms of Service and Privacy Policy.</span>
            </label>
            <p id="termsError" class="field-error" hidden>Please accept the terms to continue.</p>
          </div>

          <button type="submit" class="btn btn-primary btn-lg w-full">Create account</button>
        </form>
      </div>
    </div>
  </main>
</div>

<script>
const $ = (id) => document.getElementById(id);
const form = $('registerForm');
const submitBtn = form.querySelector('button[type="submit"]');

function showError(msg) { $('formErrorText').textContent = msg; $('formError').hidden = !msg; }

[['passwordToggle', 'password'], ['confirmPasswordToggle', 'confirmPassword']].forEach(([btnId, inputId]) => {
  $(btnId).addEventListener('click', (e) => {
    const input = $(inputId), btn = e.currentTarget, show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', String(show));
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.querySelector('i').className = 'ti ' + (show ? 'ti-eye-off' : 'ti-eye') + ' text-lg';
  });
});

$('password').addEventListener('input', () => {
  const v = $('password').value;
  const checks = { length: v.length >= 8, upper: /[A-Z]/.test(v), lower: /[a-z]/.test(v), number: /\d/.test(v) };
  Object.entries(checks).forEach(([k, ok]) => {
    const li = $('req-' + k);
    li.classList.toggle('text-emerald-600', ok);
    li.classList.toggle('dark:text-emerald-400', ok);
    li.querySelector('i').className = 'ti ' + (ok ? 'ti-circle-check' : 'ti-circle') + ' text-sm';
  });
  const score = Object.values(checks).filter(Boolean).length;
  const colors = ['', 'bg-red-500', 'bg-amber-500', 'bg-indigo-500', 'bg-emerald-500'];
  [...$('strengthMeter').children].forEach((bar, i) => {
    bar.className = 'h-1 rounded-full ' + (v && i < score ? colors[score] : 'bg-slate-200 dark:bg-slate-800');
  });
  $('strengthText').textContent = v ? ['Too weak', 'Weak password', 'Fair password', 'Good password', 'Strong password'][score] : 'Use at least 8 characters.';
});

$('confirmPassword').addEventListener('input', () => { $('matchError').hidden = true; });
$('terms').addEventListener('change', () => { $('termsError').hidden = true; });

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  showError('');
  const payload = {
    first_name: $('firstName').value.trim(),
    last_name: $('lastName').value.trim(),
    email: $('email').value.trim(),
    role: form.querySelector('input[name=role]:checked').value,
    password: $('password').value,
    password_confirm: $('confirmPassword').value,
  };
  if (!payload.first_name || !payload.last_name || !payload.email || !payload.password) return showError('Please fill in every field.');
  if (payload.password.length < 8) return showError('Your password needs at least 8 characters.');
  if (payload.password !== payload.password_confirm) { $('matchError').hidden = false; $('confirmPassword').focus(); return; }
  if (!$('terms').checked) { $('termsError').hidden = false; $('terms').focus(); return; }

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="ti ti-loader-2 animate-spin" aria-hidden="true"></i> Creating account…';
  const res = await SK.api('/SideKick/api/auth/register.php', { method: 'POST', body: JSON.stringify(payload) });
  if (res && res.ok && res.data.success) {
    window.location.href = '/SideKick/public/login.php?registered=1';
    return;
  }
  showError((res && res.data && res.data.message) || 'Something went wrong. Please try again.');
  submitBtn.disabled = false;
  submitBtn.textContent = 'Create account';
});
</script>
</body>
</html>
