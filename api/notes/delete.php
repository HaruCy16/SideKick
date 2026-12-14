<?php
/** Delete one of your notes. DELETE /api/notes/delete.php?id= */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['DELETE', 'POST']);

sk_guard(function () use ($pdo, $v) {
    $stmt = $pdo->prepare('DELETE FROM note WHERE note_id = ? AND user_id = ?');
    $stmt->execute([(int) ($_GET['id'] ?? 0), $v['user_id']]);
    if (!$stmt->rowCount()) {
        respond_json('error', 'Note not found.', null, 404);
    }
    respond_json('success', 'Note deleted');
});
