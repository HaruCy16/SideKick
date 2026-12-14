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
