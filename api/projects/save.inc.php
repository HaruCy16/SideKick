<?php
/** Shared validation for project create/update. Returns [$fields, $errors]. */
function sk_project_fields(PDO $pdo, array $v, array $d): array
{
    $errors = [];
    $name = sk_str($d, 'name', 120);
    if ($name === '') {
        $errors['name'] = 'Project name is required.';
    }
    $fields = [
        'project_name' => $name,
        'description' => sk_str($d, 'description', 2000) ?: null,
        'status' => sk_enum($d, 'status', ['active', 'pending', 'on_hold', 'completed', 'cancelled'], 'pending'),
        'priority' => sk_enum($d, 'priority', ['low', 'medium', 'high'], 'medium'),
        'budget' => isset($d['budget']) && $d['budget'] !== '' ? max(0, round((float) $d['budget'], 2)) : null,
        'end_date' => !empty($d['due']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['due']) ? $d['due'] : null,
    ];
    foreach (['client_id' => ['client', 'client_id'], 'freelancer_id' => ['freelancers', 'freelancer_id'], 'manager_id' => ['project_manager', 'manager_id']] as $key => [$table, $col]) {
        if (!array_key_exists($key, $d)) {
            continue;
        }
        if ($d[$key] === '' || $d[$key] === null) {
            $fields[$key] = null;
            continue;
        }
        $stmt = $pdo->prepare("SELECT 1 FROM $table WHERE $col = ?");
        $stmt->execute([(int) $d[$key]]);
        if ($stmt->fetchColumn()) {
            $fields[$key] = (int) $d[$key];
        } else {
            $errors[$key] = 'Unknown selection.';
        }
    }
    // Managers always own what they create/edit; only admins reassign managers.
    if ($v['role'] === 'manager') {
        unset($fields['manager_id']);
    }
    return [$fields, $errors];
}
