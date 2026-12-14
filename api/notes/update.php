<?php
/** Update one of your notes. POST /api/notes/update.php */
require_once __DIR__ . '/../../includes/scope.php';
require_once __DIR__ . '/save.inc.php';

[$pdo, $v] = sk_api(['POST', 'PUT']);

sk_guard(function () use ($pdo, $v) {
    $d = sk_input();
    [$title, $content, $project] = sk_note_fields($pdo, $v, $d);
    $stmt = $pdo->prepare('UPDATE note SET title = ?, content = ?, project_id = ? WHERE note_id = ? AND user_id = ?');
    $stmt->execute([$title, $content, $project, (int) ($d['note_id'] ?? 0), $v['user_id']]);
    $exists = $pdo->prepare('SELECT 1 FROM note WHERE note_id = ? AND user_id = ?');
    $exists->execute([(int) ($d['note_id'] ?? 0), $v['user_id']]);
    if (!$exists->fetchColumn()) {
        respond_json('error', 'Note not found.', null, 404);
    }
    respond_json('success', 'Note updated', ['id' => (int) $d['note_id']]);
});
