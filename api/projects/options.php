<?php
/**
 * People that can be attached to a project (for the editor form).
 * GET /api/projects/options.php   — admins and managers only
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['GET']);
if (!in_array($v['role'], ['admin', 'manager'], true)) {
    respond_json('error', 'Only admins and project managers can edit projects.', null, 403);
}

sk_guard(function () use ($pdo, $v) {
    $list = fn(string $sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    respond_json('success', 'Options', [
        'clients' => $list("SELECT client_id AS id, CONCAT(company_name, ' (', first_name, ' ', last_name, ')') AS label FROM client ORDER BY company_name"),
        'freelancers' => $list("SELECT freelancer_id AS id, CONCAT(first_name, ' ', last_name, ' · ', COALESCE(skills, '')) AS label FROM freelancers ORDER BY first_name"),
        'managers' => $v['role'] === 'admin' ? $list("SELECT manager_id AS id, CONCAT(first_name, ' ', last_name) AS label FROM project_manager ORDER BY first_name") : [],
    ]);
});
