<?php
/** Left-hand brand panel for login and register. Set $brand_heading / $brand_copy before including. */
$brand_heading = $brand_heading ?? 'Run every client project from one workspace.';
$brand_copy = $brand_copy ?? 'Projects, tasks, notes and reporting for freelancers, project managers and the clients they work with.';
?>
<aside class="relative hidden overflow-hidden bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 lg:flex lg:w-[46%] lg:flex-col lg:justify-between lg:p-12 xl:p-16">
  <!-- Subtle grid texture -->
  <div class="pointer-events-none absolute inset-0 opacity-[0.12] [background-image:linear-gradient(white_1px,transparent_1px),linear-gradient(90deg,white_1px,transparent_1px)] [background-size:40px_40px] [mask-image:radial-gradient(ellipse_at_top_left,black,transparent_70%)]" aria-hidden="true"></div>

  <a href="<?= e(sk_url('')) ?>" class="relative flex items-center gap-2.5 text-white">
    <span class="flex h-9 w-9 items-center justify-center rounded-md bg-white/15 text-sm font-bold ring-1 ring-white/25">SK</span>
    <span class="text-lg font-bold tracking-tight">SideKick</span>
  </a>

  <div class="relative max-w-md">
    <h2 class="text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl"><?= e($brand_heading) ?></h2>
    <p class="mt-4 text-base leading-relaxed text-indigo-100"><?= e($brand_copy) ?></p>

    <ul class="mt-10 space-y-5">
      <?php foreach ([
          ['layout-kanban', 'Task board', 'Drag work from to-do to done and see it update everywhere.'],
          ['users-group', 'Four roles, one source of truth', 'Admins, managers, freelancers and clients each get the view they need.'],
          ['chart-bar', 'Delivery insights', 'Track progress, workload and deadlines at a glance.'],
      ] as [$icon, $title, $desc]): ?>
        <li class="flex gap-4">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-white/10 text-white ring-1 ring-white/20"><i class="ti ti-<?= e($icon) ?> text-xl" aria-hidden="true"></i></span>
          <div>
            <p class="text-sm font-semibold text-white"><?= e($title) ?></p>
            <p class="mt-0.5 text-sm text-indigo-100"><?= e($desc) ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <p class="relative text-xs text-indigo-200">Academic portfolio project · all data is sample data</p>
</aside>
