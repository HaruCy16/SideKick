<?php
/** Mark all of the signed-in user's notifications as read. POST /api/notifications/mark_read.php */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['POST']);

sk_guard(function () use ($pdo, $v) {
    $pdo->prepare('UPDATE notification SET is_read = TRUE WHERE user_id = ?')->execute([$v['user_id']]);
    respond_json('success', 'Notifications marked as read');
});
