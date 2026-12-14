<?php
/**
 * The signed-in user's notes. GET /api/notes/read.php
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['GET']);

sk_guard(function () use ($pdo, $v) {
    $stmt = $pdo->prepare('
        SELECT n.note_id AS id, n.title, n.content, n.project_id, p.project_name, n.created_at, n.updated_at
        FROM note n LEFT JOIN project p ON p.project_id = n.project_id
        WHERE n.user_id = ? ORDER BY n.updated_at DESC');
    $stmt->execute([$v['user_id']]);
    $notes = array_map(fn($n) => ['id' => (int) $n['id'], 'project_id' => $n['project_id'] ? (int) $n['project_id'] : null] + $n, $stmt->fetchAll(PDO::FETCH_ASSOC));
    respond_json('success', 'Notes retrieved', ['notes' => $notes]);
});
