<?php
/**
 * Dashboard summary for the signed-in user, scoped to their role.
 * GET /api/dashboard/summary.php
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['GET']);

sk_guard(function () use ($pdo, $v) {
    $one = function (string $sql, array $params = []) use ($pdo) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() ?: 0;
    };
    [$ps, $pp] = sk_project_scope($v);
    [$ts, $tp] = sk_task_scope($v);
    $pid = $v['profile_id'];
    $open = "t.status NOT IN ('completed','cancelled')";

    // ---- Key figures (keys match STAT_META in includes/pages/dashboard.php)
    $stats = match ($v['role']) {
        'admin' => [
            'total_users' => (int) $one('SELECT COUNT(*) FROM users'),
            'total_projects' => (int) $one('SELECT COUNT(*) FROM project'),
            'open_tasks' => (int) $one("SELECT COUNT(*) FROM task t WHERE $open"),
            'total_revenue' => (float) $one('SELECT SUM(amount) FROM payment'),
        ],
        'manager' => [
            'total_projects' => (int) $one("SELECT COUNT(*) FROM project p WHERE $ps", $pp),
            'open_tasks' => (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND $open", $tp),
            'total_team' => (int) $one("SELECT COUNT(DISTINCT t.freelancer_id) FROM task t WHERE $ts", $tp),
            'hours_month' => (float) $one("SELECT SUM(l.hours) FROM time_log l JOIN task t ON t.task_id = l.task_id WHERE $ts AND l.start_time >= NOW() - INTERVAL 30 DAY", $tp),
        ],
        'freelancer' => [
            'active_tasks' => (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND $open", $tp),
            'completed_tasks' => (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND t.status = 'completed'", $tp),
            'hours_week' => (float) $one('SELECT SUM(hours) FROM time_log WHERE freelancer_id = ? AND start_time >= NOW() - INTERVAL 7 DAY', [$pid]),
            'earnings_month' => (float) $one('SELECT SUM(l.hours * f.hourly_rate) FROM time_log l JOIN freelancers f ON f.freelancer_id = l.freelancer_id WHERE l.freelancer_id = ? AND l.start_time >= NOW() - INTERVAL 30 DAY', [$pid]),
        ],
        'client' => [
            'active_projects' => (int) $one("SELECT COUNT(*) FROM project p WHERE $ps AND p.status = 'active'", $pp),
            'open_tasks' => (int) $one("SELECT COUNT(*) FROM task t WHERE $ts AND $open", $tp),
            'amount_paid' => (float) $one('SELECT SUM(pay.amount) FROM payment pay JOIN invoice i ON i.invoice_id = pay.invoice_id WHERE i.client_id = ?', [$pid]),
            'amount_due' => (float) $one("SELECT SUM(amount) FROM invoice WHERE client_id = ? AND status IN ('pending','overdue')", [$pid]),
        ],
        default => [],
    };

    // ---- Active projects with real progress (completed / total tasks)
    $stmt = $pdo->prepare("
        SELECT p.project_id AS id, p.project_name AS name, p.status, p.end_date,
               COUNT(t.task_id) AS total, SUM(t.status = 'completed') AS done
        FROM project p LEFT JOIN task t ON t.project_id = p.project_id
        WHERE $ps AND p.status IN ('active','pending','on_hold')
        GROUP BY p.project_id
        ORDER BY FIELD(p.status,'active','pending','on_hold'), p.end_date
        LIMIT 5");
    $stmt->execute($pp);
    $colors = ['#4F46E5', '#0EA5E9', '#10B981', '#F59E0B', '#EC4899'];
    $projects = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $i => $p) {
        $projects[] = [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'status' => $p['status'],
            'progress_percent' => $p['total'] ? (int) round($p['done'] / $p['total'] * 100) : 0,
            'due' => $p['end_date'],
            'color' => $colors[$i % count($colors)],
        ];
    }

    // ---- Upcoming tasks in scope
    $stmt = $pdo->prepare("
        SELECT t.task_id AS id, t.meeting_title AS name, t.priority, t.scheduled_date, p.project_name,
               CONCAT(f.first_name, ' ', f.last_name) AS assignee
        FROM task t JOIN project p ON p.project_id = t.project_id
        LEFT JOIN freelancers f ON f.freelancer_id = t.freelancer_id
        WHERE $ts AND $open
        ORDER BY t.scheduled_date IS NULL, t.scheduled_date
        LIMIT 6");
    $stmt->execute($tp);
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $tasks = array_map(function ($t) use ($today, $tomorrow, $v) {
        $d = $t['scheduled_date'] ? substr($t['scheduled_date'], 0, 10) : null;
        $label = match (true) {
            $d === null => 'No date',
            $d < $today => 'Overdue',
            $d === $today => 'Today',
            $d === $tomorrow => 'Tomorrow',
            default => date('M j', strtotime($d)),
        };
        return [
            'id' => (int) $t['id'],
            'name' => $t['name'],
            'priority' => $t['priority'],
            'due_date' => $label,
            'project_name' => $t['project_name'],
            // Managers and clients care who is doing it; freelancers already know.
            'assignee' => $v['role'] === 'freelancer' ? null : $t['assignee'],
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // ---- Activity on projects in scope
    $stmt = $pdo->prepare("
        SELECT a.action, a.subject, a.created_at, a.user_id, " . SK_NAME_SQL . " AS user_name
        FROM activity a JOIN users u ON u.user_id = a.user_id " . SK_NAME_JOINS . "
        WHERE a.project_id IN (SELECT p.project_id FROM project p WHERE $ps)
        ORDER BY a.created_at DESC LIMIT 6");
    $stmt->execute($pp);
    $avatar = ['#4F46E5', '#EC4899', '#0EA5E9', '#F59E0B', '#10B981', '#8B5CF6'];
    $activity = array_map(fn($a) => [
        'user_name' => $a['user_id'] == $v['user_id'] ? 'You' : $a['user_name'],
        'initials' => strtoupper(implode('', array_map(fn($w) => $w[0] ?? '', array_slice(explode(' ', $a['user_name']), 0, 2)))),
        'avatar_color' => $avatar[$a['user_id'] % count($avatar)],
        'action' => $a['action'],
        'target' => $a['subject'],
        'timestamp' => sk_time_ago($a['created_at']),
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));

    // ---- One role-specific panel
    $spotlight = match ($v['role']) {
        'admin' => spotlight_invoices($pdo, "i.status IN ('pending','overdue')", [], 'Unpaid invoices', 'receipt', true),
        'client' => spotlight_invoices($pdo, 'i.client_id = ?', [$v['profile_id']], 'Your invoices', 'receipt', false),
        'manager' => spotlight_workload($pdo, $ts, $tp),
        'freelancer' => spotlight_timelog($pdo, $v['profile_id']),
        default => null,
    };

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'projects' => $projects,
        'my_tasks' => $tasks,
        'recent_activity' => $activity,
        'spotlight' => $spotlight,
    ]);
});

function spotlight_invoices(PDO $pdo, string $where, array $params, string $title, string $icon, bool $show_client): array
{
    $stmt = $pdo->prepare("
        SELECT i.invoice_number, i.amount, i.status, i.due_date, p.project_name, c.company_name
        FROM invoice i JOIN project p ON p.project_id = i.project_id LEFT JOIN client c ON c.client_id = i.client_id
        WHERE $where ORDER BY FIELD(i.status,'overdue','pending','paid'), i.due_date LIMIT 5");
    $stmt->execute($params);
    return [
        'title' => $title,
        'icon' => $icon,
        'rows' => array_map(fn($r) => [
            'primary' => $r['invoice_number'],
            'secondary' => ($show_client ? $r['company_name'] . ' · ' : '') . $r['project_name'],
            'money' => (float) $r['amount'],
            'badge' => $r['status'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC)),
    ];
}

function spotlight_workload(PDO $pdo, string $ts, array $tp): array
{
    $stmt = $pdo->prepare("
        SELECT CONCAT(f.first_name, ' ', f.last_name) AS name, f.skills,
               SUM(t.status NOT IN ('completed','cancelled')) AS open_tasks,
               SUM(t.status NOT IN ('completed','cancelled') AND t.scheduled_date < NOW()) AS overdue
        FROM task t JOIN freelancers f ON f.freelancer_id = t.freelancer_id
        WHERE $ts GROUP BY f.freelancer_id ORDER BY open_tasks DESC");
    $stmt->execute($tp);
    return [
        'title' => 'Team workload',
        'icon' => 'users-group',
        'rows' => array_map(fn($r) => [
            'primary' => $r['name'],
            'secondary' => $r['skills'],
            'value' => (int) $r['open_tasks'] . ' open',
            'badge' => $r['overdue'] > 0 ? 'overdue' : null,
            'badge_label' => $r['overdue'] > 0 ? $r['overdue'] . ' overdue' : null,
        ], $stmt->fetchAll(PDO::FETCH_ASSOC)),
    ];
}

function spotlight_timelog(PDO $pdo, int $freelancer_id): array
{
    $stmt = $pdo->prepare("
        SELECT l.hours, l.description, l.start_time, t.meeting_title, p.project_name
        FROM time_log l JOIN task t ON t.task_id = l.task_id JOIN project p ON p.project_id = t.project_id
        WHERE l.freelancer_id = ? ORDER BY l.start_time DESC LIMIT 5");
    $stmt->execute([$freelancer_id]);
    return [
        'title' => 'Recent time entries',
        'icon' => 'clock',
        'rows' => array_map(fn($r) => [
            'primary' => $r['meeting_title'],
            'secondary' => $r['project_name'] . ' · ' . date('M j', strtotime($r['start_time'])),
            'value' => rtrim(rtrim(number_format((float) $r['hours'], 2), '0'), '.') . 'h',
        ], $stmt->fetchAll(PDO::FETCH_ASSOC)),
    ];
}
