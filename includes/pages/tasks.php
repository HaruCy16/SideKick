<?php
$main_class = 'px-4 py-6 sm:px-6 lg:px-8 lg:py-8';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';
?>

<div id="loadError" hidden class="card mb-6 flex items-center gap-3 border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300" role="alert">
  <i class="ti ti-alert-circle text-lg" aria-hidden="true"></i>
  <span class="flex-1">We couldn't load tasks.</span>
  <button type="button" class="btn btn-sm btn-secondary" onclick="loadTasks()">Retry</button>
</div>

<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
  <?php if ($current_role === 'client'): ?>
    <p class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><i class="ti ti-eye text-base" aria-hidden="true"></i>Read-only view. Your project manager keeps task status up to date.</p>
  <?php elseif ($current_role === 'freelancer'): ?>
    <p class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><i class="ti ti-hand-move text-base" aria-hidden="true"></i>Drag your cards between columns, or use the status menu on a card.</p>
  <?php else: ?>
    <p class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><i class="ti ti-users text-base" aria-hidden="true"></i><?= $current_role === 'admin' ? 'Every task in the workspace.' : 'All tasks on the projects you manage.' ?></p>
  <?php endif; ?>
  <div class="flex items-center gap-2">
    <label for="projectFilter" class="text-sm text-slate-500 dark:text-slate-400">Project</label>
    <select id="projectFilter" class="input h-9 w-56"><option value="">All projects</option></select>
  </div>
</div>

<div id="board" class="-mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0 xl:grid xl:grid-cols-4 xl:overflow-visible">
  <?php foreach ([
      'pending' => ['To do', 'circle-dashed', 'text-slate-400'],
      'in_progress' => ['In progress', 'progress', 'text-indigo-500'],
      'on_hold' => ['On hold', 'player-pause', 'text-amber-500'],
      'completed' => ['Done', 'circle-check', 'text-emerald-500'],
  ] as $status => [$label, $icon, $color]): ?>
    <section class="flex w-[85%] shrink-0 snap-start flex-col rounded-lg bg-slate-100/80 p-3 sm:w-80 xl:w-auto dark:bg-slate-900/60" aria-labelledby="col-<?= e($status) ?>">
      <header class="mb-3 flex items-center gap-2 px-1">
        <i class="ti ti-<?= e($icon) ?> <?= e($color) ?>" aria-hidden="true"></i>
        <h2 id="col-<?= e($status) ?>" class="text-sm font-semibold text-slate-700 dark:text-slate-200"><?= e($label) ?></h2>
        <span class="tabular ml-auto rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400" data-col-count="<?= e($status) ?>">0</span>
      </header>
      <div class="flex min-h-[8rem] flex-1 flex-col gap-2.5 rounded-md transition-colors" data-dropzone="<?= e($status) ?>">
        <div class="skeleton h-24" aria-hidden="true"></div>
      </div>
    </section>
  <?php endforeach; ?>
</div>

<script>
const STATUSES = { pending: 'To do', in_progress: 'In progress', on_hold: 'On hold', completed: 'Done' };
const ROLE = <?= json_encode($current_role) ?>;
let tasks = [];
let projectFilter = '';

async function loadTasks() {
  let page = 1, all = [], more = true;
  while (more && page <= 10) {
    const res = await SK.api('/SideKick/api/tasks/read.php?page=' + page);
    if (!res || !res.data || !res.data.success) { document.getElementById('loadError').hidden = false; renderBoard(); return; }
    all = all.concat(res.data.data.tasks || []);
    more = res.data.data.metadata && res.data.data.metadata.has_next_page;
    page++;
  }
  document.getElementById('loadError').hidden = true;
  tasks = all;
  const projects = [...new Map(tasks.map((t) => [String(t.project_id), t.project_name])).entries()].sort((a, b) => a[1].localeCompare(b[1]));
  document.getElementById('projectFilter').innerHTML = '<option value="">All projects</option>' +
    projects.map(([id, name]) => `<option value="${id}">${SK.text(name)}</option>`).join('');
  document.getElementById('projectFilter').value = projectFilter;
  renderBoard();
}

function card(t) {
  const assignee = [t.assignee_first_name, t.assignee_last_name].filter(Boolean).join(' ');
  const initials = assignee ? assignee.split(' ').map((s) => s[0]).join('').slice(0, 2).toUpperCase() : '?';
  const due = t.scheduled_date ? new Date(t.scheduled_date.replace(' ', 'T')) : null;
  const overdue = due && due < new Date() && t.status !== 'completed';
  const options = Object.entries(STATUSES).map(([v, l]) => `<option value="${v}" ${v === t.status ? 'selected' : ''}>${l}</option>`).join('');
  return `
    <article class="card p-3.5 shadow-sm transition-shadow hover:shadow-md ${t.can_move ? 'cursor-grab active:cursor-grabbing' : ''}" ${t.can_move ? 'draggable="true"' : ''} data-task="${t.task_id}">
      <div class="flex items-start justify-between gap-2">
        <h3 class="text-sm font-semibold leading-snug text-slate-900 dark:text-white">${SK.text(t.meeting_title)}</h3>
        <span class="badge badge-${SK.esc(t.priority || 'medium')}">${SK.label(t.priority || 'medium')}</span>
      </div>
      ${t.project_name ? `<p class="mt-1 flex items-center gap-1 truncate text-xs text-slate-500 dark:text-slate-400"><i class="ti ti-briefcase" aria-hidden="true"></i>${SK.text(t.project_name)}</p>` : ''}
      <div class="mt-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          ${ROLE === 'freelancer' ? '' : `<span class="avatar h-6 w-6 text-[10px]" title="${SK.esc(assignee || 'Unassigned')}">${SK.esc(initials)}</span>`}
          ${due ? `<span class="inline-flex items-center gap-1 text-xs ${overdue ? 'font-semibold text-red-600 dark:text-red-400' : 'text-slate-500 dark:text-slate-400'}"><i class="ti ti-calendar" aria-hidden="true"></i>${SK.fmtDate(t.scheduled_date, { month: 'short', day: 'numeric' })}</span>` : ''}
        </div>
        ${t.can_move ? `
        <label class="sr-only" for="st-${t.task_id}">Status of ${SK.text(t.meeting_title)}</label>
        <select id="st-${t.task_id}" class="h-7 rounded border border-slate-200 bg-transparent px-1.5 text-xs text-slate-600 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:text-slate-300 dark:[color-scheme:dark]" onchange="moveTask(${t.task_id}, this.value)">${options}</select>`
        : `<span class="inline-flex items-center gap-1 text-xs text-slate-400" title="${ROLE === 'client' ? 'Read-only' : 'Assigned to someone else'}"><i class="ti ti-lock" aria-hidden="true"></i>${SK.esc(STATUSES[t.status] || SK.label(t.status))}</span>`}
      </div>
    </article>`;
}

function renderBoard() {
  for (const status of Object.keys(STATUSES)) {
    const zone = document.querySelector(`[data-dropzone="${status}"]`);
    const items = tasks.filter((t) => t.status === status && (!projectFilter || String(t.project_id) === projectFilter));
    document.querySelector(`[data-col-count="${status}"]`).textContent = items.length;
    zone.innerHTML = items.length ? items.map(card).join('')
      : `<p class="flex flex-1 items-center justify-center rounded-md border-2 border-dashed border-slate-200 p-4 text-center text-xs text-slate-400 dark:border-slate-800">No tasks</p>`;
  }
  document.querySelectorAll('[data-task]').forEach((el) =>
    el.addEventListener('dragstart', (e) => { e.dataTransfer.setData('text/plain', el.dataset.task); e.dataTransfer.effectAllowed = 'move'; el.classList.add('opacity-50'); })
  );
  document.querySelectorAll('[data-task]').forEach((el) => el.addEventListener('dragend', () => el.classList.remove('opacity-50')));
}

async function moveTask(id, status) {
  const t = tasks.find((x) => x.task_id == id);
  if (!t || t.status === status) return;
  if (!t.can_move) { SK.toast(ROLE === 'client' ? 'Clients can follow tasks but not change them.' : 'You can only move tasks assigned to you.', 'warning'); return; }
  const previous = t.status;
  t.status = status;
  renderBoard();
  const res = await SK.api('/SideKick/api/tasks/update.php', { method: 'POST', body: JSON.stringify({ task_id: Number(id), status }) });
  if (res && res.data && res.data.success) {
    SK.toast(`Moved to ${STATUSES[status]}`);
  } else {
    t.status = previous;
    renderBoard();
    SK.toast((res && res.data && res.data.message) || 'Could not update the task', 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add('bg-indigo-50', 'dark:bg-indigo-500/10'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('bg-indigo-50', 'dark:bg-indigo-500/10'));
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('bg-indigo-50', 'dark:bg-indigo-500/10');
      moveTask(e.dataTransfer.getData('text/plain'), zone.dataset.dropzone);
    });
  });
  document.getElementById('projectFilter').addEventListener('change', (e) => { projectFilter = e.target.value; renderBoard(); });
  loadTasks();
});
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
