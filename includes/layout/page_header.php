<?php
/**
 * Standard page header. Set $header_actions (HTML) before including to add buttons.
 * Set $header_badge to show a small pill next to the title (e.g. "Sample data").
 */
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <div class="flex flex-wrap items-center gap-2">
      <h1 class="page-title"><?= e($page_title) ?></h1>
      <?php if (!empty($header_badge)): ?>
        <span class="badge badge-neutral" title="This section shows sample data until its API is built"><?= e($header_badge) ?></span>
      <?php endif; ?>
      <span id="demoBadge" hidden class="badge badge-warning" title="The API for this page is not built yet, so sample data is shown and changes last only until you reload">
        <i class="ti ti-flask" aria-hidden="true"></i> Demo data
      </span>
    </div>
    <?php if (!empty($page_subtitle)): ?>
      <p class="page-subtitle"><?= e($page_subtitle) ?></p>
    <?php endif; ?>
  </div>
  <?php if (!empty($header_actions)): ?>
    <div class="flex shrink-0 flex-wrap items-center gap-2"><?= $header_actions ?></div>
  <?php endif; ?>
</div>
