<?php
/**
 * Landing page: "Get access" (name, email, mobile) and "Sign in" (email/mobile + password or OTP).
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('home.php');
}

$tab = ($_GET['tab'] ?? 'register') === 'login' ? 'login' : 'register';

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    /* ---------- New visitor: name + email + mobile ---------- */
    if ($action === 'register') {
        $name   = clean_text((string) ($_POST['name'] ?? ''));
        $email  = normalize_email((string) ($_POST['email'] ?? ''));
        $mobile = normalize_mobile((string) ($_POST['mobile'] ?? ''));
        set_old(['name' => $name, 'email' => $email, 'mobile' => $_POST['mobile'] ?? '']);

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Please enter your full name.';
        }
        if (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!is_valid_mobile($mobile)) {
            $errors[] = 'Please enter a valid mobile number (8–15 digits, country code optional).';
        }

        if (!$errors) {
            $user       = find_user_by_email($email);
            $mobileUser = find_user_by_mobile($mobile);

            if ($mobileUser && (!$user || (int) $mobileUser['id'] !== (int) $user['id'])) {
                $errors[] = 'This mobile number is already registered with a different email.';
            } elseif ($user) {
                // Returning visitor who used the first form again: just send a login code.
                $err = issue_otp($user, 'login');
                if ($err) {
                    $errors[] = $err;
                } else {
                    clear_old();
                    flash('info', 'Welcome back! We sent a fresh code to your email.');
                    redirect('verify.php');
                }
            } else {
                $user = create_user($name, $email, $mobile);
                $err  = issue_otp($user, 'register');
                if ($err) {
                    $errors[] = $err;
                } else {
                    clear_old();
                    redirect('verify.php');
                }
            }
        }

        foreach ($errors as $msg) {
            flash('error', $msg);
        }
        redirect('index.php?tab=register');
    }

    /* ---------- Returning visitor: email/mobile + password or OTP ---------- */
    if ($action === 'login') {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $method     = ($_POST['method'] ?? 'otp') === 'password' ? 'password' : 'otp';
        set_old(['identifier' => $identifier, 'method' => $method]);

        $user = $identifier !== '' ? find_user_by_identifier($identifier) : null;

        if (!$user) {
            flash('error', 'We could not find an account with those details. Please use "Get access" first.');
            redirect('index.php?tab=login');
        }

        if ($method === 'password') {
            [$ok, $err] = attempt_password_login($user, (string) ($_POST['password'] ?? ''));
            if ($ok) {
                clear_old();
                login_user($ok, 'password');
                redirect('home.php');
            }
            flash('error', $err);
            redirect('index.php?tab=login');
        }

        $err = issue_otp($user, 'login');
        if ($err) {
            flash('error', $err);
            redirect('index.php?tab=login');
        }
        clear_old();
        redirect('verify.php');
    }
}

$loginMethod = old('method', 'otp');
page_start('Welcome', 'page-landing');
?>
<main class="shell">
  <section class="hero">
    <?= brand_mark() ?>

    <div class="hero-copy">
      <span class="eyebrow"><span class="dot"></span> Private access</span>
      <h1>Engineering the <span class="gradient-text">next frontier</span> of intelligent systems.</h1>
      <p class="lead">Verify your details once to explore our research, products and reference designs. It takes less than a minute.</p>

      <ul class="steps" aria-label="How it works">
        <li><span>01</span> Share your name, email &amp; mobile</li>
        <li><span>02</span> Enter the code sent to your inbox</li>
        <li><span>03</span> Optionally set a password for faster sign-in</li>
      </ul>
    </div>

    <div class="stats">
      <div><strong>20<sup>+</sup></strong><small>Years of R&amp;D</small></div>
      <div><strong>05</strong><small>Core products</small></div>
      <div><strong>1K</strong><small>GPU scale designs</small></div>
    </div>
  </section>

  <section class="panel">
    <div class="card" data-tabs>
      <div class="tabs" role="tablist">
        <button type="button" role="tab" class="tab <?= $tab === 'register' ? 'is-active' : '' ?>" data-tab="register" aria-selected="<?= $tab === 'register' ? 'true' : 'false' ?>">Get access</button>
        <button type="button" role="tab" class="tab <?= $tab === 'login' ? 'is-active' : '' ?>" data-tab="login" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>">Sign in</button>
        <span class="tab-indicator" aria-hidden="true"></span>
      </div>

      <?= render_flashes() ?>

      <!-- Get access -->
      <form method="post" action="index.php" class="form tab-pane <?= $tab === 'register' ? 'is-active' : '' ?>" data-pane="register" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="register">
        <div class="card-head">
          <h2>Request access</h2>
          <p>We’ll email you a one-time code to confirm it’s you.</p>
        </div>

        <label class="field">
          <span>Full name</span>
          <input type="text" name="name" value="<?= e(old('name')) ?>" placeholder="Jane Doe" autocomplete="name" required minlength="2" maxlength="100">
        </label>
        <label class="field">
          <span>Email address</span>
          <input type="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@company.com" autocomplete="email" required maxlength="190">
        </label>
        <label class="field">
          <span>Mobile number</span>
          <input type="tel" name="mobile" value="<?= e(old('mobile')) ?>" placeholder="+91 98765 43210" autocomplete="tel" required pattern="[+0-9\s\-()]{8,20}">
        </label>

        <button type="submit" class="btn btn-primary">Send verification code <span aria-hidden="true">→</span></button>
        <p class="fine">By continuing you agree to us storing these details to manage your access.</p>
      </form>

      <!-- Sign in -->
      <form method="post" action="index.php?tab=login" class="form tab-pane <?= $tab === 'login' ? 'is-active' : '' ?>" data-pane="login" data-login-form novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">
        <div class="card-head">
          <h2>Welcome back</h2>
          <p>Use your email or mobile number.</p>
        </div>

        <label class="field">
          <span>Email or mobile</span>
          <input type="text" name="identifier" value="<?= e(old('identifier')) ?>" placeholder="you@company.com or +91…" autocomplete="username" required>
        </label>

        <div class="segmented" role="radiogroup" aria-label="Sign-in method">
          <label><input type="radio" name="method" value="otp" <?= $loginMethod !== 'password' ? 'checked' : '' ?>><span>Email code</span></label>
          <label><input type="radio" name="method" value="password" <?= $loginMethod === 'password' ? 'checked' : '' ?>><span>Password</span></label>
        </div>

        <label class="field" data-password-field <?= $loginMethod === 'password' ? '' : 'hidden' ?>>
          <span>Password</span>
          <div class="input-wrap">
            <input type="password" name="password" placeholder="Your password" autocomplete="current-password">
            <button type="button" class="toggle-pass" aria-label="Show password">Show</button>
          </div>
        </label>

        <button type="submit" class="btn btn-primary" data-login-submit>
          <span data-label-otp <?= $loginMethod === 'password' ? 'hidden' : '' ?>>Email me a code →</span>
          <span data-label-password <?= $loginMethod === 'password' ? '' : 'hidden' ?>>Sign in →</span>
        </button>
        <p class="fine">No password yet? Choose “Email code”. You can set one after signing in.</p>
      </form>
    </div>
  </section>
</main>
<?php
clear_old();
page_end();
