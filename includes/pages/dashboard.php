<?php
$page_title = 'Dashboard';
$page_subtitle = [
    'admin' => 'A snapshot of users, projects and work across the workspace.',
    'manager' => 'How your projects and team are tracking today.',
    'freelancer' => 'Your active work, deadlines and earnings at a glance.',
    'client' => 'The status of everything you have commissioned.',
][$current_role] ?? '';

$header_actions = in_array($current_role, SK_PROJECT_EDITORS, true)
    ? '<a href="' . e(sk_page_url($current_role, 'tasks')) . '" class="btn btn-secondary"><i class="ti ti-layout-kanban text-base" aria-hidden="true"></i>Task board</a>'
      . '<a href="' . e(sk_page_url($current_role, 'projects')) . '" class="btn btn-primary"><i class="ti ti-briefcase text-base" aria-hidden="true"></i>Projects</a>'
    : '<a href="' . e(sk_page_url($current_role, 'tasks')) . '" class="btn btn-primary"><i class="ti ti-layout-kanban text-base" aria-hidden="true"></i>' . ($current_role === 'client' ? 'Track tasks' : 'My tasks') . '</a>';

require __DIR__ . '/../layout/app_start.php';
?>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <p class="text-sm font-medium text-indigo-600 dark:text-indigo-400" id="greeting">Welcome back</p>
    <h1 class="page-title mt-0.5"><?= e($user['first_name']) ?>'s dashboard</h1>
    <p class="page-subtitle"><?= e($page_subtitle) ?></p>
  </div>
  <div class="flex shrink-0 flex-wrap gap-2"><?= $header_actions ?></div>
</div>

<div id="loadError" hidden class="card mb-6 flex items-center gap-3 border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300" role="alert">
  <i class="ti ti-alert-circle text-lg" aria-hidden="true"></i>
  <span class="flex-1">We couldn't load your dashboard data.</span>
  <button type="button" class="btn btn-sm btn-secondary" onclick="loadDashboard()">Retry</button>
</div>

<!-- KPIs -->
<section aria-label="Key figures" id="stats-grid" class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
  <?php for ($i = 0; $i < 4; $i++): ?>
    <div class="card p-5" aria-hidden="true"><div class="skeleton h-3 w-24"></div><div class="skeleton mt-3 h-7 w-16"></div></div>
  <?php endfor; ?>
</section>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
  <section class="card xl:col-span-2" aria-labelledby="projHead">
    <div class="card-header">
      <h2 id="projHead" class="card-title">Active projects</h2>
      <a href="<?= e(sk_page_url($current_role, 'projects')) ?>" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">View all</a>
    </div>
    <div id="projects-list" class="divide-y divide-slate-100 dark:divide-slate-800">
      <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="flex items-center gap-4 px-5 py-4" aria-hidden="true"><div class="skeleton h-9 w-9"></div><div class="flex-1 space-y-2"><div class="skeleton h-3 w-1/2"></div><div class="skeleton h-1.5 w-full"></div></div></div>
      <?php endfor; ?>
    </div>
  </section>

  <section class="card" aria-labelledby="taskHead">
    <div class="card-header">
      <h2 id="taskHead" class="card-title">Upcoming tasks</h2>
      <a href="<?= e(sk_page_url($current_role, 'tasks')) ?>" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Board</a>
    </div>
    <ul id="tasks-list" class="divide-y divide-slate-100 dark:divide-slate-800"></ul>
  </section>

  <section class="card xl:col-span-2" aria-labelledby="actHead">
    <div class="card-header">
      <h2 id="actHead" class="card-title">Recent activity</h2>
    </div>
    <ul id="activity-list" class="divide-y divide-slate-100 dark:divide-slate-800"></ul>
  </section>

  <section class="card" aria-labelledby="spotHead">
    <div class="card-header">
      <h2 id="spotHead" class="card-title inline-flex items-center gap-2"><i id="spotIcon" class="ti ti-sparkles text-slate-400" aria-hidden="true"></i><span id="spotTitle">Overview</span></h2>
    </div>
    <ul id="spotlight-list" class="divide-y divide-slate-100 dark:divide-slate-800"></ul>
  </section>
</div>

<script>
const STAT_META = {
  total_users:     ['Users', 'users'],
  total_projects:  ['Projects', 'briefcase'],
  open_tasks:      ['Open tasks', 'checklist'],
  total_revenue:   ['Revenue collected', 'currency-dollar', 'money'],
  total_team:      ['Freelancers on your projects', 'users-group'],
  hours_month:     ['Hours logged (30 days)', 'clock', 'hours'],
  active_tasks:    ['Active tasks', 'progress'],
  completed_tasks: ['Completed tasks', 'circle-check'],
  hours_week:      ['Hours (last 7 days)', 'clock', 'hours'],
  earnings_month:  ['Earnings (30 days)', 'wallet', 'money'],
  active_projects: ['Active projects', 'rocket'],
  amount_paid:     ['Paid to date', 'receipt', 'money'],
  amount_due:      ['Outstanding', 'file-invoice', 'money'],
};

function greeting() {
  const h = new Date().getHours();
  document.getElementById('greeting').textContent = h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening';
}

async function loadDashboard() {
  const err = document.getElementById('loadError');
  const res = await SK.api('/SideKick/api/dashboard/summary.php');
  if (!res || !res.data || !res.data.success) { err.hidden = false; return; }
  err.hidden = true;
  const d = res.data;

  document.getElementById('stats-grid').innerHTML = Object.entries(d.stats || {}).map(([key, value]) => {
    const [label, icon, kind] = STAT_META[key] || [SK.label(key), 'chart-dots'];
    return `
      <div class="card p-5">
        <div class="flex items-center justify-between">
          <p class="text-sm font-medium text-slate-500 dark:text-slate-400">${SK.esc(label)}</p>
          <span class="flex h-9 w-9 items-center justify-center rounded-md bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i class="ti ti-${icon} text-lg" aria-hidden="true"></i></span>
        </div>
        <p class="tabular mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">${kind === 'money' ? SK.money(value) : kind === 'hours' ? SK.number(value) + 'h' : SK.number(value)}</p>
      </div>`;
  }).join('');

  const projects = d.projects || [];
  document.getElementById('projects-list').innerHTML = projects.length ? projects.map((p) => {
    const pct = Number(p.progress_percent) || 0;
    return `
      <div class="flex items-center gap-4 px-5 py-4">
        <span class="h-9 w-1.5 shrink-0 rounded-full" style="background:${SK.esc(p.color || '#4F46E5')}" aria-hidden="true"></span>
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-3">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">${SK.text(p.name)}</p>
            <span class="badge badge-dot badge-${SK.esc(p.status)}">${SK.label(p.status)}</span>
          </div>
          <div class="mt-2 flex items-center gap-3">
            <div class="progress flex-1"><span style="width:${pct}%"></span></div>
            <span class="tabular w-9 text-right text-xs font-semibold text-slate-600 dark:text-slate-300">${pct}%</span>
          </div>
        </div>
      </div>`;
  }).join('') : emptyRow('briefcase-off', 'No active projects yet');

  const tasks = d.my_tasks || [];
  document.getElementById('tasks-list').innerHTML = tasks.length ? tasks.map((t) => `
      <li class="flex items-start gap-3 px-5 py-3.5">
        <i class="ti ti-circle-dashed mt-0.5 text-lg text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-slate-900 dark:text-white">${SK.text(t.name)}</p>
          <p class="truncate text-xs text-slate-500 dark:text-slate-400">${SK.text(t.project_name)}${t.assignee ? ' · ' + SK.text(t.assignee) : ''}</p>
        </div>
        <span class="badge ${t.due_date === 'Overdue' || t.due_date === 'Today' ? 'badge-high' : t.due_date === 'Tomorrow' ? 'badge-pending' : 'badge-neutral'}">${SK.esc(t.due_date)}</span>
      </li>`).join('') : emptyRow('checks', 'Nothing due — you\'re all clear');

  const acts = d.recent_activity || [];
  document.getElementById('activity-list').innerHTML = acts.length ? acts.map((a) => `
      <li class="flex items-center gap-3 px-5 py-3.5">
        <span class="avatar h-8 w-8 text-xs" style="background:${SK.esc(a.avatar_color)}">${SK.esc(a.initials)}</span>
        <p class="flex-1 text-sm text-slate-600 dark:text-slate-300"><span class="font-semibold text-slate-900 dark:text-white">${SK.esc(a.user_name)}</span> ${SK.esc(a.action)} <span class="font-medium text-slate-900 dark:text-white">${SK.esc(a.target)}</span></p>
        <time class="shrink-0 text-xs text-slate-400">${SK.esc(a.timestamp)}</time>
      </li>`).join('') : emptyRow('activity', 'No recent activity');

  const spot = d.spotlight;
  if (spot) {
    document.getElementById('spotTitle').textContent = spot.title;
    document.getElementById('spotIcon').className = 'ti ti-' + spot.icon + ' text-slate-400';
    document.getElementById('spotlight-list').innerHTML = spot.rows.length ? spot.rows.map((r) => `
      <li class="flex items-center gap-3 px-5 py-3.5">
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-slate-900 dark:text-white">${SK.text(r.primary)}</p>
          ${r.secondary ? `<p class="truncate text-xs text-slate-500 dark:text-slate-400">${SK.text(r.secondary)}</p>` : ''}
        </div>
        <div class="flex shrink-0 flex-col items-end gap-1">
          ${r.money != null ? `<span class="tabular text-sm font-semibold text-slate-900 dark:text-white">${SK.money(r.money)}</span>` : ''}
          ${r.value ? `<span class="tabular text-sm font-semibold text-slate-700 dark:text-slate-200">${SK.esc(r.value)}</span>` : ''}
          ${r.badge ? `<span class="badge badge-${SK.esc(r.badge)}">${SK.esc(r.badge_label || SK.label(r.badge))}</span>` : ''}
        </div>
      </li>`).join('') : emptyRow('mood-empty', 'Nothing here yet');
  }
}

function emptyRow(icon, text) {
  return `<div class="empty-state py-10"><i class="ti ti-${icon}" aria-hidden="true"></i><p class="text-sm">${SK.esc(text)}</p></div>`;
}

document.addEventListener('DOMContentLoaded', () => { greeting(); loadDashboard(); });
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
