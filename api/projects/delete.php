<?php
/**
 * Delete a project (and its tasks). DELETE /api/projects/delete.php?id= — admins, or the project's manager.
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['DELETE', 'POST']);

sk_guard(function () use ($pdo, $v) {
    $id = (int) ($_GET['id'] ?? sk_input()['project_id'] ?? 0);
    if (!$id || !sk_can_edit_project($pdo, $v, $id)) {
        respond_json('error', 'You can only delete projects you manage.', null, 403);
    }
    $billed = $pdo->prepare('SELECT COUNT(*) FROM invoice WHERE project_id = ?');
    $billed->execute([$id]);
    if ($billed->fetchColumn() > 0) {
        respond_json('error', 'This project has invoices, so it can\'t be deleted. Set its status to Cancelled instead.', null, 409);
    }
    $pdo->prepare('DELETE FROM project WHERE project_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM activity WHERE project_id = ?')->execute([$id]);
    respond_json('success', 'Project deleted', ['id' => $id]);
});
