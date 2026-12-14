<?php
/** Centered single-card layout for small auth flows. Expects $card_title, $card_icon, $card_copy. */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($card_title) ?> · SideKick</title>
<?php sk_head_assets(); ?>
</head>
<body class="min-h-screen">
<header class="flex h-16 items-center justify-between px-6 sm:px-10">
  <a href="<?= e(sk_url('')) ?>" class="flex items-center gap-2.5">
    <span class="flex h-8 w-8 items-center justify-center rounded-md bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white">SK</span>
    <span class="text-base font-bold tracking-tight text-slate-900 dark:text-white">SideKick</span>
  </a>
  <button type="button" class="btn-icon" data-theme-toggle aria-label="Toggle dark mode">
    <i class="ti ti-moon text-xl dark:hidden" aria-hidden="true"></i><i class="ti ti-sun text-xl hidden dark:inline" aria-hidden="true"></i>
  </button>
</header>
<main class="flex justify-center px-6 pb-16 pt-8 sm:pt-16">
  <div class="w-full max-w-md">
    <div class="card p-8 shadow-sm">
      <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i class="ti ti-<?= e($card_icon) ?> text-2xl" aria-hidden="true"></i></span>
      <h1 class="mt-5 text-xl font-bold tracking-tight text-slate-900 dark:text-white"><?= e($card_title) ?></h1>
      <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400"><?= e($card_copy) ?></p>
      <div class="mt-5 flex gap-2.5 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-300">
        <i class="ti ti-tools mt-px text-base" aria-hidden="true"></i>
        <span>Password reset isn't available yet. In the demo, use one of the demo accounts on the sign-in page.</span>
      </div>
