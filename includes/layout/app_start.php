<?php
/**
 * Opens the authenticated app shell. Expects (from sk_render_page):
 * $current_role, $current_page, $user, $page_title.
 * Optional: $page_head (extra <head> HTML), $main_class (classes for <main>).
 */
$main_class = $main_class ?? 'px-4 py-6 sm:px-6 lg:px-8 lg:py-8';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?> · SideKick</title>
<?php sk_head_assets(); ?>
<?= $page_head ?? '' ?>
</head>
<body class="min-h-screen">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-primary">Skip to content</a>

<!-- Mobile overlay -->
<div id="sidebarOverlay" class="fixed inset-0 z-30 bg-slate-900/50 hidden lg:hidden" data-sidebar-close></div>

<!-- Sidebar -->
<aside id="sidebar" aria-label="Main navigation"
       class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white
              -translate-x-full transition-transform duration-200 lg:translate-x-0
              dark:border-slate-800 dark:bg-slate-900">
  <div class="flex h-16 shrink-0 items-center justify-between gap-2 px-5 border-b border-slate-200 dark:border-slate-800">
    <a href="<?= e(sk_page_url($current_role, 'dashboard')) ?>" class="flex items-center gap-2.5">
      <span class="flex h-8 w-8 items-center justify-center rounded-md bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white">SK</span>
      <span class="text-base font-bold tracking-tight text-slate-900 dark:text-white">SideKick</span>
    </a>
    <button type="button" class="btn-icon lg:hidden" data-sidebar-close aria-label="Close navigation">
      <i class="ti ti-x text-xl" aria-hidden="true"></i>
    </button>
  </div>

  <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
    <?php foreach (SK_NAV as $group => $items): ?>
      <div>
        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"><?= e($group) ?></p>
        <ul class="space-y-0.5">
          <?php foreach ($items as $key => $item):
              $label = $key === 'dashboard' ? $item['label'] : sk_page_copy($key, $current_role)[0];
              if ($key === 'settings' || $key === 'notes') { $label = $item['label']; }
          ?>
            <li>
              <a href="<?= e(sk_page_url($current_role, $key)) ?>" class="nav-link"
                 <?= $current_page === $key ? 'aria-current="page"' : '' ?>>
                <i class="ti ti-<?= e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($label) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </nav>

  <div class="shrink-0 border-t border-slate-200 p-3 dark:border-slate-800">
    <div class="flex items-center gap-3 rounded-md px-2 py-2">
      <span class="avatar h-9 w-9 text-xs"><?= e($user['initials']) ?></span>
      <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white" data-user-name><?= e($user['name']) ?></p>
        <p class="truncate text-xs text-slate-500 dark:text-slate-400"><?= e($user['role_label']) ?></p>
      </div>
      <a href="<?= e(sk_url('api/auth/logout.php')) ?>" class="btn-icon h-9 w-9" aria-label="Log out" title="Log out">
        <i class="ti ti-logout text-lg" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</aside>

<div class="flex min-h-screen flex-col lg:pl-64">
  <!-- Topbar -->
  <header id="topbar" class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8 dark:border-slate-800 dark:bg-slate-900/90">
    <button type="button" id="sidebarToggle" class="btn-icon -ml-2 lg:hidden" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">
      <i class="ti ti-menu-2 text-xl" aria-hidden="true"></i>
    </button>

    <form action="<?= e(sk_page_url($current_role, 'projects')) ?>" method="get" role="search" class="relative hidden w-full max-w-sm sm:block">
      <label for="globalSearch" class="sr-only">Search projects</label>
      <i class="ti ti-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
      <input id="globalSearch" name="q" type="search" placeholder="Search projects…" autocomplete="off"
             value="<?= e($current_page === 'projects' ? ($_GET['q'] ?? '') : '') ?>"
             class="input h-9 pl-9 bg-slate-50 dark:bg-slate-800/60">
    </form>

    <div class="ml-auto flex items-center gap-1">
      <button type="button" class="btn-icon" data-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode">
        <i class="ti ti-moon text-xl dark:hidden" aria-hidden="true"></i>
        <i class="ti ti-sun text-xl hidden dark:inline" aria-hidden="true"></i>
      </button>

      <?php
        require_once __DIR__ . '/../scope.php';
        try {
            $nst = sk_db()->prepare('SELECT message, is_read, created_at FROM notification WHERE user_id = ? ORDER BY created_at DESC LIMIT 6');
            $nst->execute([$_SESSION['user_id']]);
            $notifications = $nst->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $notifications = []; // table missing on an older database: show the empty state
        }
        $unread = count(array_filter($notifications, fn($n) => !$n['is_read']));
      ?>
      <div class="relative" data-dropdown>
        <button type="button" class="btn-icon relative" data-dropdown-trigger aria-haspopup="true" aria-expanded="false"
                aria-label="Notifications<?= $unread ? " ($unread unread)" : '' ?>">
          <i class="ti ti-bell text-xl" aria-hidden="true"></i>
          <?php if ($unread): ?>
            <span id="notifBadge" class="tabular absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-950" aria-hidden="true"><?= $unread ?></span>
          <?php endif; ?>
        </button>
        <div data-dropdown-menu hidden class="absolute right-0 mt-2 w-[min(20rem,calc(100vw-2rem))] card shadow-lg">
          <div class="card-header">
            <p class="card-title">Notifications</p>
            <?php if ($unread): ?>
              <button type="button" id="markReadBtn" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Mark all read</button>
            <?php endif; ?>
          </div>
          <?php if ($notifications): ?>
            <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
              <?php foreach ($notifications as $n): ?>
                <li class="flex gap-3 px-4 py-3" data-notif>
                  <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full <?= $n['is_read'] ? 'bg-transparent' : 'bg-indigo-500' ?>" aria-hidden="true" data-unread-dot></span>
                  <div class="min-w-0">
                    <p class="text-sm <?= $n['is_read'] ? 'text-slate-500 dark:text-slate-400' : 'font-medium text-slate-900 dark:text-white' ?>"><?= e($n['message']) ?></p>
                    <p class="mt-0.5 text-xs text-slate-400"><?= e(sk_time_ago($n['created_at'])) ?></p>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <div class="empty-state py-10">
              <i class="ti ti-bell-check" aria-hidden="true"></i>
              <p class="text-sm font-medium text-slate-700 dark:text-slate-300">You're all caught up</p>
              <p class="text-xs mt-1">New assignments and updates will appear here.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="relative ml-1" data-dropdown>
        <button type="button" class="flex items-center gap-2.5 rounded-md p-1.5 hover:bg-slate-100 dark:hover:bg-slate-800" data-dropdown-trigger aria-haspopup="true" aria-expanded="false">
          <span class="avatar h-8 w-8 text-xs"><?= e($user['initials']) ?></span>
          <span class="hidden text-left md:block">
            <span class="block text-sm font-semibold leading-tight text-slate-900 dark:text-white"><?= e($user['first_name']) ?></span>
            <span class="block text-xs leading-tight text-slate-500 dark:text-slate-400"><?= e($user['role_label']) ?></span>
          </span>
          <i class="ti ti-chevron-down hidden text-slate-400 md:block" aria-hidden="true"></i>
        </button>
        <div data-dropdown-menu hidden class="absolute right-0 mt-2 w-60 card shadow-lg py-1">
          <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white" data-user-name><?= e($user['name']) ?></p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400"><?= e($user['email']) ?></p>
          </div>
          <a href="<?= e(sk_page_url($current_role, 'settings')) ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800">
            <i class="ti ti-settings text-lg text-slate-400" aria-hidden="true"></i> Settings
          </a>
          <a href="<?= e(sk_url('')) ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800">
            <i class="ti ti-world text-lg text-slate-400" aria-hidden="true"></i> Public site
          </a>
          <a href="<?= e(sk_url('api/auth/logout.php')) ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40">
            <i class="ti ti-logout text-lg" aria-hidden="true"></i> Log out
          </a>
        </div>
      </div>
    </div>
  </header>

  <main id="main" class="flex-1 <?= e($main_class) ?>">
