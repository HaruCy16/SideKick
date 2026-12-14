<?php
$can_edit = in_array($current_role, SK_PROJECT_EDITORS, true);
$header_actions = $can_edit
    ? '<button type="button" class="btn btn-primary" onclick="openCreateModal()"><i class="ti ti-plus text-base" aria-hidden="true"></i>New project</button>'
    : '';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';
?>

<!-- Toolbar -->
<div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
  <div class="relative w-full lg:max-w-xs">
    <label for="searchInput" class="sr-only">Search projects</label>
    <i class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
    <input type="search" id="searchInput" class="input pl-9" placeholder="Search by name or description"
           value="<?= e($_GET['q'] ?? '') ?>">
  </div>
  <div class="flex gap-1 overflow-x-auto rounded-md bg-slate-100 p-1 dark:bg-slate-800/70" role="group" aria-label="Filter by status" id="statusFilter">
    <?php foreach (['all' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'on_hold' => 'On hold', 'completed' => 'Completed'] as $val => $lbl): ?>
      <button type="button" data-status="<?= e($val) ?>" aria-pressed="<?= $val === 'all' ? 'true' : 'false' ?>"
              class="h-8 whitespace-nowrap rounded px-3 text-xs font-semibold text-slate-600 transition-colors aria-pressed:bg-white aria-pressed:text-slate-900 aria-pressed:shadow-sm hover:text-slate-900 dark:text-slate-400 dark:aria-pressed:bg-slate-700 dark:aria-pressed:text-white">
        <?= e($lbl) ?> <span class="tabular ml-1 text-slate-400" data-count="<?= e($val) ?>"></span>
      </button>
    <?php endforeach; ?>
  </div>
</div>

<!-- Grid -->
<div id="projectsList" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" aria-live="polite">
  <?php for ($i = 0; $i < 6; $i++): ?>
    <div class="card p-5 space-y-4" aria-hidden="true">
      <div class="skeleton h-4 w-2/3"></div><div class="skeleton h-3 w-full"></div><div class="skeleton h-3 w-4/5"></div><div class="skeleton h-1.5 w-full"></div>
    </div>
  <?php endfor; ?>
</div>
<div id="emptyState" hidden class="card empty-state">
  <i class="ti ti-briefcase-off" aria-hidden="true"></i>
  <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">No projects match</p>
  <p class="mt-1 text-sm">Try another search term or status filter.</p>
</div>

<?php if ($can_edit): ?>
<!-- Create / edit modal -->
<div id="projectModal" data-modal hidden class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="card max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-b-none shadow-xl sm:rounded-lg">
    <div class="card-header">
      <h2 id="modalTitle" class="text-base font-semibold text-slate-900 dark:text-white">New project</h2>
      <button type="button" class="btn-icon -mr-2" data-modal-close aria-label="Close"><i class="ti ti-x text-xl" aria-hidden="true"></i></button>
    </div>
    <form id="projectForm" class="card-body space-y-4">
      <input type="hidden" id="editId" value="">
      <div>
        <label for="projectName" class="label">Project name</label>
        <input type="text" id="projectName" class="input" required maxlength="120" placeholder="e.g. Website redesign" autofocus>
      </div>
      <div>
        <label for="projectDesc" class="label">Description <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea id="projectDesc" rows="3" class="input resize-none" placeholder="What does this project deliver?"></textarea>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label for="projectStatus" class="label">Status</label>
          <select id="projectStatus" class="input">
            <option value="active">Active</option><option value="pending">Pending</option>
            <option value="on_hold">On hold</option><option value="completed">Completed</option>
          </select>
        </div>
        <div>
          <label for="projectPriority" class="label">Priority</label>
          <select id="projectPriority" class="input">
            <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="projectClient" class="label">Client</label>
          <select id="projectClient" class="input"><option value="">No client yet</option></select>
        </div>
        <div>
          <label for="projectLead" class="label">Lead freelancer</label>
          <select id="projectLead" class="input"><option value="">Unassigned</option></select>
        </div>
        <div>
          <label for="projectBudget" class="label">Budget (USD)</label>
          <input type="number" id="projectBudget" class="input tabular" min="0" step="100" inputmode="decimal" placeholder="0">
        </div>
        <div>
          <label for="projectDue" class="label">Due date</label>
          <input type="date" id="projectDue" class="input dark:[color-scheme:dark]">
        </div>
        <?php if ($current_role === 'admin'): ?>
        <div class="sm:col-span-2">
          <label for="projectManager" class="label">Project manager</label>
          <select id="projectManager" class="input"><option value="">Unassigned</option></select>
        </div>
        <?php endif; ?>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveProjectBtn">Save project</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
const ROLE = <?= json_encode($current_role) ?>;
const CAN_EDIT = <?= $can_edit ? 'true' : 'false' ?>;
let allProjects = [];
let statusFilter = 'all';

async function loadProjects() {
  const res = await SK.api('/SideKick/api/projects/read.php');
  if (!res || !res.data || !res.data.success) {
    document.getElementById('projectsList').innerHTML = '';
    document.getElementById('emptyState').hidden = false;
    document.getElementById('emptyState').querySelector('p').textContent = "Couldn't load projects";
    return;
  }
  allProjects = res.data.data || [];
  render();
}

async function loadOptions() {
  const res = await SK.api('/SideKick/api/projects/options.php');
  if (!res || !res.data || !res.data.success) return;
  const fill = (id, rows) => {
    const el = document.getElementById(id);
    if (el) el.insertAdjacentHTML('beforeend', rows.map((r) => `<option value="${r.id}">${SK.text(r.label)}</option>`).join(''));
  };
  fill('projectClient', res.data.data.clients);
  fill('projectLead', res.data.data.freelancers);
  fill('projectManager', res.data.data.managers);
}

function filtered() {
  const q = document.getElementById('searchInput').value.trim().toLowerCase();
  return allProjects.filter((p) =>
    (statusFilter === 'all' || p.status === statusFilter) &&
    (!q || [p.name, p.description, p.company, p.lead_name].some((f) => (f || '').toLowerCase().includes(q)))
  );
}

/** The line of context under each project differs per role. */
function roleMeta(p) {
  const row = (icon, text) => `<span class="inline-flex min-w-0 items-center gap-1.5"><i class="ti ti-${icon} shrink-0 text-slate-400" aria-hidden="true"></i><span class="truncate">${text}</span></span>`;
  const money = (label, v) => `<div><p class="text-[11px] uppercase tracking-wide text-slate-400">${label}</p><p class="tabular text-sm font-semibold text-slate-900 dark:text-white">${SK.money(v || 0)}</p></div>`;
  if (ROLE === 'freelancer') {
    return `<div class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
      ${row('user-star', p.is_lead ? '<span class="font-semibold text-indigo-600 dark:text-indigo-400">You lead this project</span>' : 'Contributor · lead ' + SK.text(p.lead_name || 'TBC'))}
      ${row('checklist', `${p.my_open} open task${p.my_open === 1 ? '' : 's'} for you`)}
      ${row('user', 'PM ' + SK.text(p.manager_name || 'TBC'))}
    </div>`;
  }
  const people = ROLE === 'client'
    ? row('user', 'Managed by ' + SK.text(p.manager_name || 'TBC')) + row('code', 'Lead ' + SK.text(p.lead_name || 'TBC'))
    : row('building', SK.text(p.company || 'No client')) + row('code', SK.text(p.lead_name || 'Unassigned')) + (ROLE === 'admin' ? row('user', SK.text(p.manager_name || 'No PM')) : '');
  return `<div class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">${people}</div>
    <div class="mt-4 grid grid-cols-3 gap-2 rounded-md bg-slate-50 p-3 dark:bg-slate-800/50">
      ${money('Budget', p.budget)}${money(ROLE === 'client' ? 'Billed' : 'Invoiced', p.invoiced)}${money('Paid', p.paid)}
    </div>`;
}

function render() {
  const list = document.getElementById('projectsList');
  const items = filtered();

  document.querySelectorAll('[data-count]').forEach((el) => {
    const s = el.dataset.count;
    el.textContent = s === 'all' ? allProjects.length : allProjects.filter((p) => p.status === s).length;
  });

  const empty = document.getElementById('emptyState');
  empty.hidden = items.length > 0;
  if (!allProjects.length) {
    empty.querySelector('p').textContent = ROLE === 'client' ? 'No projects yet' : ROLE === 'freelancer' ? 'No projects assigned to you yet' : 'No projects yet';
  }
  list.innerHTML = items.map((p) => {
    const progress = Math.max(0, Math.min(100, Number(p.progress) || 0));
    const overdue = p.due && p.status !== 'completed' && new Date(p.due) < new Date(new Date().toDateString());
    return `
    <article class="card group flex flex-col p-5 transition-shadow hover:shadow-md">
      <div class="flex items-start justify-between gap-3">
        <h3 class="text-base font-semibold leading-snug text-slate-900 dark:text-white">${SK.text(p.name)}</h3>
        <span class="badge badge-dot badge-${SK.esc(p.status)} shrink-0">${SK.label(p.status)}</span>
      </div>
      <p class="mt-1.5 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">${SK.text(p.description || 'No description')}</p>
      ${roleMeta(p)}
      <div class="mt-5">
        <div class="mb-1.5 flex justify-between text-xs"><span class="text-slate-500 dark:text-slate-400">${p.tasks_done} of ${p.tasks_total} tasks done</span><span class="tabular font-semibold text-slate-700 dark:text-slate-200">${progress}%</span></div>
        <div class="progress" role="progressbar" aria-valuenow="${progress}" aria-valuemin="0" aria-valuemax="100" aria-label="Progress"><span style="width:${progress}%"></span></div>
      </div>
      <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4 dark:border-slate-800 [margin-top:1.25rem]">
        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
          <span class="badge badge-${SK.esc(p.priority || 'medium')}">${SK.label(p.priority || 'medium')}</span>
          ${p.due ? `<span class="inline-flex items-center gap-1 ${overdue ? 'font-semibold text-red-600 dark:text-red-400' : ''}"><i class="ti ti-calendar" aria-hidden="true"></i>${overdue ? 'Overdue · ' : 'Due '}${SK.fmtDate(p.due, { month: 'short', day: 'numeric' })}</span>` : ''}
        </div>
        ${p.can_edit ? `
        <div class="flex gap-1">
          <button type="button" class="btn-icon h-8 w-8" onclick="editProject(${p.id})" aria-label="Edit ${SK.text(p.name)}"><i class="ti ti-pencil" aria-hidden="true"></i></button>
          <button type="button" class="btn-icon h-8 w-8 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-950/40" onclick="deleteProject(${p.id})" aria-label="Delete ${SK.text(p.name)}"><i class="ti ti-trash" aria-hidden="true"></i></button>
        </div>` : ''}
      </div>
    </article>`;
  }).join('');
}

const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };

function openCreateModal() {
  document.getElementById('modalTitle').textContent = 'New project';
  document.getElementById('projectForm').reset();
  setVal('editId', '');
  SK.modal.open('projectModal');
}

function editProject(id) {
  const p = allProjects.find((x) => x.id === id);
  if (!p) return;
  document.getElementById('modalTitle').textContent = 'Edit project';
  setVal('editId', id);
  setVal('projectName', SK.decode(p.name));
  setVal('projectDesc', SK.decode(p.description || ''));
  setVal('projectStatus', p.status);
  setVal('projectPriority', p.priority || 'medium');
  setVal('projectClient', p.client_id);
  setVal('projectLead', p.freelancer_id);
  setVal('projectBudget', p.budget);
  setVal('projectDue', p.due);
  setVal('projectManager', p.manager_id);
  SK.modal.open('projectModal');
}

async function submitProject(e) {
  e.preventDefault();
  const btn = document.getElementById('saveProjectBtn');
  const id = document.getElementById('editId').value;
  const v = (x) => document.getElementById(x)?.value ?? '';
  const payload = {
    name: v('projectName').trim(), description: v('projectDesc').trim(),
    status: v('projectStatus'), priority: v('projectPriority'),
    client_id: v('projectClient'), freelancer_id: v('projectLead'),
    budget: v('projectBudget'), due: v('projectDue'),
  };
  if (document.getElementById('projectManager')) payload.manager_id = v('projectManager');
  if (id) payload.project_id = Number(id);
  btn.disabled = true;
  const res = await SK.api(`/SideKick/api/projects/${id ? 'update' : 'create'}.php`, { method: 'POST', body: JSON.stringify(payload) });
  btn.disabled = false;
  if (!res || !res.data || !res.data.success) {
    SK.toast((res && res.data && res.data.message) || 'Could not save the project', 'error');
    return;
  }
  SK.modal.close('projectModal');
  SK.toast(id ? 'Project updated' : 'Project created', 'success');
  loadProjects();
}

async function deleteProject(id) {
  const p = allProjects.find((x) => x.id === id);
  if (!p || !confirm(`Delete "${SK.decode(p.name)}" and its ${p.tasks_total} task(s)? This cannot be undone.`)) return;
  const res = await SK.api('/SideKick/api/projects/delete.php?id=' + id, { method: 'DELETE' });
  if (!res || !res.data || !res.data.success) {
    SK.toast((res && res.data && res.data.message) || 'Could not delete the project', 'error');
    return;
  }
  allProjects = allProjects.filter((x) => x.id !== id);
  render();
  SK.toast('Project deleted', 'success');
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('searchInput').addEventListener('input', render);
  document.querySelectorAll('#statusFilter button').forEach((b) =>
    b.addEventListener('click', () => {
      statusFilter = b.dataset.status;
      document.querySelectorAll('#statusFilter button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      render();
    })
  );
  document.getElementById('projectForm')?.addEventListener('submit', submitProject);
  loadProjects();
  if (CAN_EDIT) loadOptions();
});
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
