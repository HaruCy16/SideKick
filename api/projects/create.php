<?php
/**
 * Create a project. POST /api/projects/create.php — admins and managers.
 */
require_once __DIR__ . '/../../includes/scope.php';
require_once __DIR__ . '/save.inc.php';

[$pdo, $v] = sk_api(['POST']);
if (!in_array($v['role'], ['admin', 'manager'], true)) {
    respond_json('error', 'Only admins and project managers can create projects.', null, 403);
}

sk_guard(function () use ($pdo, $v) {
    [$fields, $errors] = sk_project_fields($pdo, $v, sk_input());
    if ($errors) {
        respond_json('error', reset($errors), ['errors' => $errors], 422);
    }
    if ($v['role'] === 'manager') {
        $fields['manager_id'] = $v['profile_id'];
    }
    $fields['start_date'] = date('Y-m-d');
    $cols = array_keys($fields);
    $pdo->prepare('INSERT INTO project (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')
        ->execute(array_values($fields));
    $id = (int) $pdo->lastInsertId();
    sk_log_activity($pdo, $v['user_id'], $id, 'created project', $fields['project_name']);
    respond_json('success', 'Project created', ['id' => $id], 201);
});
