<?php
/**
 * Entry point for every role page.
 *
 *   // public/client/projects.php
 *   require_once __DIR__ . '/../../includes/layout/bootstrap.php';
 *   sk_render_page('client', 'projects');
 *
 * Auth runs before any output, then the shared template in includes/pages/ renders.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../auth_guard.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/roles.php';

function sk_render_page(string $role, string $page): void
{
    require_auth_page($role);

    $template = __DIR__ . '/../pages/' . basename($page) . '.php';
    if (!is_file($template)) {
        http_response_code(404);
        exit('Page not found');
    }

    $current_role = $role;
    $current_page = $page;
    $user = sk_current_user();
    [$page_title, $page_subtitle] = sk_page_copy($page, $role);

    require $template;
}
