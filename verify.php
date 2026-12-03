<?php
/**
 * OTP entry screen.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('home.php');
}

$userId = (int) ($_SESSION['otp_user_id'] ?? 0);
$user   = $userId ? find_user_by_id($userId) : null;
if (!$user) {
    flash('info', 'Please enter your details to receive a code.');
    redirect('index.php');
}

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $err = issue_otp($user, $_SESSION['otp_purpose'] ?? 'login');
        flash($err ? 'error' : 'success', $err ?: 'A new code is on its way to your inbox.');
        redirect('verify.php');
    }

    // Code may arrive as a single field or as separate digit boxes
    $code = $_POST['code'] ?? '';
    if (is_array($code)) {
        $code = implode('', $code);
    }
    $code = preg_replace('/\D+/', '', (string) $code);

    if (strlen($code) !== (int) config('otp.length', 6)) {
        flash('error', 'Please enter the full ' . config('otp.length', 6) . '-digit code.');
        redirect('verify.php');
    }

    $err = verify_otp($userId, $code);
    if ($err) {
        flash('error', $err);
        redirect('verify.php');
    }

    login_user($user, 'otp');

    // First time (or never decided): offer the optional password step
    if (empty($user['password_hash']) && empty($user['password_prompted'])) {
        redirect('set-password.php');
    }
    redirect('home.php');
}

$length   = (int) config('otp.length', 6);
$cooldown = max(0, (int) config('otp.resend_cooldown', 60) - (time() - (int) ($_SESSION['otp_sent_at'] ?? 0)));

page_start('Verify your email', 'page-centered');
?>
<main class="center-wrap">
  <?= brand_mark() ?>
  <div class="card card-narrow">
    <div class="icon-badge" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg>
    </div>
    <div class="card-head center">
      <h2>Check your inbox</h2>
      <p>We sent a <?= $length ?>-digit code to <strong><?= e(mask_email($user['email'])) ?></strong></p>
    </div>

    <?= render_flashes() ?>

    <?php if (config('mail.log_only')): ?>
      <div class="alert alert-info">Local test mode: e-mails are written to <code>storage/mail.log</code> instead of being sent.</div>
    <?php endif; ?>

    <form method="post" action="verify.php" class="form" data-otp-form novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="verify">
      <input type="hidden" name="code" data-otp-value>

      <div class="otp" data-otp>
        <?php for ($i = 0; $i < $length; $i++): ?>
          <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" aria-label="Digit <?= $i + 1 ?>" <?= $i === 0 ? 'autocomplete="one-time-code" autofocus' : 'autocomplete="off"' ?>>
        <?php endfor; ?>
      </div>

      <button type="submit" class="btn btn-primary">Verify &amp; continue</button>
    </form>

    <form method="post" action="verify.php" class="resend">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="resend">
      <span>Didn’t get it?</span>
      <button type="submit" class="link-btn" data-resend data-cooldown="<?= $cooldown ?>">Resend code</button>
    </form>

    <a href="index.php" class="back-link">← Use different details</a>
  </div>
</main>
<?php
page_end();
