<?php
/** Create a note. POST /api/notes/create.php */
require_once __DIR__ . '/../../includes/scope.php';
require_once __DIR__ . '/save.inc.php';

[$pdo, $v] = sk_api(['POST']);

sk_guard(function () use ($pdo, $v) {
    [$title, $content, $project] = sk_note_fields($pdo, $v, sk_input());
    $pdo->prepare('INSERT INTO note (user_id, project_id, title, content) VALUES (?, ?, ?, ?)')
        ->execute([$v['user_id'], $project, $title, $content]);
    respond_json('success', 'Note created', ['id' => (int) $pdo->lastInsertId()], 201);
});
