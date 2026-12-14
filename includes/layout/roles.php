<?php
/**
 * Per-role configuration: URL folder, navigation labels and page copy.
 * URLs stay /public/{folder}/{page}.php so existing links keep working.
 */

const SK_ROLE_FOLDERS = [
    'admin' => 'admin',
    'manager' => 'project_manager',
    'freelancer' => 'freelancer',
    'client' => 'client',
];

/** Navigation groups. Labels can be overridden per role in SK_ROLE_COPY. */
const SK_NAV = [
    'Workspace' => [
        'dashboard' => ['label' => 'Dashboard', 'icon' => 'layout-dashboard'],
        'projects' => ['label' => 'Projects', 'icon' => 'briefcase'],
        'tasks' => ['label' => 'Tasks', 'icon' => 'layout-kanban'],
        'notes' => ['label' => 'Notes', 'icon' => 'notes'],
    ],
    'Insights' => [
        'analytics' => ['label' => 'Analytics', 'icon' => 'chart-bar'],
        'team' => ['label' => 'Team', 'icon' => 'users'],
    ],
    'Account' => [
        'settings' => ['label' => 'Settings', 'icon' => 'settings'],
    ],
];

/** Page titles/subtitles per role (falls back to 'default'). */
const SK_ROLE_COPY = [
    'projects' => [
        'default' => ['Projects', 'Manage and track every project in the workspace.'],
        'freelancer' => ['My Projects', 'Projects you are assigned to.'],
        'client' => ['My Projects', 'Everything you have commissioned, in one place.'],
    ],
    'tasks' => [
        'default' => ['Tasks', 'Drag cards between columns or change their status from the card.'],
        'freelancer' => ['My Tasks', 'Your work queue across all assigned projects.'],
        'client' => ['Tasks', 'Follow the progress of work on your projects.'],
    ],
    'notes' => [
        'default' => ['Notes', 'Meeting notes, specs and decisions.'],
    ],
    'analytics' => [
        'default' => ['Analytics', 'Delivery, workload and trends across the workspace.'],
        'manager' => ['Analytics', 'Budget, delivery and team workload on the projects you manage.'],
        'freelancer' => ['My Analytics', 'Your hours, earnings and delivery.'],
        'client' => ['Project Analytics', 'Spend, billing and progress across your projects.'],
        'freelancer' => ['Analytics', 'Your output and workload over time.'],
        'client' => ['Analytics', 'How your projects are progressing.'],
    ],
    'team' => [
        'default' => ['Team', 'People working across your projects.'],
        'admin' => ['Team Management', 'Everyone with access to the workspace.'],
        'freelancer' => ['My Team', 'The people you collaborate with.'],
        'client' => ['Project Team', 'The people delivering your projects.'],
    ],
    'settings' => [
        'default' => ['Settings', 'Manage your profile, notifications and appearance.'],
    ],
];

/** Roles that may create, edit and delete projects in the UI. */
const SK_PROJECT_EDITORS = ['admin', 'manager'];

function sk_role_folder(string $role): string
{
    return SK_ROLE_FOLDERS[$role] ?? 'freelancer';
}

function sk_page_url(string $role, string $page): string
{
    return sk_url('public/' . sk_role_folder($role) . '/' . $page . '.php');
}

function sk_page_copy(string $page, string $role): array
{
    $copy = SK_ROLE_COPY[$page] ?? [];
    return $copy[$role] ?? $copy['default'] ?? [ucfirst($page), ''];
}
