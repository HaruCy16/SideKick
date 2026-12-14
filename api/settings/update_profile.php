<?php
/**
 * Update the signed-in user's profile. POST /api/settings/update_profile.php
 * Fields depend on the role: freelancers also set skills and rate, clients their company.
 */
require_once __DIR__ . '/../../includes/scope.php';

[$pdo, $v] = sk_api(['POST']);
if (!isset(SK_PROFILE_TABLES[$v['role']])) {
    respond_json('error', 'Administrator accounts have no editable profile.', null, 403);
}

sk_guard(function () use ($pdo, $v) {
    $d = sk_input();
    $first = sk_str($d, 'first_name', 100);
    $last = sk_str($d, 'last_name', 100);
    if ($first === '') {
        respond_json('error', 'First name is required.', ['errors' => ['first_name' => 'Required']], 422);
    }
    $fields = ['first_name' => $first, 'last_name' => $last];
    if ($v['role'] === 'freelancer') {
        $fields['skills'] = sk_str($d, 'skills', 500) ?: null;
        $rate = $d['hourly_rate'] ?? '';
        if ($rate !== '' && (!is_numeric($rate) || $rate < 0 || $rate > 1000)) {
            respond_json('error', 'Hourly rate must be between 0 and 1000.', ['errors' => ['hourly_rate' => 'Invalid']], 422);
        }
        $fields['hourly_rate'] = $rate === '' ? null : round((float) $rate, 2);
    }
    if ($v['role'] === 'client') {
        $fields['company_name'] = sk_str($d, 'company_name', 255) ?: null;
    }
    [$table] = SK_PROFILE_TABLES[$v['role']];
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($fields)));
    $pdo->prepare("UPDATE $table SET $set WHERE user_id = ?")->execute([...array_values($fields), $v['user_id']]);

    $_SESSION['user_first_name'] = $first;
    $_SESSION['user_last_name'] = $last;
    respond_json('success', 'Profile updated', $fields);
});
