<?php
/**
 * Projects visible to the signed-in user.
 * GET /api/projects/read.php
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['GET']);

sk_guard(function () use ($pdo, $v) {
    [$ps, $pp] = sk_project_scope($v);
    $fid = $v['role'] === 'freelancer' ? $v['profile_id'] : 0;
    $stmt = $pdo->prepare("
        SELECT p.project_id, p.project_name, p.description, p.status, p.priority, p.budget,
               p.start_date, p.end_date, p.client_id, p.manager_id, p.freelancer_id,
               c.company_name, CONCAT(c.first_name, ' ', c.last_name) AS client_name,
               CONCAT(m.first_name, ' ', m.last_name) AS manager_name,
               CONCAT(f.first_name, ' ', f.last_name) AS lead_name,
               (SELECT COUNT(*) FROM task t WHERE t.project_id = p.project_id) AS task_total,
               (SELECT COUNT(*) FROM task t WHERE t.project_id = p.project_id AND t.status = 'completed') AS task_done,
               (SELECT COUNT(*) FROM task t WHERE t.project_id = p.project_id AND t.freelancer_id = ? AND t.status <> 'completed') AS my_open,
               (SELECT COALESCE(SUM(i.amount), 0) FROM invoice i WHERE i.project_id = p.project_id) AS invoiced,
               (SELECT COALESCE(SUM(pay.amount), 0) FROM payment pay JOIN invoice i ON i.invoice_id = pay.invoice_id WHERE i.project_id = p.project_id) AS paid
        FROM project p
        LEFT JOIN client c ON c.client_id = p.client_id
        LEFT JOIN project_manager m ON m.manager_id = p.manager_id
        LEFT JOIN freelancers f ON f.freelancer_id = p.freelancer_id
        WHERE $ps
        ORDER BY FIELD(p.status,'active','pending','on_hold','completed','cancelled'), p.end_date");
    $stmt->execute(array_merge([$fid], $pp));

    $rows = array_map(function ($p) use ($pdo, $v) {
        $total = (int) $p['task_total'];
        $out = [
            'id' => (int) $p['project_id'],
            'name' => $p['project_name'],
            'description' => $p['description'],
            'status' => $p['status'],
            'priority' => $p['priority'],
            'progress' => $total ? (int) round($p['task_done'] / $total * 100) : 0,
            'tasks_total' => $total,
            'tasks_done' => (int) $p['task_done'],
            'start' => $p['start_date'],
            'due' => $p['end_date'],
            'client_id' => $p['client_id'] ? (int) $p['client_id'] : null,
            'freelancer_id' => $p['freelancer_id'] ? (int) $p['freelancer_id'] : null,
            'manager_id' => $p['manager_id'] ? (int) $p['manager_id'] : null,
            'company' => $p['company_name'],
            'manager_name' => $p['manager_name'],
            'lead_name' => $p['lead_name'],
            'can_edit' => sk_can_edit_project($pdo, $v, (int) $p['project_id']),
        ];
        // Money is visible to admins, the managing PM and the paying client, not to freelancers.
        if ($v['role'] !== 'freelancer') {
            $out += ['budget' => $p['budget'] !== null ? (float) $p['budget'] : null, 'invoiced' => (float) $p['invoiced'], 'paid' => (float) $p['paid']];
        } else {
            $out += ['is_lead' => (int) $p['freelancer_id'] === $v['profile_id'], 'my_open' => (int) $p['my_open']];
        }
        return $out;
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    respond_json('success', 'Projects retrieved', $rows);
});
