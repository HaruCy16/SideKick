<?php
/**
 * Update a project. POST /api/projects/update.php — admins, or the project's manager.
 */
require_once __DIR__ . '/../../includes/scope.php';
require_once __DIR__ . '/save.inc.php';

[$pdo, $v] = sk_api(['POST', 'PUT']);

sk_guard(function () use ($pdo, $v) {
    $d = sk_input();
    $id = (int) ($d['project_id'] ?? 0);
    if (!$id || !sk_can_edit_project($pdo, $v, $id)) {
        respond_json('error', 'You can only edit projects you manage.', null, 403);
    }
    [$fields, $errors] = sk_project_fields($pdo, $v, $d);
    if ($errors) {
        respond_json('error', reset($errors), ['errors' => $errors], 422);
    }
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($fields)));
    $pdo->prepare("UPDATE project SET $set WHERE project_id = ?")->execute([...array_values($fields), $id]);
    sk_log_activity($pdo, $v['user_id'], $id, 'updated project', $fields['project_name']);
    respond_json('success', 'Project updated', ['id' => $id]);
});
