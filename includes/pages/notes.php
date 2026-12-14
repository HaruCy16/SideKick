<?php
require_once __DIR__ . '/../scope.php';
$viewer = sk_viewer(sk_db());
[$psql, $pparams] = sk_project_scope($viewer);
$pst = sk_db()->prepare("SELECT p.project_id, p.project_name FROM project p WHERE $psql ORDER BY p.project_name");
$pst->execute($pparams);
$note_projects = $pst->fetchAll(PDO::FETCH_ASSOC);
$header_actions = '<button type="button" class="btn btn-primary" onclick="openCreate()"><i class="ti ti-plus text-base" aria-hidden="true"></i>New note</button>';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';
?>

<div class="card grid overflow-hidden lg:h-[calc(100vh-15rem)] lg:min-h-[28rem] lg:grid-cols-[20rem_1fr]">
  <!-- List -->
  <div id="listPane" class="flex min-h-0 flex-col border-slate-200 lg:border-r dark:border-slate-800">
    <div class="border-b border-slate-200 p-3 dark:border-slate-800">
      <div class="relative">
        <label for="searchInput" class="sr-only">Search notes</label>
        <i class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
        <input class="input h-9 pl-9" id="searchInput" type="search" placeholder="Search notes">
      </div>
      <p id="noteCountLabel" class="mt-2 px-1 text-xs text-slate-500 dark:text-slate-400">Loading…</p>
    </div>
    <ul id="notesList" class="min-h-0 flex-1 overflow-y-auto" aria-label="Notes">
      <?php for ($i = 0; $i < 5; $i++): ?>
        <li class="space-y-2 border-b border-slate-100 px-4 py-3.5 dark:border-slate-800" aria-hidden="true"><div class="skeleton h-3 w-2/3"></div><div class="skeleton h-2.5 w-full"></div></li>
      <?php endfor; ?>
    </ul>
  </div>

  <!-- Viewer -->
  <div id="viewerPane" class="hidden min-h-0 overflow-y-auto lg:block">
    <div id="noteViewer" class="h-full"></div>
  </div>
</div>

<!-- Modal -->
<div id="noteModal" data-modal hidden class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="card w-full max-w-xl rounded-b-none shadow-xl sm:rounded-lg">
    <div class="card-header">
      <h2 id="modalTitle" class="text-base font-semibold text-slate-900 dark:text-white">New note</h2>
      <button type="button" class="btn-icon -mr-2" data-modal-close aria-label="Close"><i class="ti ti-x text-xl" aria-hidden="true"></i></button>
    </div>
    <form id="noteForm" class="card-body space-y-4">
      <input type="hidden" id="editId" value="">
      <div>
        <label for="f_title" class="label">Title</label>
        <input class="input" id="f_title" type="text" required maxlength="150" placeholder="e.g. Sprint planning" autofocus>
      </div>
      <div>
        <label for="f_project" class="label">Project <span class="font-normal text-slate-400">(optional)</span></label>
        <select id="f_project" class="input">
          <option value="">Not linked to a project</option>
          <?php foreach ($note_projects as $np): ?>
            <option value="<?= (int) $np['project_id'] ?>"><?= e($np['project_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="f_content" class="label">Content</label>
        <textarea class="input resize-y" id="f_content" rows="10" required placeholder="Write your note…"></textarea>
      </div>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="submitBtn">Save note</button>
      </div>
    </form>
  </div>
</div>

<script>
let allNotes = [], activeNoteId = null;
const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

async function loadNotes(selectId) {
  const res = await SK.api('/SideKick/api/notes/read.php');
  if (!res || !res.data || !res.data.success) {
    allNotes = [];
    renderList();
    showEmptyViewer("Couldn't load your notes");
    return;
  }
  allNotes = res.data.data.notes || [];
  renderList();
  const target = selectId || (isDesktop() && allNotes.length ? allNotes[0].id : null);
  if (target) viewNote(target); else showEmptyViewer();
}

function renderList() {
  const q = document.getElementById('searchInput').value.trim().toLowerCase();
  const notes = q ? allNotes.filter((n) => SK.decode(n.title).toLowerCase().includes(q) || SK.decode(n.content).toLowerCase().includes(q)) : allNotes;
  document.getElementById('noteCountLabel').textContent = `${notes.length} note${notes.length !== 1 ? 's' : ''}`;
  const list = document.getElementById('notesList');
  if (!notes.length) {
    list.innerHTML = `<li class="empty-state py-12"><i class="ti ti-notes-off" aria-hidden="true"></i><p class="text-sm">${q ? 'No notes match your search' : 'No notes yet'}</p></li>`;
    return;
  }
  list.innerHTML = notes.map((n) => `
    <li>
      <button type="button" onclick="viewNote(${n.id})" ${n.id === activeNoteId ? 'aria-current="true"' : ''}
        class="block w-full border-b border-l-2 border-b-slate-100 border-l-transparent px-4 py-3.5 text-left transition-colors hover:bg-slate-50 aria-[current=true]:border-l-indigo-600 aria-[current=true]:bg-indigo-50/60 dark:border-b-slate-800 dark:hover:bg-slate-800/50 dark:aria-[current=true]:bg-indigo-500/10">
        <span class="block truncate text-sm font-semibold text-slate-900 dark:text-white">${SK.text(n.title)}</span>
        <span class="mt-0.5 line-clamp-2 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">${SK.text(n.content)}</span>
        <span class="mt-1.5 flex items-center gap-2 text-[11px] text-slate-400">${SK.fmtDate(n.updated_at || n.created_at)}${n.project_name ? `<span class="inline-flex min-w-0 items-center gap-1 truncate"><i class="ti ti-briefcase" aria-hidden="true"></i>${SK.text(n.project_name)}</span>` : ''}</span>
      </button>
    </li>`).join('');
}

function setMobilePane(showViewer) {
  if (isDesktop()) return;
  document.getElementById('listPane').classList.toggle('hidden', showViewer);
  document.getElementById('viewerPane').classList.toggle('hidden', !showViewer);
}

function showEmptyViewer(message) {
  document.getElementById('noteViewer').innerHTML = `
    <div class="empty-state h-full"><i class="ti ti-notes" aria-hidden="true"></i>
    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">${SK.esc(message || 'Select a note')}</p>
    <p class="mt-1 text-sm">Or create a new one to get started.</p></div>`;
}

function viewNote(id) {
  const n = allNotes.find((x) => x.id === id);
  if (!n) return;
  activeNoteId = id;
  renderList();
  const words = SK.decode(n.content).trim().split(/\s+/).filter(Boolean).length;
  document.getElementById('noteViewer').innerHTML = `
    <article class="mx-auto max-w-2xl px-5 py-6 sm:px-8 sm:py-8">
      <div class="mb-6 flex items-center justify-between gap-2">
        <button type="button" class="btn btn-ghost btn-sm -ml-3 lg:hidden" onclick="setMobilePane(false)"><i class="ti ti-arrow-left" aria-hidden="true"></i>All notes</button>
        <div class="ml-auto flex gap-2">
          <button type="button" class="btn btn-secondary btn-sm" onclick="openEdit(${id})"><i class="ti ti-pencil" aria-hidden="true"></i>Edit</button>
          <button type="button" class="btn btn-danger btn-sm" onclick="deleteNote(${id})"><i class="ti ti-trash" aria-hidden="true"></i>Delete</button>
        </div>
      </div>
      <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">${SK.text(n.title)}</h2>
      <p class="mt-2 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <i class="ti ti-calendar" aria-hidden="true"></i>${SK.fmtDate(n.updated_at || n.created_at)}
        <span aria-hidden="true">·</span>${words} words
        ${n.project_name ? `<span aria-hidden="true">·</span><span class="badge badge-active"><i class="ti ti-briefcase" aria-hidden="true"></i>${SK.text(n.project_name)}</span>` : ''}
      </p>
      <div class="mt-6 whitespace-pre-wrap break-words text-[15px] leading-7 text-slate-700 dark:text-slate-300">${SK.text(n.content)}</div>
    </article>`;
  setMobilePane(true);
}

function openCreate() {
  document.getElementById('modalTitle').textContent = 'New note';
  document.getElementById('noteForm').reset();
  document.getElementById('editId').value = '';
  document.getElementById('submitBtn').textContent = 'Save note';
  SK.modal.open('noteModal');
}

function openEdit(id) {
  const n = allNotes.find((x) => x.id === id);
  if (!n) return;
  document.getElementById('modalTitle').textContent = 'Edit note';
  document.getElementById('editId').value = id;
  document.getElementById('f_title').value = SK.decode(n.title);
  document.getElementById('f_content').value = SK.decode(n.content);
  document.getElementById('f_project').value = n.project_id || '';
  document.getElementById('submitBtn').textContent = 'Update note';
  SK.modal.open('noteModal');
}

async function submitNote(e) {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  const id = document.getElementById('editId').value;
  const payload = {
    title: document.getElementById('f_title').value.trim(),
    content: document.getElementById('f_content').value.trim(),
    project_id: document.getElementById('f_project').value || null,
  };
  if (id) payload.note_id = Number(id);
  btn.disabled = true;
  const res = await SK.api(`/SideKick/api/notes/${id ? 'update' : 'create'}.php`, { method: 'POST', body: JSON.stringify(payload) });
  btn.disabled = false;
  if (!res || !res.data || !res.data.success) {
    SK.toast((res && res.data && res.data.message) || 'Could not save the note', 'error');
    return;
  }
  SK.modal.close('noteModal');
  SK.toast(id ? 'Note updated' : 'Note created', 'success');
  loadNotes(id ? Number(id) : res.data.data.id);
}

async function deleteNote(id) {
  if (!confirm('Delete this note? This cannot be undone.')) return;
  const res = await SK.api('/SideKick/api/notes/delete.php?id=' + id, { method: 'DELETE' });
  if (!res || !res.data || !res.data.success) {
    SK.toast((res && res.data && res.data.message) || 'Could not delete the note', 'error');
    return;
  }
  allNotes = allNotes.filter((n) => n.id !== id);
  activeNoteId = null;
  renderList();
  showEmptyViewer('Note deleted');
  setMobilePane(false);
  SK.toast('Note deleted', 'success');
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('searchInput').addEventListener('input', renderList);
  document.getElementById('noteForm').addEventListener('submit', submitNote);
  loadNotes();
});
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
