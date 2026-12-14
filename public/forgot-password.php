<?php
// TODO: email a time-limited reset token (password reset is not implemented yet).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/layout/ui.php';
$card_title = 'Forgot your password?';
$card_icon = 'key';
$card_copy = "Enter the email you signed up with and we'll send you a reset link.";
require __DIR__ . '/../includes/layout/auth_card_start.php';
?>
      <form id="forgotForm" class="mt-6 space-y-5">
        <div>
          <label for="email" class="label">Email</label>
          <input type="email" id="email" class="input input-lg" autocomplete="email" required placeholder="you@company.com">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" disabled aria-describedby="unavailable">Send reset link</button>
        <p id="unavailable" class="sr-only">Unavailable until password reset is implemented.</p>
      </form>
    </div>
    <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
      Remembered it? <a href="<?= e(sk_url('public/login.php')) ?>" class="font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Back to sign in</a>
    </p>
  </div>
</main>
</body>
</html>
