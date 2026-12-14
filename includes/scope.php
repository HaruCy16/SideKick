<?php
/**
 * Role scoping: one place that decides which projects, tasks and people the
 * signed-in user can see and change. Used by the JSON APIs and the page templates.
 *
 *   admin       everything
 *   manager     projects they manage (project.manager_id)
 *   freelancer  projects they lead or have a task on; tasks assigned to them
 *   client      projects they own (project.client_id), read-only
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth_guard.php';

const SK_PROFILE_TABLES = [
    'manager' => ['project_manager', 'manager_id'],
    'freelancer' => ['freelancers', 'freelancer_id'],
    'client' => ['client', 'client_id'],
];

function sk_db(): PDO
{
    $pdo = $GLOBALS['pdo'] ?? null;
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Database connection unavailable');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}

/** Role-table id (manager_id / freelancer_id / client_id) for a user; null for admin. */
function sk_profile_id(PDO $pdo, string $role, int $user_id): ?int
{
    if (!isset(SK_PROFILE_TABLES[$role])) {
        return null;
    }
    [$table, $col] = SK_PROFILE_TABLES[$role];
    $stmt = $pdo->prepare("SELECT $col FROM $table WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $id = $stmt->fetchColumn();
    return $id === false ? -1 : (int) $id; // -1 matches nothing
}

/** The current viewer: ['user_id', 'role', 'profile_id']. */
function sk_viewer(PDO $pdo): array
{
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $role = (string) ($_SESSION['user_role'] ?? '');
    return ['user_id' => $uid, 'role' => $role, 'profile_id' => sk_profile_id($pdo, $role, $uid)];
}

/** WHERE fragment + params limiting project alias $a to what the viewer can see. */
function sk_project_scope(array $v, string $a = 'p'): array
{
    $pid = $v['profile_id'];
    return match ($v['role']) {
        'admin' => ['1=1', []],
        'manager' => ["$a.manager_id = ?", [$pid]],
        'client' => ["$a.client_id = ?", [$pid]],
        'freelancer' => ["($a.freelancer_id = ? OR EXISTS (SELECT 1 FROM task sx WHERE sx.project_id = $a.project_id AND sx.freelancer_id = ?))", [$pid, $pid]],
        default => ['1=0', []],
    };
}

/** WHERE fragment + params limiting task alias $a. Freelancers see only their own tasks. */
function sk_task_scope(array $v, string $a = 't'): array
{
    if ($v['role'] === 'admin') {
        return ['1=1', []];
    }
    if ($v['role'] === 'freelancer') {
        return ["$a.freelancer_id = ?", [$v['profile_id']]];
    }
    [$sql, $params] = sk_project_scope($v, 'sp');
    return ["$a.project_id IN (SELECT sp.project_id FROM project sp WHERE $sql)", $params];
}

function sk_can_see_project(PDO $pdo, array $v, int $project_id): bool
{
    [$sql, $params] = sk_project_scope($v);
    $stmt = $pdo->prepare("SELECT 1 FROM project p WHERE p.project_id = ? AND $sql");
    $stmt->execute(array_merge([$project_id], $params));
    return (bool) $stmt->fetchColumn();
}

/** Admins edit any project; managers only the projects they manage. */
function sk_can_edit_project(PDO $pdo, array $v, int $project_id): bool
{
    if ($v['role'] === 'admin') {
        return true;
    }
    if ($v['role'] !== 'manager') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM project WHERE project_id = ? AND manager_id = ?');
    $stmt->execute([$project_id, $v['profile_id']]);
    return (bool) $stmt->fetchColumn();
}

/** Can the viewer change this task's status? Clients never; freelancers only their own. */
function sk_can_move_task(PDO $pdo, array $v, array $task): bool
{
    return match ($v['role']) {
        'admin' => true,
        'manager' => sk_can_edit_project($pdo, $v, (int) $task['project_id']),
        'freelancer' => (int) $task['freelancer_id'] === $v['profile_id'],
        default => false,
    };
}

function sk_log_activity(PDO $pdo, int $user_id, ?int $project_id, string $action, string $subject): void
{
    try {
        $pdo->prepare('INSERT INTO activity (user_id, project_id, action, subject) VALUES (?, ?, ?, ?)')
            ->execute([$user_id, $project_id, $action, mb_substr($subject, 0, 255)]);
    } catch (Throwable $e) {
        log_error('Activity log failed', ['error' => $e->getMessage()]);
    }
}

/** Display name for any user id, across the role tables. */
const SK_NAME_SQL = "COALESCE(CONCAT(pm.first_name,' ',pm.last_name), CONCAT(fr.first_name,' ',fr.last_name), CONCAT(cl.first_name,' ',cl.last_name), CONCAT(UPPER(LEFT(SUBSTRING_INDEX(u.email,'@',1),1)), SUBSTRING(SUBSTRING_INDEX(u.email,'@',1),2)))";
const SK_NAME_JOINS = 'LEFT JOIN project_manager pm ON pm.user_id = u.user_id LEFT JOIN freelancers fr ON fr.user_id = u.user_id LEFT JOIN client cl ON cl.user_id = u.user_id';

/* ---- JSON API plumbing ------------------------------------------------- */

/** Start a JSON endpoint: auth check, allowed methods. Returns [$pdo, $viewer]. */
function sk_api(array $methods = ['GET']): array
{
    header('Content-Type: application/json; charset=utf-8');
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        respond_json('error', 'Method not allowed', null, 405);
    }
    if (!is_authenticated()) {
        respond_json('error', 'Unauthorized. Please log in.', null, 401);
    }
    $pdo = sk_db();
    return [$pdo, sk_viewer($pdo)];
}

function sk_input(): array
{
    $data = json_decode(file_get_contents('php://input') ?: '[]', true);
    return is_array($data) ? $data : [];
}

function sk_str(array $d, string $key, int $max): string
{
    return mb_substr(trim((string) ($d[$key] ?? '')), 0, $max);
}

function sk_enum(array $d, string $key, array $allowed, string $default): string
{
    $val = (string) ($d[$key] ?? $default);
    return in_array($val, $allowed, true) ? $val : $default;
}

function sk_time_ago(string $date): string
{
    $diff = time() - strtotime($date);
    return match (true) {
        $diff < 60 => 'just now',
        $diff < 3600 => floor($diff / 60) . 'm ago',
        $diff < 86400 => floor($diff / 3600) . 'h ago',
        $diff < 604800 => floor($diff / 86400) . 'd ago',
        default => date('M j', strtotime($date)),
    };
}

/** Run a callable and turn any exception into a 500 JSON response. */
function sk_guard(callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        log_error('API error', ['error' => $e->getMessage(), 'file' => $_SERVER['SCRIPT_NAME'] ?? '']);
        respond_json('error', 'Something went wrong on the server.', null, 500);
    }
}
