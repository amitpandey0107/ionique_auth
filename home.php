<?php
/**
 * Protected website area. Any page you want to protect only needs these 2 lines at the top:
 *
 *   require __DIR__ . '/includes/bootstrap.php';
 *   $user = require_login();
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = require_login();

page_start('Home', 'page-app');
?>
<header class="topbar">
  <?= brand_mark() ?>
  <nav class="topbar-actions">
    <a href="set-password.php" class="btn btn-small btn-ghost"><?= empty($user['password_hash']) ? 'Set password' : 'Change password' ?></a>
    <form method="post" action="logout.php">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-small btn-outline">Sign out</button>
    </form>
  </nav>
</header>

<main class="app-main">
  <?= render_flashes() ?>

  <section class="welcome">
    <span class="eyebrow"><span class="dot"></span> Access granted</span>
    <h1>Welcome, <span class="gradient-text"><?= e(strtok($user['name'], ' ')) ?></span>.</h1>
    <p class="lead">You now have access to the website. Replace this section with your actual site content.</p>
  </section>

  <section class="info-grid">
    <article class="tile">
      <small>Your visits</small>
      <strong><?= (int) $user['visit_count'] ?></strong>
    </article>
    <article class="tile">
      <small>First visit</small>
      <strong class="tile-sm"><?= e(format_dt($user['first_visit_at'])) ?></strong>
    </article>
    <article class="tile">
      <small>Sign-in options</small>
      <strong class="tile-sm"><?= empty($user['password_hash']) ? 'Email code' : 'Email code · Password' ?></strong>
    </article>
  </section>

  <section class="feature-grid">
    <article class="feature"><span>01</span><h3>Research</h3><p>Placeholder for your first content block.</p></article>
    <article class="feature"><span>02</span><h3>Products</h3><p>Placeholder for your second content block.</p></article>
    <article class="feature"><span>03</span><h3>Applications</h3><p>Placeholder for your third content block.</p></article>
    <article class="feature"><span>04</span><h3>Contact</h3><p>Placeholder for your fourth content block.</p></article>
  </section>
</main>
<?php
page_end();
