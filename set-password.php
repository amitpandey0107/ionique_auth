<?php
/**
 * Optional step: create (or change) a password for faster sign-in next time.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user        = require_login();
$hasPassword = !empty($user['password_hash']);

if (is_post()) {
    csrf_check();

    if (($_POST['action'] ?? '') === 'skip') {
        db()->prepare('UPDATE users SET password_prompted = 1 WHERE id = ?')->execute([$user['id']]);
        redirect('home.php');
    }

    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        flash('error', 'Use at least 8 characters with at least one letter and one number.');
        redirect('set-password.php');
    }
    if (!hash_equals($password, $confirm)) {
        flash('error', 'The two passwords do not match.');
        redirect('set-password.php');
    }

    db()->prepare('UPDATE users SET password_hash = ?, password_prompted = 1 WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);

    flash('success', $hasPassword ? 'Your password has been updated.' : 'Password saved. Next time you can sign in with your email or mobile and this password.');
    redirect('home.php');
}

page_start($hasPassword ? 'Change password' : 'Set a password', 'page-centered');
?>
<main class="center-wrap">
  <?= brand_mark() ?>
  <div class="card card-narrow">
    <div class="icon-badge" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
    </div>
    <div class="card-head center">
      <?php if ($hasPassword): ?>
        <h2>Change your password</h2>
        <p>Choose a new password for signing in.</p>
      <?php else: ?>
        <span class="pill">Optional</span>
        <h2>You’re verified, <?= e(strtok($user['name'], ' ')) ?>!</h2>
        <p>Set a password to skip the email code next time. You can always sign in with a code instead.</p>
      <?php endif; ?>
    </div>

    <?= render_flashes() ?>

    <form method="post" action="set-password.php" class="form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <label class="field">
        <span>New password</span>
        <div class="input-wrap">
          <input type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required minlength="8" data-strength-input>
          <button type="button" class="toggle-pass" aria-label="Show password">Show</button>
        </div>
        <div class="strength" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
      </label>
      <label class="field">
        <span>Confirm password</span>
        <input type="password" name="password_confirm" placeholder="Repeat password" autocomplete="new-password" required minlength="8">
      </label>
      <button type="submit" class="btn btn-primary">Save password</button>
    </form>

    <form method="post" action="set-password.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="skip">
      <button type="submit" class="btn btn-ghost"><?= $hasPassword ? 'Cancel' : 'Skip for now' ?></button>
    </form>
  </div>
</main>
<?php
page_end();
