<?php
// TODO: validate the reset token and update the password (not implemented yet).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/layout/ui.php';
$card_title = 'Choose a new password';
$card_icon = 'lock';
$card_copy = 'Pick a strong password you have not used here before.';
require __DIR__ . '/../includes/layout/auth_card_start.php';
?>
      <form id="resetForm" class="mt-6 space-y-5">
        <div>
          <label for="newPassword" class="label">New password</label>
          <input type="password" id="newPassword" class="input input-lg" autocomplete="new-password" required minlength="8">
          <p class="help">At least 8 characters, with upper- and lowercase letters and a number.</p>
        </div>
        <div>
          <label for="confirmPassword" class="label">Confirm new password</label>
          <input type="password" id="confirmPassword" class="input input-lg" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" disabled aria-describedby="unavailable">Update password</button>
        <p id="unavailable" class="sr-only">Unavailable until password reset is implemented.</p>
      </form>
    </div>
    <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
      <a href="<?= e(sk_url('public/login.php')) ?>" class="font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Back to sign in</a>
    </p>
  </div>
</main>
</body>
</html>
