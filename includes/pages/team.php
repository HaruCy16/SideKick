<?php
require_once __DIR__ . '/../scope.php';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';

// People connected to the projects this viewer can see (admins: everyone on any project).
$pdo = sk_db();
$viewer = sk_viewer($pdo);
[$psql, $pparams] = sk_project_scope($viewer);
$st = $pdo->prepare("SELECT p.project_id, p.project_name, p.client_id, p.manager_id, p.freelancer_id FROM project p WHERE $psql");
$st->execute($pparams);
$projects = $st->fetchAll(PDO::FETCH_ASSOC);
$ids = array_column($projects, 'project_id') ?: [0];
$in = implode(',', array_map('intval', $ids));
$tasks = $pdo->query("SELECT project_id, freelancer_id, status FROM task WHERE project_id IN ($in)")->fetchAll(PDO::FETCH_ASSOC);

$links = []; // "role:profile_id" => [project names]
$open = [];  // "role:profile_id" => open task count
foreach ($projects as $p) {
    foreach (['client' => $p['client_id'], 'manager' => $p['manager_id'], 'freelancer' => $p['freelancer_id']] as $r => $id) {
        if ($id) $links["$r:$id"][$p['project_id']] = $p['project_name'];
    }
}
$names = array_column($projects, 'project_name', 'project_id');
foreach ($tasks as $t) {
    if (!$t['freelancer_id']) continue;
    $links["freelancer:{$t['freelancer_id']}"][$t['project_id']] = $names[$t['project_id']];
    if (!in_array($t['status'], ['completed', 'cancelled'], true)) {
        $open["freelancer:{$t['freelancer_id']}"] = ($open["freelancer:{$t['freelancer_id']}"] ?? 0) + 1;
    }
}
foreach ($projects as $p) { // open tasks roll up to the project's manager and client
    $n = count(array_filter($tasks, fn($t) => $t['project_id'] == $p['project_id'] && !in_array($t['status'], ['completed', 'cancelled'], true)));
    foreach (["manager:{$p['manager_id']}", "client:{$p['client_id']}"] as $k) $open[$k] = ($open[$k] ?? 0) + $n;
}

$members = [];
$people = $pdo->query("
    SELECT 'manager' AS role, m.manager_id AS pid, m.first_name, m.last_name, '' AS title, u.email, u.last_login, u.user_id
      FROM project_manager m JOIN users u ON u.user_id = m.user_id
    UNION ALL SELECT 'freelancer', f.freelancer_id, f.first_name, f.last_name, COALESCE(f.skills, 'Freelancer'), u.email, u.last_login, u.user_id
      FROM freelancers f JOIN users u ON u.user_id = f.user_id
    UNION ALL SELECT 'client', c.client_id, c.first_name, c.last_name, CONCAT('Client · ', COALESCE(c.company_name, '')), u.email, u.last_login, u.user_id
      FROM client c JOIN users u ON u.user_id = c.user_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($people as $m) {
    $key = "{$m['role']}:{$m['pid']}";
    if (!isset($links[$key]) || (int) $m['user_id'] === $viewer['user_id']) continue;
    $mins = $m['last_login'] ? (time() - strtotime($m['last_login'])) / 60 : PHP_INT_MAX;
    $m['status'] = $mins < 60 ? 'online' : ($mins < 1440 ? 'away' : 'offline');
    $m['projects'] = array_values($links[$key]);
    $m['open'] = $open[$key] ?? 0;
    $m['name'] = "{$m['first_name']} {$m['last_name']}";
    $members[] = $m;
}
usort($members, fn($a, $b) => [array_search($a['role'], ['manager', 'freelancer', 'client']), $a['name']] <=> [array_search($b['role'], ['manager', 'freelancer', 'client']), $b['name']]);

$status_style = [
    'online' => ['bg-emerald-500', 'Active now'],
    'away' => ['bg-amber-500', 'Active today'],
    'offline' => ['bg-slate-300 dark:bg-slate-600', 'Away'],
];
$by_role = array_count_values(array_column($members, 'role'));
$stats = match ($current_role) {
    'admin' => [['Members', count($members), 'users'], ['Project managers', $by_role['manager'] ?? 0, 'user-cog'], ['Freelancers', $by_role['freelancer'] ?? 0, 'user-code'], ['Clients', $by_role['client'] ?? 0, 'building']],
    'manager' => [['People on your projects', count($members), 'users'], ['Freelancers', $by_role['freelancer'] ?? 0, 'user-code'], ['Clients', $by_role['client'] ?? 0, 'building'], ['Open tasks (freelancers)', array_sum(array_map(fn($m) => $m['role'] === 'freelancer' ? $m['open'] : 0, $members)), 'checklist']],
    'freelancer' => [['Collaborators', count($members), 'users'], ['Project managers', $by_role['manager'] ?? 0, 'user-cog'], ['Fellow freelancers', $by_role['freelancer'] ?? 0, 'user-code'], ['Clients', $by_role['client'] ?? 0, 'building']],
    default => [['Your project team', count($members), 'users'], ['Project managers', $by_role['manager'] ?? 0, 'user-cog'], ['Freelancers', $by_role['freelancer'] ?? 0, 'user-code'], ['Shared projects', count($projects), 'briefcase']],
};
$role_badge = ['manager' => 'badge-active', 'freelancer' => 'badge-success', 'client' => 'badge-pending'];
?>

<section aria-label="Team figures" class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
  <?php foreach ($stats as [$label, $value, $icon]): ?>
    <div class="card flex items-center gap-4 p-5">
      <span class="flex h-10 w-10 items-center justify-center rounded-md bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i></span>
      <div>
        <p class="text-sm text-slate-500 dark:text-slate-400"><?= e($label) ?></p>
        <p class="tabular text-xl font-bold text-slate-900 dark:text-white"><?= e($value) ?></p>
      </div>
    </div>
  <?php endforeach; ?>
</section>

<?php if (!$members): ?>
<div class="card empty-state"><i class="ti ti-users" aria-hidden="true"></i><p class="text-sm font-semibold text-slate-700 dark:text-slate-200">No teammates yet</p><p class="mt-1 text-sm">People appear here once you share a project with them.</p></div>
<?php else: ?>
<section class="card overflow-hidden" aria-labelledby="membersHead">
  <div class="card-header">
    <h2 id="membersHead" class="card-title">Members</h2>
    <div class="relative w-48 sm:w-64">
      <label for="memberSearch" class="sr-only">Filter members</label>
      <i class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
      <input id="memberSearch" type="search" class="input h-9 pl-9" placeholder="Filter members">
    </div>
  </div>

  <!-- Table (md+) -->
  <div class="hidden overflow-x-auto md:block">
    <table class="table">
      <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Projects together</th><th scope="col">Status</th><th scope="col" class="text-right">Open tasks</th></tr></thead>
      <tbody>
        <?php foreach ($members as $m): ?>
          <tr data-member="<?= e(strtolower($m['name'] . ' ' . $m['title'] . ' ' . implode(' ', $m['projects']))) ?>">
            <td>
              <div class="flex items-center gap-3">
                <span class="avatar h-9 w-9 text-xs"><?= e(sk_initials($m['first_name'], $m['last_name'])) ?></span>
                <div><p class="font-semibold text-slate-900 dark:text-white"><?= e($m['name']) ?></p><a href="mailto:<?= e($m['email']) ?>" class="text-xs text-slate-500 hover:text-indigo-600 dark:text-slate-400"><?= e($m['email']) ?></a></div>
              </div>
            </td>
            <td><span class="badge <?= $role_badge[$m['role']] ?>"><?= e(ROLES[$m['role']] ?? $m['role']) ?></span><?php if ($m['title'] !== ''): ?><p class="mt-1 max-w-[14rem] truncate text-xs text-slate-500 dark:text-slate-400"><?= e($m['title']) ?></p><?php endif; ?></td>
            <td class="max-w-[16rem]"><p class="truncate text-sm" title="<?= e(implode(', ', $m['projects'])) ?>"><?= e(implode(', ', $m['projects'])) ?></p></td>
            <td><span class="inline-flex items-center gap-2 whitespace-nowrap"><span class="h-2 w-2 rounded-full <?= $status_style[$m['status']][0] ?>" aria-hidden="true"></span><?= e($status_style[$m['status']][1]) ?></span></td>
            <td class="tabular text-right font-semibold"><?= e($m['open']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Cards (mobile) -->
  <ul class="divide-y divide-slate-100 md:hidden dark:divide-slate-800">
    <?php foreach ($members as $m): ?>
      <li class="flex items-center gap-3 px-5 py-4" data-member="<?= e(strtolower($m['name'] . ' ' . $m['title'] . ' ' . implode(' ', $m['projects']))) ?>">
        <span class="relative">
          <span class="avatar h-10 w-10 text-xs"><?= e(sk_initials($m['first_name'], $m['last_name'])) ?></span>
          <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full ring-2 ring-white dark:ring-slate-900 <?= $status_style[$m['status']][0] ?>" title="<?= e($status_style[$m['status']][1]) ?>"></span>
        </span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-semibold text-slate-900 dark:text-white"><?= e($m['name']) ?></p>
          <p class="truncate text-xs text-slate-500 dark:text-slate-400"><?= e(ROLES[$m['role']] ?? $m['role']) ?> · <?= e(implode(', ', $m['projects'])) ?></p>
        </div>
        <span class="badge badge-neutral tabular shrink-0"><?= e($m['open']) ?> open</span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<script>
document.getElementById('memberSearch')?.addEventListener('input', (e) => {
  const q = e.target.value.trim().toLowerCase();
  document.querySelectorAll('[data-member]').forEach((row) => { row.hidden = q && !row.dataset.member.includes(q); });
});
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
