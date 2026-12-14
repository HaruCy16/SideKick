<?php
require_once __DIR__ . '/../scope.php';
$page_head = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>';
require __DIR__ . '/../layout/app_start.php';
require __DIR__ . '/../layout/page_header.php';

$pdo = sk_db();
$v = sk_viewer($pdo);
[$ps, $pp] = sk_project_scope($v);
[$ts, $tp] = sk_task_scope($v);
$pid = $v['profile_id'];
$one = function (string $sql, array $params = []) use ($pdo) { $st = $pdo->prepare($sql); $st->execute($params); return $st->fetchColumn() ?: 0; };
$all = function (string $sql, array $params = []) use ($pdo) { $st = $pdo->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); };
$money = fn($n) => '$' . number_format((float) $n, 0);
$open = "t.status NOT IN ('completed','cancelled')";
$done30 = "t.status = 'completed' AND t.updated_at >= NOW() - INTERVAL 30 DAY";
$overdue = (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND $open AND t.scheduled_date < NOW()", $tp);
$overdueKpi = ['Overdue tasks', $overdue, $overdue ? 'Needs attention' : 'Nothing overdue', $overdue ? 'bad' : 'good', 'alert-triangle'];

// label, value, note, tone (good|bad|neutral), icon
$kpis = match ($current_role) {
    'admin' => [
        ['Revenue collected', $money($one('SELECT SUM(amount) FROM payment')), 'All paid invoices', 'neutral', 'currency-dollar'],
        ['Outstanding', $money($one("SELECT SUM(amount) FROM invoice WHERE status IN ('pending','overdue')")), $one("SELECT COUNT(*) FROM invoice WHERE status = 'overdue'") . ' invoice(s) overdue', 'bad', 'file-invoice'],
        ['Tasks completed', (int) $one("SELECT COUNT(*) FROM task t WHERE $done30"), 'Last 30 days', 'good', 'circle-check'],
        $overdueKpi,
    ],
    'manager' => [
        ['Portfolio budget', $money($one("SELECT SUM(p.budget) FROM project p WHERE $ps", $pp)), $one("SELECT COUNT(*) FROM project p WHERE $ps", $pp) . ' projects', 'neutral', 'briefcase'],
        ['Tasks completed', (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND $done30", $tp), 'Last 30 days', 'good', 'circle-check'],
        ['Hours logged', (float) $one("SELECT SUM(l.hours) FROM time_log l JOIN task t ON t.task_id = l.task_id WHERE $ts AND l.start_time >= NOW() - INTERVAL 30 DAY", $tp) . 'h', 'By your team, last 30 days', 'neutral', 'clock'],
        $overdueKpi,
    ],
    'freelancer' => [
        ['Hours logged', (float) $one('SELECT SUM(hours) FROM time_log WHERE freelancer_id = ? AND start_time >= NOW() - INTERVAL 30 DAY', [$pid]) . 'h', 'Last 30 days', 'neutral', 'clock'],
        ['Earnings', $money($one('SELECT SUM(l.hours * f.hourly_rate) FROM time_log l JOIN freelancers f ON f.freelancer_id = l.freelancer_id WHERE l.freelancer_id = ? AND l.start_time >= NOW() - INTERVAL 30 DAY', [$pid])), 'At $' . number_format((float) $one('SELECT hourly_rate FROM freelancers WHERE freelancer_id = ?', [$pid]), 0) . '/h, last 30 days', 'good', 'wallet'],
        ['Tasks completed', (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND t.status = 'completed'", $tp), 'All time', 'good', 'circle-check'],
        $overdueKpi,
    ],
    default => (function () use ($one, $ps, $pp, $ts, $tp, $pid, $money) {
        $total = (int) $one("SELECT COUNT(*) FROM task t WHERE $ts", $tp);
        $done = (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND t.status = 'completed'", $tp);
        return [
            ['Total budget', $money($one("SELECT SUM(p.budget) FROM project p WHERE $ps", $pp)), 'Across your projects', 'neutral', 'briefcase'],
            ['Paid to date', $money($one('SELECT SUM(pay.amount) FROM payment pay JOIN invoice i ON i.invoice_id = pay.invoice_id WHERE i.client_id = ?', [$pid])), 'Payments received', 'good', 'receipt'],
            ['Outstanding', $money($one("SELECT SUM(amount) FROM invoice WHERE client_id = ? AND status IN ('pending','overdue')", [$pid])), $one("SELECT COUNT(*) FROM invoice WHERE client_id = ? AND status = 'overdue'", [$pid]) . ' overdue', 'bad', 'file-invoice'],
            ['Overall progress', ($total ? round($done / $total * 100) : 0) . '%', "$done of $total tasks done", 'neutral', 'progress-check'],
        ];
    })(),
};

// ---- Chart 1: weekly trend, last 8 weeks
$weeks = [];
for ($i = 7; $i >= 0; $i--) {
    $weeks[] = date('Y-m-d', strtotime("monday this week -$i week"));
}
$bucket = function (array $rows, string $col, ?string $valCol = null) use ($weeks) {
    $out = array_fill(0, count($weeks), 0);
    foreach ($rows as $r) {
        $d = substr($r[$col], 0, 10);
        for ($i = count($weeks) - 1; $i >= 0; $i--) {
            if ($d >= $weeks[$i]) { $out[$i] += $valCol ? (float) $r[$valCol] : 1; break; }
        }
    }
    return $out;
};
$since = $weeks[0];
if ($current_role === 'freelancer') {
    $trend = ['title' => 'Hours logged per week', 'type' => 'bar', 'datasets' => [
        ['label' => 'Hours', 'data' => $bucket($all('SELECT start_time, hours FROM time_log WHERE freelancer_id = ? AND start_time >= ?', [$pid, $since]), 'start_time', 'hours'), 'color' => 'indigo'],
    ]];
} else {
    $trend = ['title' => 'Tasks created vs completed per week', 'type' => 'line', 'datasets' => [
        ['label' => 'Created', 'data' => $bucket($all("SELECT t.created_at FROM task t WHERE $ts AND t.created_at >= ?", [...$tp, $since]), 'created_at'), 'color' => 'indigo'],
        ['label' => 'Completed', 'data' => $bucket($all("SELECT t.updated_at FROM task t WHERE $ts AND t.status = 'completed' AND t.updated_at >= ?", [...$tp, $since]), 'updated_at'), 'color' => 'emerald'],
    ]];
}
$trend['labels'] = array_map(fn($w) => date('M j', strtotime($w)), $weeks);

// ---- Chart 2: status breakdown
$statusColors = ['active' => 'indigo', 'in_progress' => 'indigo', 'pending' => 'slate', 'on_hold' => 'amber', 'completed' => 'emerald', 'cancelled' => 'red'];
$statusRows = $current_role === 'freelancer'
    ? $all("SELECT t.status, COUNT(*) n FROM task t WHERE $ts GROUP BY t.status", $tp)
    : $all("SELECT p.status, COUNT(*) n FROM project p WHERE $ps GROUP BY p.status", $pp);
$status = [
    'title' => $current_role === 'freelancer' ? 'Your tasks by status' : 'Projects by status',
    'labels' => array_map(fn($r) => ucfirst(str_replace('_', ' ', $r['status'])), $statusRows),
    'data' => array_map(fn($r) => (int) $r['n'], $statusRows),
    'colors' => array_map(fn($r) => $statusColors[$r['status']] ?? 'slate', $statusRows),
];

// ---- Chart 3: role-specific breakdown
$breakdown = match ($current_role) {
    'admin' => ['title' => 'Revenue by client', 'money' => true, 'rows' => $all('SELECT c.company_name label, SUM(pay.amount) value FROM payment pay JOIN invoice i ON i.invoice_id = pay.invoice_id JOIN client c ON c.client_id = i.client_id GROUP BY c.client_id ORDER BY value DESC')],
    'manager' => ['title' => 'Open tasks by freelancer', 'rows' => $all("SELECT CONCAT(f.first_name, ' ', f.last_name) label, SUM($open) value FROM task t JOIN freelancers f ON f.freelancer_id = t.freelancer_id WHERE $ts GROUP BY f.freelancer_id ORDER BY value DESC", $tp)],
    'freelancer' => ['title' => 'Hours by project', 'suffix' => 'h', 'rows' => $all('SELECT p.project_name label, SUM(l.hours) value FROM time_log l JOIN task t ON t.task_id = l.task_id JOIN project p ON p.project_id = t.project_id WHERE l.freelancer_id = ? GROUP BY p.project_id ORDER BY value DESC', [$pid])],
    default => ['title' => 'Progress by project', 'suffix' => '%', 'max' => 100, 'rows' => $all("SELECT p.project_name label, ROUND(100 * SUM(t.status = 'completed') / NULLIF(COUNT(t.task_id), 0)) value FROM project p LEFT JOIN task t ON t.project_id = p.project_id WHERE $ps GROUP BY p.project_id ORDER BY value DESC", $pp)],
};
$breakdown['labels'] = array_column($breakdown['rows'], 'label');
$breakdown['data'] = array_map(fn($r) => (float) $r['value'], $breakdown['rows']);
unset($breakdown['rows']);
$tone = ['good' => 'text-emerald-600 dark:text-emerald-400', 'bad' => 'text-red-600 dark:text-red-400', 'neutral' => 'text-slate-500 dark:text-slate-400'];
?>

<section aria-label="Key figures" class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
  <?php foreach ($kpis as [$label, $value, $note, $t, $icon]): ?>
    <div class="card p-5">
      <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400"><?= e($label) ?></p>
        <i class="ti ti-<?= e($icon) ?> text-lg text-slate-400" aria-hidden="true"></i>
      </div>
      <p class="tabular mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white"><?= e($value) ?></p>
      <p class="mt-1 text-xs font-medium <?= $tone[$t] ?>"><?= e($note) ?></p>
    </div>
  <?php endforeach; ?>
</section>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
  <section class="card xl:col-span-2" aria-labelledby="trendHead">
    <div class="card-header"><h2 id="trendHead" class="card-title"><?= e($trend['title']) ?></h2><span class="text-xs text-slate-500 dark:text-slate-400">Last 8 weeks</span></div>
    <div class="card-body"><div class="relative h-72"><canvas id="taskTrendChart" role="img" aria-label="<?= e($trend['title']) ?> over the last 8 weeks"></canvas></div></div>
  </section>

  <section class="card" aria-labelledby="statusHead">
    <div class="card-header"><h2 id="statusHead" class="card-title"><?= e($status['title']) ?></h2></div>
    <div class="card-body"><div class="relative h-72"><canvas id="projectChart" role="img" aria-label="<?= e($status['title'] . ': ' . implode(', ', array_map(fn($l, $n) => "$n $l", $status['labels'], $status['data']))) ?>"></canvas></div></div>
  </section>

  <section class="card xl:col-span-3" aria-labelledby="teamHead">
    <div class="card-header"><h2 id="teamHead" class="card-title"><?= e($breakdown['title']) ?></h2></div>
    <div class="card-body">
      <?php if ($breakdown['labels']): ?>
        <div class="relative h-72"><canvas id="performanceChart" role="img" aria-label="<?= e($breakdown['title'] . ': ' . implode(', ', array_map(fn($l, $n) => "$l $n", $breakdown['labels'], $breakdown['data']))) ?>"></canvas></div>
      <?php else: ?>
        <div class="empty-state py-10"><i class="ti ti-chart-bar-off" aria-hidden="true"></i><p class="text-sm">No data yet</p></div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
const charts = [];

function palette() {
  const dark = SK.isDark();
  return {
    text: dark ? '#94a3b8' : '#64748b',
    grid: dark ? 'rgba(148,163,184,0.12)' : 'rgba(100,116,139,0.12)',
    surface: dark ? '#0f172a' : '#ffffff',
    indigo: '#6366f1', blue: '#3b82f6', emerald: '#10b981', amber: '#f59e0b', red: '#ef4444',
  };
}

function baseOptions(c, axes = true) {
  return {
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { position: 'bottom', labels: { color: c.text, usePointStyle: true, boxWidth: 8, padding: 16, font: { family: 'Plus Jakarta Sans' } } } },
    scales: axes ? {
      x: { grid: { display: false }, ticks: { color: c.text }, border: { display: false } },
      y: { beginAtZero: true, grid: { color: c.grid }, ticks: { color: c.text, precision: 0 }, border: { display: false } },
    } : {},
  };
}

const DATA = <?= json_encode(['trend' => $trend, 'status' => $status, 'breakdown' => $breakdown]) ?>;

function buildCharts() {
  charts.splice(0).forEach((ch) => ch.destroy());
  const c = palette();
  c.slate = SK.isDark() ? '#475569' : '#cbd5e1';
  Chart.defaults.font.family = 'Plus Jakarta Sans';

  charts.push(new Chart(document.getElementById('taskTrendChart'), {
    type: DATA.trend.type,
    data: {
      labels: DATA.trend.labels,
      datasets: DATA.trend.datasets.map((d, i) => ({
        label: d.label, data: d.data, borderColor: c[d.color],
        backgroundColor: DATA.trend.type === 'bar' ? c[d.color] : (i === 0 ? c[d.color] + '1a' : 'transparent'),
        fill: DATA.trend.type === 'line' && i === 0, tension: 0.35, pointRadius: 3,
        borderDash: i === 1 ? [5, 4] : undefined, borderRadius: 6, maxBarThickness: 40,
      })),
    },
    options: { ...baseOptions(c), plugins: { legend: { display: DATA.trend.datasets.length > 1, position: 'bottom', labels: { color: c.text, usePointStyle: true, boxWidth: 8, padding: 16 } } } },
  }));

  charts.push(new Chart(document.getElementById('projectChart'), {
    type: 'doughnut',
    data: { labels: DATA.status.labels, datasets: [{ data: DATA.status.data, backgroundColor: DATA.status.colors.map((k) => c[k]), borderColor: c.surface, borderWidth: 3 }] },
    options: { ...baseOptions(c, false), cutout: '68%' },
  }));

  const b = DATA.breakdown;
  const el = document.getElementById('performanceChart');
  if (el) {
    const fmt = (v) => b.money ? SK.money(v) : SK.number(v) + (b.suffix || '');
    const opts = baseOptions(c);
    opts.indexAxis = 'y';
    opts.plugins = { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => fmt(ctx.raw) } } };
    opts.scales = {
      x: { beginAtZero: true, max: b.max, grid: { color: c.grid }, ticks: { color: c.text, callback: fmt, precision: 0 }, border: { display: false } },
      y: { grid: { display: false }, ticks: { color: c.text }, border: { display: false } },
    };
    charts.push(new Chart(el, {
      type: 'bar',
      data: { labels: b.labels, datasets: [{ label: b.title, data: b.data, backgroundColor: c.indigo, borderRadius: 6, maxBarThickness: 28 }] },
      options: opts,
    }));
  }
}

document.addEventListener('DOMContentLoaded', buildCharts);
document.addEventListener('sk:themechange', buildCharts);
</script>

<?php require __DIR__ . '/../layout/app_end.php'; ?>
</body>
</html>
