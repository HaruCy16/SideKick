<?php
function sk_note_fields(PDO $pdo, array $v, array $d): array
{
    $title = sk_str($d, 'title', 200);
    $content = sk_str($d, 'content', 20000);
    if ($title === '' || $content === '') {
        respond_json('error', 'A note needs a title and some content.', null, 422);
    }
    $project = !empty($d['project_id']) ? (int) $d['project_id'] : null;
    if ($project && !sk_can_see_project($pdo, $v, $project)) {
        respond_json('error', 'You can only link notes to your own projects.', null, 403);
    }
    return [$title, $content, $project];
}
