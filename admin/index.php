<?php
/**
 * Admin dashboard: who is visiting and how often.
 * Login with the credentials in config.php → 'admin'.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

$action = $_GET['action'] ?? '';

/* ---------- Admin login / logout ---------- */
if ($action === 'logout' && is_post()) {
    csrf_check();
    unset($_SESSION['is_admin']);
    redirect('index.php');
}

$loginError = '';
if (empty($_SESSION['is_admin'])) {
    if (is_post()) {
        csrf_check();
        $tries = $_SESSION['admin_tries'] ?? ['n' => 0, 't' => time()];
        if (time() - $tries['t'] > 900) {
            $tries = ['n' => 0, 't' => time()];
        }
        if ($tries['n'] >= 5) {
            $loginError = 'Too many attempts. Try again in 15 minutes.';
        } elseif (
            hash_equals((string) config('admin.username'), (string) ($_POST['username'] ?? ''))
            && hash_equals((string) config('admin.password'), (string) ($_POST['password'] ?? ''))
        ) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            unset($_SESSION['admin_tries']);
            redirect('index.php');
        } else {
            $tries['n']++;
            $loginError = 'Invalid username or password.';
        }
        $_SESSION['admin_tries'] = $tries;
    }
    admin_header('Admin sign in');
    ?>
    <main class="center-wrap">
      <div class="card card-narrow">
        <div class="card-head center"><h2>Admin dashboard</h2><p>Sign in to view visitor data.</p></div>
        <?php if ($loginError): ?><div class="alert alert-error"><?= e($loginError) ?></div><?php endif; ?>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <label class="field"><span>Username</span><input type="text" name="username" autocomplete="username" required></label>
          <label class="field"><span>Password</span><input type="password" name="password" autocomplete="current-password" required></label>
          <button class="btn btn-primary" type="submit">Sign in</button>
        </form>
      </div>
    </main>
    <?php
    admin_footer();
    exit;
}

/* ---------- CSV export ---------- */
if ($action === 'export') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visitors-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($out, ['ID', 'Name', 'Email', 'Mobile', 'Verified', 'Has password', 'Total visits', 'First visit', 'Last visit', 'Last IP', 'Registered']);
    $rows = db()->query('SELECT * FROM users ORDER BY id DESC');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], csv_safe($r['name']), $r['email'], csv_safe($r['mobile']),
            $r['email_verified_at'] ? 'Yes' : 'No',
            $r['password_hash'] ? 'Yes' : 'No',
            $r['visit_count'], $r['first_visit_at'], $r['last_visit_at'], $r['last_ip'], $r['created_at'],
        ]);
    }
    exit;
}

/* ---------- Stats ---------- */
$pdo   = db();
$stats = [
    'users'       => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'verified'    => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email_verified_at IS NOT NULL')->fetchColumn(),
    'visits'      => (int) $pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn(),
    'today'       => (int) $pdo->query('SELECT COUNT(*) FROM visits WHERE visited_at >= CURDATE()')->fetchColumn(),
    'unique_7d'   => (int) $pdo->query('SELECT COUNT(DISTINCT user_id) FROM visits WHERE visited_at >= NOW() - INTERVAL 7 DAY')->fetchColumn(),
    'with_pass'   => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE password_hash IS NOT NULL')->fetchColumn(),
];

// Visits per day, last 14 days
$daily = array_fill_keys(array_map(fn($i) => date('Y-m-d', strtotime("-{$i} days")), range(13, 0)), 0);
$st = $pdo->query("SELECT DATE(visited_at) d, COUNT(*) c FROM visits WHERE visited_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(visited_at)");
foreach ($st as $r) {
    $daily[$r['d']] = (int) $r['c'];
}
$maxDaily = max(1, max($daily));

// Search + pagination
$q       = trim((string) ($_GET['q'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$where   = '';
$params  = [];
if ($q !== '') {
    $where  = 'WHERE name LIKE ? OR email LIKE ? OR mobile LIKE ?';
    $like   = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$st = $pdo->prepare("SELECT COUNT(*) FROM users {$where}");
$st->execute($params);
$totalRows = (int) $st->fetchColumn();
$pages     = max(1, (int) ceil($totalRows / $perPage));
$offset    = ($page - 1) * $perPage;

$st = $pdo->prepare("SELECT * FROM users {$where} ORDER BY COALESCE(last_visit_at, created_at) DESC LIMIT {$perPage} OFFSET {$offset}");
$st->execute($params);
$users = $st->fetchAll();

$recent = $pdo->query(
    'SELECT v.*, u.name, u.email FROM visits v JOIN users u ON u.id = v.user_id ORDER BY v.id DESC LIMIT 15'
)->fetchAll();

admin_header('Dashboard');
?>
<header class="topbar">
  <a class="brand" href="index.php"><span class="brand-name"><?= e(config('app.name')) ?> · Admin</span></a>
  <nav class="topbar-actions">
    <a class="btn btn-small btn-ghost" href="?action=export">Export CSV</a>
    <form method="post" action="?action=logout"><?= csrf_field() ?><button class="btn btn-small btn-outline">Sign out</button></form>
  </nav>
</header>

<main class="app-main">
  <section class="info-grid info-grid-6">
    <article class="tile"><small>Total visitors</small><strong><?= $stats['users'] ?></strong></article>
    <article class="tile"><small>Verified</small><strong><?= $stats['verified'] ?></strong></article>
    <article class="tile"><small>Total visits</small><strong><?= $stats['visits'] ?></strong></article>
    <article class="tile"><small>Visits today</small><strong><?= $stats['today'] ?></strong></article>
    <article class="tile"><small>Active (7 days)</small><strong><?= $stats['unique_7d'] ?></strong></article>
    <article class="tile"><small>Using password</small><strong><?= $stats['with_pass'] ?></strong></article>
  </section>

  <section class="card wide">
    <div class="section-head"><h3>Visits · last 14 days</h3></div>
    <div class="bars" role="img" aria-label="Visits per day for the last 14 days">
      <?php foreach ($daily as $d => $c): ?>
        <div class="bar" title="<?= e(date('d M', strtotime($d))) ?>: <?= $c ?> visit(s)">
          <span class="bar-val"><?= $c ?: '' ?></span>
          <i style="height: <?= round($c / $maxDaily * 100) ?>%"></i>
          <small><?= e(date('d', strtotime($d))) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card wide">
    <div class="section-head">
      <h3>Visitors <span class="muted">(<?= $totalRows ?>)</span></h3>
      <form method="get" class="search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, mobile">
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Visits</th><th>Last visit</th><th>Status</th><th>Registered</th></tr></thead>
        <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="7" class="muted">No visitors yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['mobile']) ?></td>
            <td><strong><?= (int) $u['visit_count'] ?></strong></td>
            <td><?= e(format_dt($u['last_visit_at'])) ?></td>
            <td>
              <?= $u['email_verified_at'] ? '<span class="badge ok">Verified</span>' : '<span class="badge">Pending</span>' ?>
              <?= $u['password_hash'] ? '<span class="badge">Password</span>' : '' ?>
            </td>
            <td><?= e(format_dt($u['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
          <a class="<?= $p === $page ? 'is-active' : '' ?>" href="?page=<?= $p ?>&q=<?= urlencode($q) ?>"><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </section>

  <section class="card wide">
    <div class="section-head"><h3>Recent visits</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>When</th><th>Visitor</th><th>Method</th><th>IP</th><th>Device</th></tr></thead>
        <tbody>
        <?php if (!$recent): ?>
          <tr><td colspan="5" class="muted">No visits yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recent as $v): ?>
          <tr>
            <td><?= e(format_dt($v['visited_at'])) ?></td>
            <td><?= e($v['name']) ?><br><small class="muted"><?= e($v['email']) ?></small></td>
            <td><span class="badge"><?= $v['method'] === 'otp' ? 'Email code' : 'Password' ?></span></td>
            <td><?= e($v['ip']) ?></td>
            <td class="ua"><?= e($v['user_agent']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
<?php
admin_footer();

/* ---------- helpers (admin only) ---------- */

function admin_header(string $title): void
{
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="page-app page-admin">
  <div class="bg" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="grid"></span></div>
<?php
}

function admin_footer(): void
{
    echo "</body></html>";
}

/** Prevent CSV/Excel formula injection */
function csv_safe(string $v): string
{
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}
