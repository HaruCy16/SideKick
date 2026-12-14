<?php
/**
 * Public landing page.
 */
require_once __DIR__ . '/includes/layout/bootstrap.php';

$signed_in = is_authenticated();
$dashboard_url = $signed_in ? sk_page_url($_SESSION['user_role'], 'dashboard') : sk_url('public/login.php');

$roles = [
    ['shield-lock', 'Administrators', 'Oversee the whole workspace.', ['Workspace-wide KPIs', 'Every project and task in one view', 'Team overview and access']],
    ['briefcase', 'Project managers', 'Plan, assign and deliver.', ['Create and prioritise projects', 'Run the task board', 'Track team workload']],
    ['code', 'Freelancers', 'Focus on the work in front of you.', ['Personal task queue', 'Deadlines at a glance', 'Hours and earnings summary']],
    ['building-store', 'Clients', 'Know where your project stands.', ['Live project progress', 'Upcoming milestones', 'Shared notes and decisions']],
];

$essentials = [
    ['briefcase', 'Project portfolio', 'Status, priority and progress for every engagement, filterable in one click.'],
    ['notes', 'Notes', 'Specs, meeting notes and decisions kept next to the work.'],
    ['lock-access', 'Role-based access', 'Each role sees only the pages and actions meant for it.'],
    ['moon', 'Light and dark mode', 'Follows your system setting, or pick one in Settings.'],
    ['device-mobile', 'Works on any screen', 'A responsive layout from phone to widescreen.'],
    ['brand-docker', 'Runs anywhere', 'One command brings up the app, database and admin tools in Docker.'],
];

$img = fn(string $name, string $theme) => sk_url("assets/img/landing/{$name}-{$theme}.jpg");
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SideKick · Freelance project management ERP</title>
<meta name="description" content="SideKick brings projects, tasks, notes and reporting together for freelancers, project managers and their clients.">
<?php sk_head_assets(); ?>
</head>
<body class="overflow-x-hidden bg-[#04060f] text-slate-300 antialiased">

<!-- Header -->
<header class="sticky top-0 z-40 border-b border-white/5 bg-[#04060f]/80 backdrop-blur-xl">
  <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
    <a href="<?= e(sk_url('')) ?>" class="flex items-center gap-2.5">
      <span class="flex h-8 w-8 items-center justify-center rounded-md bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white shadow-[0_0_20px_-4px_rgba(79,70,229,0.8)]">SK</span>
      <span class="text-base font-bold tracking-tight text-white">SideKick</span>
    </a>
    <nav class="hidden items-center gap-1 md:flex" aria-label="Sections">
      <?php foreach (['#roles' => 'Roles', '#features' => 'Features', '#how' => 'How it works'] as $href => $label): ?>
        <a href="<?= $href ?>" class="inline-flex h-9 items-center rounded-full px-4 text-sm font-medium text-slate-400 transition-colors hover:bg-white/5 hover:text-white"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="ml-auto flex items-center gap-2">
      <?php if ($signed_in): ?>
        <a href="<?= e($dashboard_url) ?>" class="pill-primary h-10 px-5 text-sm">Open dashboard <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
      <?php else: ?>
        <a href="<?= e(sk_url('public/login.php')) ?>" class="hidden h-10 items-center rounded-full px-4 text-sm font-semibold text-slate-300 transition-colors hover:bg-white/5 hover:text-white sm:inline-flex">Sign in</a>
        <a href="<?= e(sk_url('public/register.php')) ?>" class="pill-primary h-10 px-5 text-sm">Get started</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="main" class="overflow-x-clip">
  <!-- Hero -->
  <section class="relative isolate" aria-labelledby="heroTitle">
    <!-- Atmosphere: soft glows only, bleeding into the next section -->
    <div class="pointer-events-none absolute inset-x-0 -top-16 -z-10 h-[150%]" aria-hidden="true">
      <div class="absolute -left-[20%] -top-[20%] h-[52rem] w-[52rem] bg-[radial-gradient(closest-side,rgba(79,70,229,0.30),transparent)]"></div>
      <div class="absolute right-[-10%] top-[-5%] h-[46rem] w-[46rem] bg-[radial-gradient(closest-side,rgba(59,130,246,0.22),transparent)]"></div>
      <div class="absolute right-[-15%] top-[35%] h-[40rem] w-[56rem] bg-[radial-gradient(closest-side,rgba(245,158,11,0.12),rgba(244,63,94,0.05),transparent)]"></div>
      <div class="absolute inset-0 opacity-[0.05] [background-image:linear-gradient(white_1px,transparent_1px),linear-gradient(90deg,white_1px,transparent_1px)] [background-size:56px_56px] [mask-image:radial-gradient(ellipse_60%_45%_at_50%_25%,black,transparent)]"></div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="grid items-center gap-14 pb-14 pt-14 sm:pt-20 lg:grid-cols-[1.05fr_1fr] lg:gap-10 lg:pb-20 lg:pt-24">
        <!-- Copy -->
        <div class="mx-auto max-w-xl text-center lg:mx-0 lg:text-left">
          <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-indigo-200">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shadow-[0_0_8px_2px_rgba(52,211,153,0.6)]"></span> Freelance management ERP
          </span>
          <h1 id="heroTitle" class="mt-7 text-balance text-[2.75rem] font-extrabold leading-[1.02] tracking-tight text-white sm:text-6xl lg:text-[3.5rem] xl:text-[4rem]">
            Plan clearly.<br>Deliver faster.<br>
            <span class="bg-gradient-to-r from-blue-400 via-indigo-300 to-indigo-200 bg-clip-text text-transparent">Keep clients close.</span>
          </h1>
          <p class="mx-auto mt-6 max-w-md text-lg leading-relaxed text-slate-400 lg:mx-0">
            SideKick brings projects, tasks, notes and reporting together for freelancers, project managers and the clients they work for.
          </p>
          <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
            <a href="<?= e($dashboard_url) ?>" class="pill-primary"><?= $signed_in ? 'Open your dashboard' : 'Try the live demo' ?> <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
            <a href="#features" class="pill-outline">See how it works</a>
          </div>
          <p class="mt-5 flex items-center justify-center gap-2 text-sm text-slate-500 lg:justify-start"><i class="ti ti-circle-check text-emerald-400" aria-hidden="true"></i>Demo accounts for every role. No setup needed.</p>
        </div>

        <!-- Product composition (decorative, mirrors the real app) -->
        <div class="relative mx-auto h-[19rem] w-full sm:mb-8 max-w-xl sm:h-[26rem] lg:max-w-none" aria-hidden="true">
          <!-- Analytics window -->
          <div class="glass-card absolute right-0 top-4 w-full sm:top-6 sm:w-[86%]">
            <div class="flex items-center gap-2 border-b border-white/5 px-4 py-3">
              <span class="h-2.5 w-2.5 rounded-full bg-white/15"></span><span class="h-2.5 w-2.5 rounded-full bg-white/15"></span><span class="h-2.5 w-2.5 rounded-full bg-white/15"></span>
              <span class="ml-3 h-2 w-16 rounded-full bg-white/10"></span><span class="h-2 w-10 rounded-full bg-white/5"></span>
            </div>
            <div class="p-5 sm:p-6">
              <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-white">Delivery analytics</p>
                <span class="rounded-full bg-white/5 px-2.5 py-1 text-[11px] font-medium text-slate-300 ring-1 ring-white/10">This week</span>
              </div>
              <svg viewBox="0 0 400 130" class="mt-4 h-28 w-full sm:h-36" preserveAspectRatio="none">
                <defs>
                  <linearGradient id="heroArea" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#6366f1" stop-opacity=".45"/><stop offset="1" stop-color="#6366f1" stop-opacity="0"/></linearGradient>
                  <linearGradient id="heroLine" x1="0" x2="1"><stop offset="0" stop-color="#60a5fa"/><stop offset="1" stop-color="#a5b4fc"/></linearGradient>
                </defs>
                <g stroke="rgba(255,255,255,.06)"><line x1="0" x2="400" y1="32" y2="32"/><line x1="0" x2="400" y1="72" y2="72"/><line x1="0" x2="400" y1="112" y2="112"/></g>
                <path d="M0,104 C40,98 62,74 100,82 S160,58 200,66 S258,28 300,38 S362,18 400,8 L400,130 L0,130 Z" fill="url(#heroArea)"/>
                <path d="M0,104 C40,98 62,74 100,82 S160,58 200,66 S258,28 300,38 S362,18 400,8" fill="none" stroke="url(#heroLine)" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="300" cy="38" r="4" fill="#a5b4fc"/><circle cx="300" cy="38" r="10" fill="#a5b4fc" fill-opacity=".2"/>
              </svg>
              <div class="mt-4 grid grid-cols-3 gap-3 border-t border-white/5 pt-4">
                <?php foreach ([['284', 'Tasks done'], ['92%', 'On time'], ['3.2d', 'Cycle time']] as [$v, $l]): ?>
                  <div><p class="tabular text-lg font-bold text-white sm:text-xl"><?= $v ?></p><p class="text-[11px] text-slate-400"><?= $l ?></p></div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Tasks card -->
          <div class="glass-card animate-float absolute -left-2 top-[30%] hidden w-60 p-4 sm:block lg:-left-10">
            <div class="mb-3 flex items-center justify-between">
              <p class="text-xs font-semibold text-white">Tasks</p>
              <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-slate-300">3</span>
            </div>
            <?php foreach ([['Homepage wireframes', 'In progress', 'bg-indigo-500/20 text-indigo-200', 'bg-indigo-400'], ['Content migration', 'To do', 'bg-white/10 text-slate-300', 'bg-slate-500'], ['Kickoff call', 'Done', 'bg-emerald-500/20 text-emerald-300', 'bg-emerald-400']] as [$t, $s, $cls, $dot]): ?>
              <div class="flex items-center gap-2.5 border-t border-white/5 py-2">
                <span class="h-1.5 w-1.5 rounded-full <?= $dot ?>"></span>
                <span class="flex-1 truncate text-xs text-slate-200"><?= $t ?></span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold <?= $cls ?>"><?= $s ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Project progress card -->
          <div class="glass-card animate-float-delayed absolute -bottom-8 right-2 hidden w-64 p-4 sm:block sm:-bottom-12 sm:right-[4%]">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-white">Website redesign</p>
              <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-300">+12% this week</span>
            </div>
            <div class="mt-3 flex items-end justify-between">
              <p class="tabular text-2xl font-bold text-white">65%</p>
              <div class="flex -space-x-2">
                <?php foreach ([['MS', 'from-pink-500 to-rose-500'], ['JR', 'from-blue-500 to-indigo-600'], ['AC', 'from-emerald-500 to-teal-500']] as [$i, $g]): ?>
                  <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br <?= $g ?> text-[10px] font-semibold text-white ring-2 ring-slate-900"><?= $i ?></span>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full w-[65%] rounded-full bg-gradient-to-r from-blue-500 to-indigo-400"></div></div>
          </div>
        </div>
      </div>

      <!-- Built with -->
      <div class="border-y border-white/10 py-7">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:gap-12">
          <p class="shrink-0 text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Built with</p>
          <ul class="grid flex-1 grid-cols-2 gap-x-8 gap-y-4 text-slate-400 sm:grid-cols-3 lg:flex lg:justify-between">
            <?php foreach ([['brand-php', 'PHP 8'], ['database', 'MariaDB'], ['brand-tailwind', 'Tailwind CSS'], ['brand-docker', 'Docker'], ['test-pipe', 'Playwright']] as [$icon, $name]): ?>
              <li class="flex items-center gap-2 text-lg font-semibold tracking-tight"><i class="ti ti-<?= $icon ?> text-2xl" aria-hidden="true"></i><?= $name ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- Roles -->
  <section id="roles" class="relative isolate scroll-mt-16 py-24 sm:py-32">
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
      <div class="absolute left-1/2 top-0 h-[36rem] w-[60rem] -translate-x-1/2 -translate-y-1/3 bg-[radial-gradient(closest-side,rgba(79,70,229,0.16),transparent)]"></div>
    </div>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <span class="eyebrow"><i class="ti ti-users" aria-hidden="true"></i> Built for every role</span>
        <h2 class="mt-5 text-3xl font-bold tracking-tight text-balance text-white sm:text-5xl">One system, <span class="text-gradient">four points of view.</span></h2>
        <p class="mt-5 text-lg leading-relaxed text-slate-400">Everyone works from the same data, and each person sees what they need to get their part done.</p>
      </div>
      <div id="roleCarousel" class="-mx-4 mt-14 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:snap-none sm:grid-cols-2 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-4 [&::-webkit-scrollbar]:hidden" aria-label="Roles">
        <?php foreach ($roles as [$icon, $title, $tagline, $points]): ?>
          <article class="glass-panel group flex w-[82%] shrink-0 snap-start flex-col p-6 sm:w-auto transition duration-300 hover:-translate-y-1 hover:border-indigo-400/30 hover:bg-white/[0.05]">
            <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-[0_8px_24px_-6px_rgba(79,70,229,0.8)]"><i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i></span>
            <h3 class="mt-5 text-lg font-semibold text-white"><?= e($title) ?></h3>
            <p class="mt-1 text-sm text-slate-400"><?= e($tagline) ?></p>
            <ul class="mt-5 space-y-2.5 border-t border-white/10 pt-5 text-sm text-slate-300">
              <?php foreach ($points as $point): ?>
                <li class="flex gap-2"><i class="ti ti-check mt-0.5 text-indigo-400" aria-hidden="true"></i><?= e($point) ?></li>
              <?php endforeach; ?>
            </ul>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="mt-6 flex justify-center gap-2 sm:hidden" id="roleDots">
        <?php foreach ($roles as $n => [, $title]): ?>
          <button type="button" class="flex h-6 w-6 items-center justify-center" data-slide="<?= $n ?>" aria-label="Show <?= e($title) ?>"><span class="h-1.5 w-1.5 rounded-full bg-white/25 transition-all duration-300"></span></button>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Feature breakdown -->
  <section id="features" class="relative isolate scroll-mt-16 pb-24 pt-8 sm:pb-32 sm:pt-12">
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
      <div class="absolute -right-48 top-[8%] h-[40rem] w-[40rem] bg-[radial-gradient(closest-side,rgba(59,130,246,0.14),transparent)]"></div>
      <div class="absolute -left-56 top-[42%] h-[40rem] w-[40rem] bg-[radial-gradient(closest-side,rgba(99,102,241,0.14),transparent)]"></div>
      <div class="absolute -right-40 bottom-[10%] h-[34rem] w-[44rem] bg-[radial-gradient(closest-side,rgba(245,158,11,0.10),transparent)]"></div>
    </div>
    <div class="mx-auto max-w-7xl space-y-28 px-4 sm:px-6 lg:px-8">
      <?php foreach ([
          ['dashboard', 'layout-dashboard', 'Role dashboards', 'Start every day knowing what matters.', 'Each role lands on its own dashboard: key figures, active projects with progress, the tasks due next and what the team has been doing.', ['KPIs tailored to each role', 'Upcoming deadlines first', 'Live project progress']],
          ['tasks', 'layout-kanban', 'Task board', 'Move work forward with a drag.', 'A four-column board for to-do, in progress, on hold and done. Drag a card or change its status from the card itself, and the change saves straight to the database.', ['Priority and due-date at a glance', 'Overdue work highlighted', 'Keyboard-friendly status control']],
          ['analytics', 'chart-bar', 'Analytics', 'See delivery before it slips.', 'Track how much work is created and closed each day, how projects are split across statuses, and which teams are carrying the load.', ['Created vs completed trend', 'Project status breakdown', 'Team throughput']],
      ] as $i => [$shot, $icon, $eyebrow, $title, $copy, $points]): ?>
        <div class="grid items-center gap-10 lg:grid-cols-5 lg:gap-16">
          <div class="lg:col-span-2 <?= $i % 2 ? 'lg:order-last' : '' ?>">
            <span class="eyebrow"><i class="ti ti-<?= e($icon) ?>" aria-hidden="true"></i><?= e($eyebrow) ?></span>
            <h3 class="mt-5 text-2xl font-bold tracking-tight text-balance text-white sm:text-4xl"><?= e($title) ?></h3>
            <p class="mt-4 leading-relaxed text-slate-400"><?= e($copy) ?></p>
            <ul class="mt-7 space-y-3">
              <?php foreach ($points as $point): ?>
                <li class="flex items-center gap-3 text-sm font-medium text-slate-300">
                  <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20"><i class="ti ti-check text-sm" aria-hidden="true"></i></span><?= e($point) ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <figure class="relative lg:col-span-3">
            <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-[radial-gradient(closest-side,rgba(79,70,229,0.35),transparent)]" aria-hidden="true"></div>
            <div class="overflow-hidden rounded-xl bg-slate-900/80 shadow-2xl shadow-black/60 ring-1 ring-white/10">
              <div class="flex items-center gap-1.5 border-b border-white/10 px-4 py-2.5" aria-hidden="true">
                <span class="h-2.5 w-2.5 rounded-full bg-white/15"></span><span class="h-2.5 w-2.5 rounded-full bg-white/15"></span><span class="h-2.5 w-2.5 rounded-full bg-white/15"></span>
              </div>
              <img src="<?= e($img($shot, 'dark')) ?>" alt="SideKick <?= e(strtolower($eyebrow)) ?> screen" width="1440" height="900" class="block w-full" loading="lazy">
            </div>
          </figure>
        </div>
      <?php endforeach; ?>

      <div class="glass-panel p-8 sm:p-12">
        <h3 class="text-center text-2xl font-bold tracking-tight text-white sm:text-3xl">And the essentials, <span class="text-gradient">done properly.</span></h3>
        <div class="mt-12 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
          <?php foreach ($essentials as [$icon, $title, $copy]): ?>
            <div class="flex gap-4">
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-300 ring-1 ring-indigo-400/20"><i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i></span>
              <div>
                <p class="font-semibold text-white"><?= e($title) ?></p>
                <p class="mt-1 text-sm leading-relaxed text-slate-400"><?= e($copy) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- How it works -->
  <section id="how" class="relative isolate scroll-mt-16 py-24 sm:py-32">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mx-auto max-w-2xl text-center">
        <span class="eyebrow"><i class="ti ti-route" aria-hidden="true"></i> How it works</span>
        <h2 class="mt-5 text-3xl font-bold tracking-tight text-balance text-white sm:text-5xl">From kickoff to delivery <span class="text-gradient">in three steps.</span></h2>
      </div>
      <div class="relative mt-16">
        <div class="pointer-events-none absolute left-[16%] right-[16%] top-[3.1rem] hidden h-px bg-gradient-to-r from-transparent via-indigo-400/40 to-transparent md:block" aria-hidden="true"></div>
      <ol class="grid gap-6 md:grid-cols-3">
        <?php foreach ([
            ['Set up the project', 'A manager creates the project, sets its priority and brings in the client.'],
            ['Assign the work', 'Break it into tasks, assign freelancers and schedule each one.'],
            ['Track and report', 'Everyone follows progress live; analytics show what is on track and what is not.'],
        ] as $n => [$title, $copy]): ?>
          <li class="glass-panel relative p-7 text-center">
            <span class="tabular mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white shadow-[0_0_0_6px_#04060f,0_8px_24px_-4px_rgba(79,70,229,0.8)]"><?= $n + 1 ?></span>
            <h3 class="mt-5 text-lg font-semibold text-white"><?= e($title) ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-400"><?= e($copy) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
      </div>
    </div>
  </section>

  <!-- Demo CTA -->
  <section class="mx-auto max-w-7xl px-4 pb-24 sm:px-6 sm:pb-32 lg:px-8">
    <div class="relative isolate overflow-hidden rounded-3xl bg-white/[0.02] px-6 py-16 ring-1 ring-white/10 sm:px-12 sm:py-20">
      <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute -right-48 -top-48 h-[36rem] w-[36rem] bg-[radial-gradient(closest-side,rgba(79,70,229,0.4),transparent)]"></div>
        <div class="absolute -bottom-64 -left-40 h-[34rem] w-[48rem] bg-[radial-gradient(closest-side,rgba(245,158,11,0.18),rgba(244,63,94,0.08),transparent)]"></div>
        <div class="absolute inset-0 opacity-[0.07] [background-image:linear-gradient(white_1px,transparent_1px),linear-gradient(90deg,white_1px,transparent_1px)] [background-size:56px_56px] [mask-image:radial-gradient(ellipse_at_right,black,transparent_70%)]"></div>
      </div>
      <div class="relative mx-auto grid max-w-7xl items-center gap-10 lg:grid-cols-2">
        <div>
          <h2 class="text-3xl font-bold tracking-tight text-balance text-white sm:text-5xl">See it from <span class="text-gradient">every side.</span></h2>
          <p class="mt-5 max-w-md text-lg leading-relaxed text-slate-400">Sign in as any role with a ready-made demo account. All of the data is fictional, so click around freely.</p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <?php foreach (['admin' => ['Admin', 'shield-lock'], 'manager' => ['Project manager', 'briefcase'], 'freelancer' => ['Freelancer', 'code'], 'client' => ['Client', 'building-store']] as $key => [$label, $icon]): ?>
            <a href="<?= e(sk_url('public/login.php?demo=' . $key)) ?>" class="glass-card group flex items-center gap-3 p-4 text-white transition duration-200 hover:border-indigo-400/40 hover:bg-slate-800/70">
              <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/20"><i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i></span>
              <span class="flex-1 text-sm font-semibold"><?= e($label) ?></span>
              <i class="ti ti-arrow-right text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-white" aria-hidden="true"></i>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-10 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
    <div class="flex items-center gap-2.5">
      <span class="flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-br from-blue-600 to-indigo-600 text-xs font-bold text-white">SK</span>
      <span>SideKick · an academic portfolio project. All data is fictional.</span>
    </div>
    <nav class="flex gap-6" aria-label="Footer">
      <a href="<?= e(sk_url('public/login.php')) ?>" class="transition-colors hover:text-white">Sign in</a>
      <a href="<?= e(sk_url('public/register.php')) ?>" class="transition-colors hover:text-white">Create account</a>
    </nav>
  </div>
</footer>
<script>
  // Role carousel (phones): sync the dots with the scroll position.
  (function () {
    var track = document.getElementById('roleCarousel');
    var dots = document.querySelectorAll('#roleDots [data-slide]');
    if (!track || !dots.length) return;
    var cards = track.children;
    function update() {
      var i = Math.round(track.scrollLeft / (cards[0].offsetWidth + 16));
      if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 4) i = cards.length - 1;
      dots.forEach(function (d, n) {
        d.setAttribute('aria-current', n === i ? 'true' : 'false');
        d.firstElementChild.className = 'h-1.5 rounded-full transition-all duration-300 ' + (n === i ? 'w-6 bg-indigo-400' : 'w-1.5 bg-white/25');
      });
    }
    dots.forEach(function (d) {
      d.addEventListener('click', function () { track.scrollTo({ left: cards[d.dataset.slide].offsetLeft - track.offsetLeft - 16, behavior: 'smooth' }); });
    });
    track.addEventListener('scroll', function () { requestAnimationFrame(update); }, { passive: true });
    update();
  })();
</script>
</body>
</html>
