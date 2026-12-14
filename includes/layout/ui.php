<?php
/**
 * Small view helpers shared by the app shell, auth pages and landing page.
 */

if (!defined('SK_BASE')) {
    // Web path the app is served from (Docker and XAMPP both use /SideKick).
    define('SK_BASE', '/SideKick');
}

if (!function_exists('sk_url')) {
    function sk_url(string $path = ''): string
    {
        return SK_BASE . '/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('sk_initials')) {
    /** Two-letter initials that never index into an empty string. */
    function sk_initials(?string $first, ?string $last, string $fallback = 'SK'): string
    {
        $letters = '';
        foreach ([$first, $last] as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }
        return $letters !== '' ? $letters : $fallback;
    }
}

if (!function_exists('sk_current_user')) {
    /** Display data for the signed-in user (session keys set by api/auth/login.php). */
    function sk_current_user(): array
    {
        $role = $_SESSION['user_role'] ?? '';
        $first = trim((string) ($_SESSION['user_first_name'] ?? ''));
        $last = trim((string) ($_SESSION['user_last_name'] ?? ''));
        $roleLabel = ROLES[$role] ?? ucfirst($role);

        // Admins have no profile table, so login stores the placeholder "User".
        if ($first === '' || ($first === 'User' && $last === '')) {
            $local = strtok((string) ($_SESSION['email'] ?? ''), '@');
            $first = $local ? ucfirst($local) : ($roleLabel ?: 'User');
            $last = '';
        }

        return [
            'first_name' => $first,
            'last_name' => $last,
            'name' => trim("$first $last"),
            'initials' => sk_initials($first, $last),
            'email' => $_SESSION['email'] ?? '',
            'role' => $role,
            'role_label' => $roleLabel,
        ];
    }
}

if (!function_exists('sk_logo')) {
    /**
     * The SideKick mark (inline SVG so it inherits size from classes).
     * $variant 'glass' is for use on top of the brand gradient.
     */
    function sk_logo(string $class = 'h-8 w-8', string $variant = 'solid'): string
    {
        static $n = 0;
        $id = 'skg' . (++$n);
        $bg = $variant === 'glass'
            ? '<rect width="32" height="32" rx="8" fill="#fff" fill-opacity=".15"/><rect x=".5" y=".5" width="31" height="31" rx="7.5" fill="none" stroke="#fff" stroke-opacity=".3"/>'
            : "<defs><linearGradient id=\"$id\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0\" stop-color=\"#2563EB\"/><stop offset=\"1\" stop-color=\"#4F46E5\"/></linearGradient></defs><rect width=\"32\" height=\"32\" rx=\"8\" fill=\"url(#$id)\"/>";
        return '<svg class="' . e($class) . ' shrink-0" viewBox="0 0 32 32" aria-hidden="true" focusable="false">' . $bg
            . '<path d="M21 10.5a5 5 0 0 0-5-2.5h-1.5a4 4 0 0 0 0 8h3a4 4 0 0 1 0 8H16a5 5 0 0 1-5-2.5" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<circle cx="24.5" cy="7.5" r="2" fill="#C7D2FE"/></svg>';
    }
}

if (!function_exists('sk_asset')) {
    /** URL for a local asset with a cache-busting version (file mtime). */
    function sk_asset(string $path): string
    {
        $file = __DIR__ . '/../../' . $path;
        return sk_url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (!function_exists('sk_head_assets')) {
    /** Fonts + icon font + compiled Tailwind, plus the pre-paint theme script. */
    function sk_head_assets(): void
    {
        ?>
<link rel="icon" href="<?= e(sk_asset('assets/img/logo.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.34.0/dist/tabler-icons.min.css" rel="stylesheet">
<link href="<?= e(sk_asset('assets/css/output.css')) ?>" rel="stylesheet">
<script>
  // Apply the saved theme before first paint (prevents a light flash in dark mode).
  (function () {
    try {
      var t = localStorage.getItem('sidekick_theme') || localStorage.getItem('theme');
      var dark = t ? t === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.classList.toggle('dark', dark);
    } catch (e) {}
  })();
</script>
<script src="<?= e(sk_asset('assets/js/app.js')) ?>"></script>
<?php
    }
}
