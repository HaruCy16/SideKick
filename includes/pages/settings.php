<?php
require_once __DIR__ . '/../scope.php';
$profile = [];
if (isset(SK_PROFILE_TABLES[$current_role])) {
    [$tbl] = SK_PROFILE_TABLES[$current_role];
    $st = sk_db()->prepare("SELECT * FROM $tbl WHERE user_id = ?");
    $st->execute([$_SESSION['user_id']]);
    $profile = $st->fetch(PDO::FETCH_ASSOC) ?: [];
}
$is_admin = $current_role === 'admin';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';

$notification_prefs = [
    ['emailNotif', 'Email notifications', 'Receive updates by email.', true],
    ['projectNotif', 'Project updates', 'When a project you follow changes status.', true],
    ['taskNotif', 'Task assignments', 'When a task is assigned to you.', true],
    ['digestNotif', 'Weekly digest', 'A Monday summary of last week\'s activity.', false],
];
?>

<div class="max-w-3xl">
  <div role="tablist" aria-label="Settings sections" class="mb-6 flex gap-1 border-b border-slate-200 dark:border-slate-800" id="settingsTabs">
    <?php foreach (['profile' => ['Profile', 'user'], 'notifications' => ['Notifications', 'bell'], 'appearance' => ['Appearance', 'palette']] as $id => [$label, $icon]): ?>
      <button type="button" role="tab" id="tab-<?= e($id) ?>" aria-controls="panel-<?= e($id) ?>"
              aria-selected="<?= $id === 'profile' ? 'true' : 'false' ?>" tabindex="<?= $id === 'profile' ? '0' : '-1' ?>"
              class="-mb-px inline-flex h-11 items-center gap-2 border-b-2 border-transparent px-3 text-sm font-medium text-slate-500 transition-colors hover:text-slate-900 aria-selected:border-indigo-600 aria-selected:text-indigo-700 dark:text-slate-400 dark:hover:text-white dark:aria-selected:border-indigo-400 dark:aria-selected:text-indigo-300">
        <i class="ti ti-<?= e($icon) ?> text-base" aria-hidden="true"></i><?= e($label) ?>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Profile -->
  <section id="panel-profile" role="tabpanel" aria-labelledby="tab-profile" class="card">
    <div class="card-header">
      <div><h2 class="card-title">Profile information</h2><p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">This is how you appear to teammates and clients.</p></div>
    </div>
    <form id="profileForm" class="card-body space-y-5">
      <div class="flex items-center gap-4">
        <span class="avatar h-14 w-14 text-lg" id="avatarPreview"><?= e($user['initials']) ?></span>
        <div>
          <p class="text-sm font-semibold text-slate-900 dark:text-white"><?= e($user['name']) ?></p>
          <p class="text-xs text-slate-500 dark:text-slate-400"><?= e($user['role_label']) ?></p>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
          <label for="firstName" class="label">First name</label>
          <input type="text" id="firstName" class="input" autocomplete="given-name" required value="<?= e($user['first_name']) ?>" <?= $is_admin ? 'readonly' : '' ?>>
        </div>
        <div>
          <label for="lastName" class="label">Last name</label>
          <input type="text" id="lastName" class="input" autocomplete="family-name" value="<?= e($user['last_name']) ?>" <?= $is_admin ? 'readonly' : '' ?>>
        </div>
      </div>
      <?php if ($current_role === 'freelancer'): ?>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="sm:col-span-2">
          <label for="skills" class="label">Skills</label>
          <input type="text" id="skills" class="input" maxlength="500" value="<?= e($profile['skills'] ?? '') ?>" aria-describedby="skillsHelp">
          <p id="skillsHelp" class="help">Comma-separated. Managers see these when assigning work.</p>
        </div>
        <div>
          <label for="hourlyRate" class="label">Hourly rate (USD)</label>
          <input type="number" id="hourlyRate" class="input tabular" min="0" max="1000" step="0.5" inputmode="decimal" value="<?= e($profile['hourly_rate'] ?? '') ?>">
        </div>
      </div>
      <?php elseif ($current_role === 'client'): ?>
      <div>
        <label for="companyName" class="label">Company</label>
        <input type="text" id="companyName" class="input" maxlength="255" autocomplete="organization" value="<?= e($profile['company_name'] ?? '') ?>">
      </div>
      <?php endif; ?>
      <div>
        <label for="emailField" class="label">Email</label>
        <input type="email" id="emailField" class="input cursor-not-allowed bg-slate-50 text-slate-500 dark:bg-slate-800/60 dark:text-slate-400" value="<?= e($user['email']) ?>" readonly aria-describedby="emailHelp">
        <p id="emailHelp" class="help">Contact an administrator to change your sign-in email.</p>
      </div>
      <div>
        <span class="label">Role</span>
        <span class="badge badge-active"><?= e($user['role_label']) ?></span>
      </div>
      <?php if ($is_admin): ?>
      <p class="help">Administrator accounts don't have a personal profile. Names shown in the app come from the sign-in email.</p>
      <?php else: ?>
      <div class="flex justify-end gap-2 border-t border-slate-200 pt-5 dark:border-slate-800">
        <button type="reset" class="btn btn-secondary">Reset</button>
        <button type="submit" class="btn btn-primary" id="saveProfileBtn">Save changes</button>
      </div>
      <?php endif; ?>
    </form>
  </section>

  <!-- Notifications -->
  <section id="panel-notifications" role="tabpanel" aria-labelledby="tab-notifications" class="card" hidden>
    <div class="card-header">
      <div><h2 class="card-title">Notification preferences</h2><p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Stored in this browser until notification settings are saved to your account.</p></div>
    </div>
    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
      <?php foreach ($notification_prefs as [$id, $label, $desc, $default]): ?>
        <li class="flex items-center justify-between gap-6 px-5 py-4">
          <div>
            <p id="<?= e($id) ?>-label" class="text-sm font-medium text-slate-900 dark:text-white"><?= e($label) ?></p>
            <p class="text-sm text-slate-500 dark:text-slate-400"><?= e($desc) ?></p>
          </div>
          <label class="switch">
            <input type="checkbox" role="switch" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-label" data-pref <?= $default ? 'checked' : '' ?>>
            <span class="track" aria-hidden="true"></span><span class="thumb" aria-hidden="true"></span>
          </label>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- Appearance -->
  <section id="panel-appearance" role="tabpanel" aria-labelledby="tab-appearance" class="card" hidden>
    <div class="card-header"><h2 class="card-title">Theme</h2></div>
    <fieldset class="card-body">
      <legend class="sr-only">Theme</legend>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <?php foreach (['light' => ['Light', 'sun'], 'dark' => ['Dark', 'moon'], 'system' => ['System', 'device-desktop']] as $mode => [$label, $icon]): ?>
          <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-4 transition-colors hover:border-slate-300 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500 dark:border-slate-700 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-500/10">
            <input type="radio" name="theme" value="<?= e($mode) ?>" class="sr-only">
            <i class="ti ti-<?= e($icon) ?> text-xl text-slate-500 dark:text-slate-400" aria-hidden="true"></i>
            <span class="text-sm font-medium text-slate-900 dark:text-white"><?= e($label) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  </section>
</div>

<script>
// Tabs (arrow-key navigation per WAI-ARIA tabs pattern)
const tabs = [...document.querySelectorAll('[role=tab]')];
function selectTab(tab) {
  tabs.forEach((t) => {
    const on = t === tab;
    t.setAttribute('aria-selected', String(on));
    t.tabIndex = on ? 0 : -1;
    document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
  });
  tab.focus();
}
tabs.forEach((t, i) => {
  t.addEventListener('click', () => selectTab(t));
  t.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') selectTab(tabs[(i + 1) % tabs.length]);
    if (e.key === 'ArrowLeft') selectTab(tabs[(i - 1 + tabs.length) % tabs.length]);
  });
});

// Profile
document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const val = (id) => document.getElementById(id)?.value.trim();
  const payload = { first_name: val('firstName'), last_name: val('lastName') };
  if (document.getElementById('skills')) Object.assign(payload, { skills: val('skills'), hourly_rate: val('hourlyRate') });
  if (document.getElementById('companyName')) payload.company_name = val('companyName');
  const btn = document.getElementById('saveProfileBtn');
  if (btn) btn.disabled = true;
  const res = await SK.api('/SideKick/api/settings/update_profile.php', { method: 'POST', body: JSON.stringify(payload) });
  if (btn) btn.disabled = false;
  if (res && res.data && res.data.success) {
    SK.toast('Profile updated');
    document.querySelectorAll('[data-user-name]').forEach((el) => { el.textContent = `${payload.first_name} ${payload.last_name}`.trim(); });
  } else {
    SK.toast((res && res.data && res.data.message) || 'Could not save your profile', 'error');
  }
});

// Notification prefs (browser-local)
document.querySelectorAll('[data-pref]').forEach((cb) => {
  const saved = localStorage.getItem('sk_pref_' + cb.id);
  if (saved !== null) cb.checked = saved === '1';
  cb.addEventListener('change', () => {
    localStorage.setItem('sk_pref_' + cb.id, cb.checked ? '1' : '0');
    SK.toast(`${document.getElementById(cb.id + '-label').textContent} ${cb.checked ? 'on' : 'off'}`);
  });
});

// Theme
document.querySelectorAll('input[name=theme]').forEach((r) => {
  r.checked = r.value === SK.themeMode();
  r.addEventListener('change', () => SK.setTheme(r.value));
});
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
