<?php
require_once __DIR__ . '/includes/site-data.php';

mocasaSessionStart();
mocasaSendSecurityHeaders();
header('X-Robots-Tag: noindex, nofollow', true);

$requestMethod = mocasaRequestMethod();
$content = mocasaLoadSiteContent();
$message = '';
$error = '';
$dataDir = mocasaDataDir();
$usingLegacyDataDir = $dataDir === mocasaLegacyDataDir();
$adminLoginBucket = 'mocasa-admin-login-' . sha1(mocasaClientIp());
$adminLoginWindow = 15 * 60;
$adminLoginMax = 8;
$adminLoginStatus = mocasaRateLimitStatus($adminLoginBucket, $adminLoginWindow, $adminLoginMax);

if (isset($_GET['logout'])) {
  unset($_SESSION['mocasa_admin_authenticated']);
  header('Location: /admin.php');
  exit;
}

if (!mocasaAdminExists()) {
  if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'setup_admin') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (!mocasaSameOriginRequest() || !hash_equals(mocasaAdminCsrfToken(), $csrf)) {
      $error = 'Session expired. Refresh and try again.';
    } elseif ($password !== $confirm) {
      $error = 'Passwords do not match.';
    } elseif (!mocasaCreateAdmin($password)) {
      $error = 'Password must be at least 12 characters.';
    } else {
      $_SESSION['mocasa_admin_authenticated'] = true;
      header('Location: /admin.php');
      exit;
    }
  }
} elseif (!mocasaAdminAuthenticated()) {
  if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!mocasaSameOriginRequest() || !hash_equals(mocasaAdminCsrfToken(), $csrf)) {
      $error = 'Session expired. Refresh and try again.';
    } elseif (!$adminLoginStatus['allowed']) {
      $error = 'Too many login attempts. Please wait a few minutes and try again.';
    } elseif (mocasaVerifyAdminPassword((string) ($_POST['password'] ?? ''))) {
      mocasaRateLimitReset($adminLoginBucket);
      $_SESSION['mocasa_admin_authenticated'] = true;
      header('Location: /admin.php');
      exit;
    } else {
      mocasaRateLimitHit($adminLoginBucket, $adminLoginWindow, $adminLoginMax);
      $error = 'Invalid password.';
    }
  }
}

if (mocasaAdminAuthenticated() && $requestMethod === 'POST') {
  $action = (string) ($_POST['action'] ?? '');
  $csrf = (string) ($_POST['csrf_token'] ?? '');
  if ($action !== '' && (!mocasaSameOriginRequest() || !hash_equals(mocasaAdminCsrfToken(), $csrf))) {
    $error = 'Session expired. Refresh and try again.';
  } elseif ($action === 'save_settings') {
    $content = mocasaSanitizeSiteContent($_POST, $content);
    if (mocasaSaveSiteContent($content)) {
      $message = 'Settings saved.';
    } else {
      $error = 'Could not save settings.';
    }
  } elseif ($action === 'upload_hero') {
    $upload = mocasaUploadImage($_FILES['hero_image'] ?? [], 'assets/img');
    if ($upload['ok']) {
      $content['hero']['image'] = $upload['path'];
      mocasaSaveSiteContent($content);
      mocasaBuildHeroVariants($upload['path']);
      $message = 'Hero image updated and optimized.';
    } else {
      $error = $upload['error'];
    }
  } elseif ($action === 'upload_before_after') {
    $upload = mocasaUploadImage($_FILES['before_after_image'] ?? [], 'assets/img/before-after');
    if ($upload['ok']) {
      mocasaBuildGalleryVariants($upload['path']);
      $message = 'Gallery image uploaded and optimized.';
    } else {
      $error = $upload['error'];
    }
  } elseif ($action === 'delete_before_after') {
    $basename = basename((string) ($_POST['basename'] ?? ''));
    if (in_array($basename, mocasaFeaturedBasenames($content), true)) {
      $error = 'That image is currently used in a featured shot. Change the featured slot first.';
    } elseif (mocasaDeleteBeforeAfterImage($basename)) {
      $message = 'Gallery image deleted.';
    } else {
      $error = 'Could not delete image.';
    }
  } elseif ($action === 'reorder_gallery') {
    $raw = (string) ($_POST['gallery_order'] ?? '');
    $order = array_filter(array_map('trim', explode(',', $raw)));
    if (mocasaSaveGalleryOrder(array_values($order))) {
      $message = 'Gallery order saved.';
      $content = mocasaLoadSiteContent();
    } else {
      $error = 'Could not save gallery order.';
    }
  }
}

$beforeAfterImages = mocasaListBeforeAfterImages(mocasaGalleryOrder($content));
$adminReady = mocasaAdminExists();
$adminAuthed = mocasaAdminAuthenticated();
$heroBulletsText = implode("\n", $content['hero']['bullets'] ?? []);
$featuredCount = count(array_filter($content['featured_shots'] ?? [], fn($shot) => !empty($shot['file'])));
$videosConfigured = count(array_filter($content['videos']['items'] ?? [], fn($v) => !empty($v['youtube_id'])));
$trackingReady = (int) (!empty($content['meta']['google_analytics_id'])) + (int) (!empty($content['meta']['facebook_pixel_id']));
$publicContactEmail = $content['contact_email'] ?? mocasaPrimaryEmail((string) ($content['email_to'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mocasa Admin</title>
  <meta name="robots" content="noindex,nofollow" />
  <style>
    :root {
      --bg: #0f0f10;
      --bg-strong: #18181a;
      --text: #e8e8e8;
      --muted: #8a8a8a;
      --panel: #1a1a1c;
      --panel-soft: #222224;
      --line: #2a2a2d;
      --brand: #c0c0c0;
      --brand-strong: #e8e8e8;
      --brand-deep: #8a8a8a;
      --accent: #3a3a3d;
      --success: #86efac;
      --success-bg: rgba(34, 197, 94, 0.12);
      --danger: #fca5a5;
      --danger-bg: rgba(239, 68, 68, 0.12);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background:
        radial-gradient(circle at top left, rgba(192, 192, 192, 0.08), transparent 28%),
        linear-gradient(180deg, #0a0a0b 0%, var(--bg) 100%);
      color: var(--text);
      min-height: 100vh;
    }
    .wrap {
      max-width: 1220px;
      margin: 0 auto;
      padding: 28px 20px 70px;
    }
    .shell {
      display: grid;
      grid-template-columns: 280px minmax(0, 1fr);
      gap: 24px;
      align-items: start;
    }
    .sidebar {
      position: sticky;
      top: 24px;
      border-radius: 24px;
      padding: 24px;
      background: linear-gradient(180deg, #151517, #1d1d1f);
      border: 1px solid var(--line);
      color: var(--text);
      box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
    }
    .brand-mark {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: rgba(192, 192, 192, 0.1);
      border: 1px solid rgba(192, 192, 192, 0.2);
      margin-bottom: 16px;
      font: 800 18px/1 system-ui, sans-serif;
      letter-spacing: 0.08em;
      color: var(--brand-strong);
    }
    .sidebar p,
    .sidebar .small {
      color: var(--muted);
    }
    .sidebar h1 {
      font-size: 24px;
      margin-bottom: 8px;
      color: var(--brand-strong);
    }
    .sidebar-nav {
      display: grid;
      gap: 8px;
      margin: 22px 0 0;
    }
    .sidebar-nav a {
      display: block;
      padding: 11px 14px;
      border-radius: 10px;
      color: var(--text);
      text-decoration: none;
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid transparent;
      font: 500 13px/1.4 system-ui, sans-serif;
      transition: all 0.2s ease;
    }
    .sidebar-nav a:hover {
      background: rgba(192, 192, 192, 0.08);
      border-color: rgba(192, 192, 192, 0.15);
      color: var(--brand-strong);
    }
    .main {
      min-width: 0;
    }
    .hero-panel,
    .panel {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: 22px;
      padding: 24px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
      margin-bottom: 20px;
    }
    .hero-panel {
      background:
        linear-gradient(135deg, rgba(192, 192, 192, 0.03), rgba(192, 192, 192, 0.08)),
        var(--panel);
    }
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 18px;
    }
    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 7px 11px;
      border-radius: 999px;
      background: rgba(192, 192, 192, 0.08);
      border: 1px solid rgba(192, 192, 192, 0.15);
      color: var(--brand-strong);
      font: 600 11px/1 system-ui, sans-serif;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      margin-bottom: 12px;
    }
    h1, h2, h3 { margin: 0 0 14px; color: var(--brand-strong); }
    p { color: var(--muted); }
    .metrics {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 14px;
      margin-top: 18px;
    }
    .metric {
      padding: 18px;
      border-radius: 16px;
      border: 1px solid var(--line);
      background: rgba(255, 255, 255, 0.02);
    }
    .metric .value {
      font: 800 24px/1 system-ui, sans-serif;
      color: var(--brand-strong);
      margin-bottom: 6px;
    }
    .metric .label {
      font: 500 12px/1.4 system-ui, sans-serif;
      color: var(--muted);
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 16px;
    }
    .grid-tight {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
    }
    label {
      display: block;
      font-weight: 600;
      margin-bottom: 6px;
      font-size: 13px;
      color: var(--text);
    }
    input, textarea, select, button {
      width: 100%;
      font: inherit;
    }
    input, textarea, select {
      padding: 11px 14px;
      border: 1px solid var(--line);
      border-radius: 10px;
      background: #0f0f10;
      color: var(--text);
      transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    input:focus, textarea:focus, select:focus {
      outline: none;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(192, 192, 192, 0.12);
    }
    textarea {
      min-height: 90px;
      resize: vertical;
      font-family: inherit;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: auto;
      padding: 11px 20px;
      border-radius: 999px;
      border: 0;
      cursor: pointer;
      text-decoration: none;
      font-weight: 600;
      font-size: 13px;
      letter-spacing: 0.04em;
      transition: all 0.2s ease;
    }
    .btn-primary {
      background: linear-gradient(135deg, #e0e0e0, #b8b8b8);
      color: #000;
    }
    .btn-primary:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(192, 192, 192, 0.25);
    }
    .btn-secondary {
      background: rgba(255, 255, 255, 0.06);
      color: var(--text);
      border: 1px solid var(--line);
    }
    .btn-secondary:hover {
      background: rgba(255, 255, 255, 0.1);
      border-color: rgba(192, 192, 192, 0.3);
    }
    .btn-danger {
      background: rgba(239, 68, 68, 0.15);
      color: var(--danger);
      border: 1px solid rgba(239, 68, 68, 0.3);
    }
    .btn-danger:hover {
      background: rgba(239, 68, 68, 0.25);
    }
    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 16px;
    }
    .notice {
      padding: 14px 16px;
      border-radius: 12px;
      margin-bottom: 18px;
      border: 1px solid transparent;
      font-size: 14px;
    }
    .notice-success {
      color: var(--success);
      background: var(--success-bg);
      border-color: rgba(34, 197, 94, 0.3);
    }
    .notice-error {
      color: var(--danger);
      background: var(--danger-bg);
      border-color: rgba(239, 68, 68, 0.3);
    }
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
      gap: 14px;
    }
    .card {
      border: 1px solid var(--line);
      border-radius: 14px;
      overflow: hidden;
      background: var(--panel-soft);
    }
    .card img {
      width: 100%;
      height: 150px;
      object-fit: cover;
      display: block;
    }
    .card-body {
      padding: 12px;
    }
    .small {
      font-size: 12px;
      color: var(--muted);
    }
    .stack {
      display: grid;
      gap: 10px;
    }
    .login {
      max-width: 460px;
      margin: 60px auto 0;
    }
    .section-title {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }
    .section-kicker {
      color: var(--muted);
      font: 600 12px/1.4 system-ui, sans-serif;
      text-transform: uppercase;
      letter-spacing: 0.1em;
    }
    .soft-card {
      padding: 18px;
      border-radius: 16px;
      border: 1px solid var(--line);
      background: var(--panel-soft);
    }
    .soft-card img {
      border-radius: 12px;
    }
    .editor-card {
      padding: 18px;
      border-radius: 16px;
      background: var(--panel-soft);
      border: 1px solid var(--line);
      margin-bottom: 14px;
    }
    .editor-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--line);
    }
    .editor-card-number {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 28px;
      border-radius: 8px;
      background: rgba(192, 192, 192, 0.1);
      border: 1px solid rgba(192, 192, 192, 0.2);
      color: var(--brand-strong);
      font: 700 12px/1 system-ui, sans-serif;
    }
    .editor-card-title {
      font-weight: 600;
      font-size: 14px;
      color: var(--brand-strong);
    }
    .split {
      display: grid;
      grid-template-columns: 1.15fr 0.85fr;
      gap: 18px;
      align-items: start;
    }
    .muted-box {
      padding: 14px 16px;
      border-radius: 14px;
      background: rgba(192, 192, 192, 0.04);
      border: 1px solid var(--line);
      color: var(--muted);
      font: 500 13px/1.5 system-ui, sans-serif;
    }
    .hint {
      font-size: 12px;
      color: var(--muted);
      margin-top: 4px;
    }
    .video-preview {
      margin-top: 10px;
      aspect-ratio: 16/9;
      border-radius: 10px;
      overflow: hidden;
      background: #000;
      border: 1px solid var(--line);
    }
    .video-preview iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
    .video-placeholder-admin {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--muted);
      font-size: 12px;
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }
    @media (max-width: 980px) {
      .shell {
        grid-template-columns: 1fr;
      }
      .sidebar {
        position: static;
      }
      .metrics,
      .split {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <?php if ($adminReady && $adminAuthed): ?>
      <div class="shell">
        <aside class="sidebar">
          <div class="brand-mark">M</div>
          <h1>Mocasa Admin</h1>
          <p>Content control for the landing page. No CMS overhead.</p>
          <div class="sidebar-nav">
            <a href="#site-settings">Site Settings</a>
            <a href="#hero-content">Hero</a>
            <a href="#stats-section">Stats Bar</a>
            <a href="#process-section">Process Steps</a>
            <a href="#why-choose">Why Choose Us</a>
            <a href="#non-surgical">Non-Surgical</a>
            <a href="#videos-section">Videos</a>
            <a href="#featured-section">Featured Shots</a>
            <a href="#hero-media">Hero &amp; Media</a>
            <a href="#gallery-library">Gallery Library</a>
          </div>
          <div class="actions" style="margin-top:24px;">
            <a class="btn btn-secondary" href="/" target="_blank" rel="noopener">Open Site</a>
            <a class="btn btn-secondary" href="/admin.php?logout=1">Logout</a>
          </div>
        </aside>
        <main class="main">
          <section class="hero-panel">
            <div class="topbar">
              <div>
                <div class="eyebrow">Control Room</div>
                <h1 style="font-size:28px;">Landing Page Content Manager</h1>
                <p>Update hero copy, stats, process steps, videos, why-choose cards, featured images, tracking IDs, and contact details from one place.</p>
              </div>
            </div>
            <div class="metrics">
              <div class="metric">
                <div class="value"><?= count($beforeAfterImages) ?></div>
                <div class="label">Gallery Images</div>
              </div>
              <div class="metric">
                <div class="value"><?= $featuredCount ?>/3</div>
                <div class="label">Featured Slots</div>
              </div>
              <div class="metric">
                <div class="value"><?= $videosConfigured ?>/4</div>
                <div class="label">Videos Configured</div>
              </div>
              <div class="metric">
                <div class="value"><?= $trackingReady ?>/2</div>
                <div class="label">Tracking IDs</div>
              </div>
              <div class="metric">
                <div class="value"><?= $usingLegacyDataDir ? 'Fallback' : 'Private' ?></div>
                <div class="label">Data Path</div>
              </div>
            </div>
          </section>
    <?php endif; ?>

    <?php if ($message !== ''): ?>
      <div class="notice notice-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="notice notice-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$adminReady): ?>
      <div class="panel login">
        <div class="eyebrow">Setup</div>
        <h1>Set Admin Password</h1>
        <p>Create the first admin password. Use at least 12 characters.</p>
        <form method="post" class="stack">
          <input type="hidden" name="action" value="setup_admin" />
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
          <div>
            <label>Password</label>
            <input type="password" name="password" required minlength="12" />
          </div>
          <div>
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required minlength="12" />
          </div>
          <button class="btn btn-primary" type="submit">Create Admin</button>
        </form>
      </div>
    <?php elseif (!$adminAuthed): ?>
      <div class="panel login">
        <div class="eyebrow">Secure Access</div>
        <h1>Admin Login</h1>
        <p>Enter the admin password to manage the site content.</p>
        <?php if (!$adminLoginStatus['allowed']): ?>
          <div class="notice notice-error">Too many login attempts. Try again in about <?= max(1, (int) ceil($adminLoginStatus['retry_after'] / 60)) ?> minute(s).</div>
        <?php endif; ?>
        <form method="post" class="stack">
          <input type="hidden" name="action" value="login" />
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
          <div>
            <label>Password</label>
            <input type="password" name="password" required />
          </div>
          <button class="btn btn-primary" type="submit">Login</button>
        </form>
      </div>
    <?php else: ?>
      <form method="post" class="stack">
        <input type="hidden" name="action" value="save_settings" />
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />

        <!-- SITE SETTINGS -->
        <section class="panel" id="site-settings">
          <div class="section-title">
            <div>
              <div class="section-kicker">Primary Content</div>
              <h2>Site Settings</h2>
            </div>
            <div class="muted-box">These fields control the public home page, metadata, analytics tags, and contact details.</div>
          </div>
          <?php if ($usingLegacyDataDir): ?>
            <div class="notice notice-error">Runtime data is still using the public-root fallback path. The `.htaccess` rules should block direct access, but a private data directory is preferred when the host allows it.</div>
          <?php endif; ?>

          <div class="grid">
            <div>
              <label>Site Name</label>
              <input type="text" name="site_name" value="<?= htmlspecialchars($content['site_name']) ?>" maxlength="120" />
            </div>
            <div>
              <label>Tagline</label>
              <input type="text" name="tagline" value="<?= htmlspecialchars($content['tagline']) ?>" maxlength="160" />
            </div>
            <div>
              <label>Phone Display</label>
              <input type="text" name="phone_display" value="<?= htmlspecialchars($content['phone_display']) ?>" maxlength="40" />
            </div>
            <div>
              <label>WhatsApp Number</label>
              <input type="text" name="whatsapp_number" value="<?= htmlspecialchars($content['whatsapp_number']) ?>" maxlength="20" />
            </div>
            <div>
              <label>Address Line 1</label>
              <input type="text" name="address_line1" value="<?= htmlspecialchars($content['address_line1']) ?>" maxlength="120" />
            </div>
            <div>
              <label>Address Line 2</label>
              <input type="text" name="address_line2" value="<?= htmlspecialchars($content['address_line2']) ?>" maxlength="120" />
            </div>
            <div>
              <label>Public Contact Email</label>
              <input type="email" name="contact_email" value="<?= htmlspecialchars($publicContactEmail) ?>" maxlength="190" />
            </div>
            <div>
              <label>Email Recipients</label>
              <input type="text" name="email_to" value="<?= htmlspecialchars($content['email_to']) ?>" maxlength="250" />
              <div class="hint">Comma-separated. Used internally for lead delivery.</div>
            </div>
            <div>
              <label>Facebook URL</label>
              <input type="url" name="social_facebook" value="<?= htmlspecialchars($content['social']['facebook']) ?>" maxlength="250" />
            </div>
            <div>
              <label>Instagram URL</label>
              <input type="url" name="social_instagram" value="<?= htmlspecialchars($content['social']['instagram']) ?>" maxlength="250" />
            </div>
            <div>
              <label>Facebook Pixel ID</label>
              <input type="text" name="facebook_pixel_id" value="<?= htmlspecialchars($content['meta']['facebook_pixel_id']) ?>" maxlength="30" />
            </div>
            <div>
              <label>Google Analytics ID</label>
              <input type="text" name="google_analytics_id" value="<?= htmlspecialchars($content['meta']['google_analytics_id']) ?>" maxlength="30" placeholder="G-XXXXXXXXXX" />
            </div>
            <div>
              <label>Google Site Verification</label>
              <input type="text" name="google_site_verification" value="<?= htmlspecialchars($content['meta']['google_site_verification']) ?>" maxlength="200" />
            </div>
          </div>

          <div style="margin-top:14px;">
            <label>Meta Title</label>
            <input type="text" name="meta_title" value="<?= htmlspecialchars($content['meta']['title']) ?>" maxlength="150" />
          </div>
          <div style="margin-top:14px;">
            <label>Meta Description</label>
            <textarea name="meta_description" maxlength="300"><?= htmlspecialchars($content['meta']['description']) ?></textarea>
          </div>
          <div style="margin-top:14px;">
            <label>WhatsApp Prefill Message</label>
            <textarea name="whatsapp_prefill" maxlength="500"><?= htmlspecialchars($content['whatsapp_prefill']) ?></textarea>
          </div>
        </section>

        <!-- HERO CONTENT -->
        <section class="panel" id="hero-content">
          <div class="section-title">
            <div>
              <div class="section-kicker">Hero Area</div>
              <h2>Hero Content</h2>
            </div>
          </div>
          <div class="grid">
            <div>
              <label>Hero Kicker</label>
              <input type="text" name="hero_kicker" value="<?= htmlspecialchars($content['hero']['kicker']) ?>" maxlength="120" />
            </div>
            <div>
              <label>Hero Image Alt Text</label>
              <input type="text" name="hero_alt" value="<?= htmlspecialchars($content['hero']['alt']) ?>" maxlength="160" />
            </div>
          </div>
          <div style="margin-top:14px;">
            <label>Hero Title</label>
            <textarea name="hero_title" maxlength="200"><?= htmlspecialchars($content['hero']['title']) ?></textarea>
            <div class="hint">Use line breaks for stacked text.</div>
          </div>
          <div style="margin-top:14px;">
            <label>Hero Body</label>
            <textarea name="hero_body" maxlength="400"><?= htmlspecialchars($content['hero']['body']) ?></textarea>
          </div>
          <div style="margin-top:14px;">
            <label>Hero Bullets (one per line, max 6)</label>
            <textarea name="hero_bullets"><?= htmlspecialchars($heroBulletsText) ?></textarea>
          </div>
        </section>

        <!-- STATS BAR -->
        <section class="panel" id="stats-section">
          <div class="section-title">
            <div>
              <div class="section-kicker">Key Highlights</div>
              <h2>Stats Bar</h2>
            </div>
            <div class="muted-box">Four quick stats shown right under the hero. Keep values short (2–3 words max).</div>
          </div>
          <div class="grid">
            <?php for ($i = 0; $i < 4; $i++):
              $stat = $content['stats'][$i] ?? ['value' => '', 'label' => ''];
            ?>
              <div class="editor-card">
                <div class="editor-card-header">
                  <div class="editor-card-number"><?= $i + 1 ?></div>
                  <div class="editor-card-title">Stat <?= $i + 1 ?></div>
                </div>
                <label>Value</label>
                <input type="text" name="stat_value_<?= $i ?>" value="<?= htmlspecialchars($stat['value']) ?>" maxlength="30" placeholder="e.g. FUE, 100%, Free" />
                <div style="margin-top:10px;">
                  <label>Label</label>
                  <input type="text" name="stat_label_<?= $i ?>" value="<?= htmlspecialchars($stat['label']) ?>" maxlength="60" placeholder="e.g. Advanced Technique" />
                </div>
              </div>
            <?php endfor; ?>
          </div>
        </section>

        <!-- PROCESS STEPS -->
        <section class="panel" id="process-section">
          <div class="section-title">
            <div>
              <div class="section-kicker">Patient Journey</div>
              <h2>Process Steps</h2>
            </div>
            <div class="muted-box">Three steps shown in the "How It Works" section. Explain the path from first contact to transformation.</div>
          </div>
          <div class="grid">
            <div>
              <label>Section Heading</label>
              <input type="text" name="process_heading" value="<?= htmlspecialchars($content['process']['heading'] ?? '') ?>" maxlength="120" />
            </div>
            <div>
              <label>Section Subheading</label>
              <input type="text" name="process_subheading" value="<?= htmlspecialchars($content['process']['subheading'] ?? '') ?>" maxlength="200" />
            </div>
          </div>
          <div style="margin-top:14px;">
            <?php for ($i = 0; $i < 3; $i++):
              $step = $content['process']['steps'][$i] ?? ['title' => '', 'body' => ''];
            ?>
              <div class="editor-card">
                <div class="editor-card-header">
                  <div class="editor-card-number"><?= $i + 1 ?></div>
                  <div class="editor-card-title">Step <?= $i + 1 ?></div>
                </div>
                <div class="grid">
                  <div>
                    <label>Title</label>
                    <input type="text" name="process_title_<?= $i ?>" value="<?= htmlspecialchars($step['title']) ?>" maxlength="120" />
                  </div>
                </div>
                <div style="margin-top:10px;">
                  <label>Body</label>
                  <textarea name="process_body_<?= $i ?>" maxlength="320"><?= htmlspecialchars($step['body']) ?></textarea>
                </div>
              </div>
            <?php endfor; ?>
          </div>
        </section>

        <!-- WHY CHOOSE US -->
        <section class="panel" id="why-choose">
          <div class="section-title">
            <div>
              <div class="section-kicker">Value Props</div>
              <h2>Why Choose Us</h2>
            </div>
            <div class="muted-box">Six cards highlighting clinic strengths. Leave title/body blank to hide a card.</div>
          </div>
          <div>
            <label>Section Heading</label>
            <input type="text" name="why_choose_heading" value="<?= htmlspecialchars($content['why_choose']['heading'] ?? 'Why choose us') ?>" maxlength="120" />
          </div>
          <div style="margin-top:14px;">
            <?php for ($i = 0; $i < 6; $i++):
              $item = $content['why_choose']['items'][$i] ?? ['title' => '', 'body' => ''];
            ?>
              <div class="editor-card">
                <div class="editor-card-header">
                  <div class="editor-card-number"><?= $i + 1 ?></div>
                  <div class="editor-card-title">Card <?= $i + 1 ?></div>
                </div>
                <div class="grid">
                  <div>
                    <label>Title</label>
                    <input type="text" name="why_choose_title_<?= $i ?>" value="<?= htmlspecialchars($item['title']) ?>" maxlength="120" />
                  </div>
                </div>
                <div style="margin-top:10px;">
                  <label>Body</label>
                  <textarea name="why_choose_body_<?= $i ?>" maxlength="260"><?= htmlspecialchars($item['body']) ?></textarea>
                </div>
              </div>
            <?php endfor; ?>
          </div>
        </section>

        <!-- NON-SURGICAL -->
        <section class="panel" id="non-surgical">
          <div class="section-title">
            <div>
              <div class="section-kicker">Non-Surgical Treatments</div>
              <h2>Beyond the Transplant Section</h2>
            </div>
          </div>
          <div>
            <label>Subheading / Label</label>
            <input type="text" name="non_surgical_subheading" value="<?= htmlspecialchars($content['non_surgical']['subheading'] ?? 'Complete Hair Restoration') ?>" maxlength="200" />
          </div>
          <div>
            <label>Section Heading</label>
            <input type="text" name="non_surgical_heading" value="<?= htmlspecialchars($content['non_surgical']['heading'] ?? 'Beyond the Transplant') ?>" maxlength="120" />
          </div>
          <div>
            <label>Body Text</label>
            <textarea name="non_surgical_body" maxlength="600"><?= htmlspecialchars($content['non_surgical']['body'] ?? '') ?></textarea>
          </div>
          <div>
            <label>Bullet Points <small style="color:#666">(one per line)</small></label>
            <textarea name="non_surgical_items" rows="7" maxlength="1200"><?= htmlspecialchars(implode("\n", $content['non_surgical']['items'] ?? [])) ?></textarea>
          </div>
        </section>

        <!-- VIDEOS -->
        <section class="panel" id="videos-section">
          <div class="section-title">
            <div>
              <div class="section-kicker">YouTube Embeds</div>
              <h2>Videos</h2>
            </div>
            <div class="muted-box">Paste a full YouTube URL (watch, youtu.be, embed, or shorts) OR just the video ID. The system extracts the ID automatically. Leave the URL blank to show a "coming soon" placeholder.</div>
          </div>
          <div class="grid">
            <div>
              <label>Section Heading</label>
              <input type="text" name="videos_heading" value="<?= htmlspecialchars($content['videos']['heading'] ?? '') ?>" maxlength="120" />
            </div>
            <div>
              <label>Section Subheading</label>
              <input type="text" name="videos_subheading" value="<?= htmlspecialchars($content['videos']['subheading'] ?? '') ?>" maxlength="200" />
            </div>
          </div>
          <div style="margin-top:14px;">
            <?php for ($i = 0; $i < 4; $i++):
              $video = $content['videos']['items'][$i] ?? ['title' => '', 'youtube_id' => '', 'caption' => ''];
              $videoId = (string) ($video['youtube_id'] ?? '');
            ?>
              <div class="editor-card">
                <div class="editor-card-header">
                  <div class="editor-card-number"><?= $i + 1 ?></div>
                  <div class="editor-card-title">Video Slot <?= $i + 1 ?></div>
                </div>
                <div class="grid">
                  <div>
                    <label>Title</label>
                    <input type="text" name="video_title_<?= $i ?>" value="<?= htmlspecialchars($video['title']) ?>" maxlength="120" placeholder="e.g. Patient Testimonial" />
                  </div>
                  <div>
                    <label>YouTube URL or ID</label>
                    <input type="text" name="video_url_<?= $i ?>" value="<?= htmlspecialchars($videoId) ?>" maxlength="200" placeholder="https://youtu.be/dQw4w9WgXcQ" />
                    <div class="hint">Current ID: <?= $videoId !== '' ? htmlspecialchars($videoId) : '<em>none</em>' ?></div>
                  </div>
                </div>
                <div style="margin-top:10px;">
                  <label>Caption (optional)</label>
                  <input type="text" name="video_caption_<?= $i ?>" value="<?= htmlspecialchars($video['caption']) ?>" maxlength="200" />
                </div>
                <?php if ($videoId !== ''): ?>
                  <div class="video-preview">
                    <iframe
                      src="https://www.youtube.com/embed/<?= htmlspecialchars($videoId) ?>"
                      title="Preview"
                      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                      allowfullscreen
                      loading="lazy"></iframe>
                  </div>
                <?php else: ?>
                  <div class="video-preview">
                    <div class="video-placeholder-admin">No video — will show placeholder on site</div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endfor; ?>
          </div>
        </section>

        <!-- FEATURED SHOTS -->
        <section class="panel" id="featured-section">
          <div class="section-title">
            <div>
              <div class="section-kicker">Featured Cases</div>
              <h2>Featured Shots</h2>
            </div>
            <div class="muted-box">Three images highlighted at the top of the Before &amp; After section. Upload new images below first.</div>
          </div>
          <?php for ($i = 0; $i < 3; $i++):
            $shot = $content['featured_shots'][$i] ?? ['file' => '', 'title' => '', 'caption' => ''];
          ?>
            <div class="editor-card">
              <div class="editor-card-header">
                <div class="editor-card-number"><?= $i + 1 ?></div>
                <div class="editor-card-title">Featured Shot <?= $i + 1 ?></div>
              </div>
              <div class="grid">
                <div>
                  <label>Image</label>
                  <select name="featured_file_<?= $i ?>">
                    <option value="">— None —</option>
                    <?php foreach ($beforeAfterImages as $image): ?>
                      <option value="<?= htmlspecialchars($image) ?>" <?= $image === basename((string) $shot['file']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($image) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label>Title</label>
                  <input type="text" name="featured_title_<?= $i ?>" value="<?= htmlspecialchars($shot['title']) ?>" maxlength="120" />
                </div>
              </div>
              <div style="margin-top:10px;">
                <label>Caption</label>
                <textarea name="featured_caption_<?= $i ?>" maxlength="220"><?= htmlspecialchars($shot['caption']) ?></textarea>
              </div>
            </div>
          <?php endfor; ?>
        </section>

        <!-- SAVE BUTTON -->
        <div class="panel" style="position:sticky; bottom:20px; z-index:10; background:var(--panel); border:1px solid var(--line); backdrop-filter:blur(8px);">
          <div class="actions" style="margin:0; justify-content:space-between; align-items:center;">
            <div class="small">Save changes above. Image uploads are managed in the section below.</div>
            <button class="btn btn-primary" type="submit">💾 Save All Settings</button>
          </div>
        </div>
      </form>

      <!-- HERO & GALLERY UPLOADS (separate forms) -->
      <section class="split" id="hero-media">
        <div class="panel">
          <?php $heroPreview = mocasaBuildHeroVariants((string) $content['hero']['image']); ?>
          <div class="section-title">
            <div>
              <div class="section-kicker">Visual Assets</div>
              <h2>Hero Image</h2>
            </div>
            <div class="small"><?= htmlspecialchars($content['hero']['image']) ?></div>
          </div>
          <div class="soft-card">
            <img src="<?= htmlspecialchars($heroPreview[960] ?? $content['hero']['image']) ?>" alt="" style="width:100%; max-height:320px; object-fit:cover; display:block; margin-bottom:14px;" />
          </div>
          <form method="post" enctype="multipart/form-data" class="stack">
            <input type="hidden" name="action" value="upload_hero" />
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
            <input type="file" name="hero_image" accept=".jpg,.jpeg,.png,.webp" required />
            <button class="btn btn-primary" type="submit">Upload Hero Image</button>
          </form>
        </div>

        <div class="panel">
          <div class="section-title">
            <div>
              <div class="section-kicker">Library</div>
              <h2>Gallery Upload</h2>
            </div>
          </div>
          <p class="small">Upload before/after images. Supported: jpg, jpeg, png, webp. Max 5 MB. Images are normalized and responsive derivatives are generated automatically.</p>
          <form method="post" enctype="multipart/form-data" class="stack">
            <input type="hidden" name="action" value="upload_before_after" />
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
            <input type="file" name="before_after_image" accept=".jpg,.jpeg,.png,.webp" required />
            <button class="btn btn-primary" type="submit">Upload Gallery Image</button>
          </form>
          <div class="grid-tight" style="margin-top:18px;">
            <div class="soft-card">
              <div class="small">Featured in use</div>
              <div style="font:800 22px/1 system-ui, sans-serif; color:var(--brand-strong); margin-top:8px;"><?= $featuredCount ?></div>
            </div>
            <div class="soft-card">
              <div class="small">Total library</div>
              <div style="font:800 22px/1 system-ui, sans-serif; color:var(--brand-strong); margin-top:8px;"><?= count($beforeAfterImages) ?></div>
            </div>
          </div>
        </div>
      </section>

      <!-- GALLERY LIBRARY -->
      <section class="panel" id="gallery-library">
        <div class="section-title">
          <div>
            <div class="section-kicker">Asset Manager</div>
            <h2>Before / After Library</h2>
          </div>
          <div class="muted-box">Drag to reorder. Delete only unused images.</div>
        </div>

        <!-- Reorder form -->
        <form method="post" id="reorder-form" style="margin-bottom:16px;">
          <input type="hidden" name="action" value="reorder_gallery" />
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
          <input type="hidden" name="gallery_order" id="gallery-order-input" value="<?= htmlspecialchars(implode(',', $beforeAfterImages)) ?>" />
          <button class="btn btn-primary" type="submit" id="save-order-btn" style="display:none;">💾 Save Order</button>
        </form>

        <div class="gallery-grid" id="gallery-sortable">
          <?php foreach ($beforeAfterImages as $image):
            $imagePath = '/assets/img/before-after/' . $image;
            $imageVariants = mocasaBuildGalleryVariants($imagePath);
            $imagePreview = $imageVariants[480] ?? $imagePath;
          ?>
            <div class="card" draggable="true" data-file="<?= htmlspecialchars($image) ?>" style="cursor:grab;">
              <div style="background:rgba(192,192,192,.06);display:flex;align-items:center;justify-content:center;padding:6px 0;font-size:11px;color:var(--muted);letter-spacing:1px;text-transform:uppercase;user-select:none;">⠿ drag</div>
              <img src="<?= htmlspecialchars($imagePreview) ?>" alt="<?= htmlspecialchars(mocasaGalleryImageAlt($image)) ?>" />
              <div class="card-body">
                <div class="small" style="word-break:break-word; margin-bottom:10px;"><?= htmlspecialchars($image) ?></div>
                <form method="post">
                  <input type="hidden" name="action" value="delete_before_after" />
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(mocasaAdminCsrfToken()) ?>" />
                  <input type="hidden" name="basename" value="<?= htmlspecialchars($image) ?>" />
                  <button class="btn btn-danger" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <script>
      (function(){
        const grid = document.getElementById('gallery-sortable');
        const orderInput = document.getElementById('gallery-order-input');
        const saveBtn = document.getElementById('save-order-btn');
        let dragged = null;

        grid.addEventListener('dragstart', e => {
          dragged = e.target.closest('[draggable]');
          setTimeout(() => dragged.style.opacity = '0.4', 0);
        });
        grid.addEventListener('dragend', e => {
          dragged.style.opacity = '';
          dragged = null;
        });
        grid.addEventListener('dragover', e => {
          e.preventDefault();
          const target = e.target.closest('[draggable]');
          if (!target || target === dragged) return;
          const rect = target.getBoundingClientRect();
          const after = e.clientX > rect.left + rect.width / 2;
          grid.insertBefore(dragged, after ? target.nextSibling : target);
        });
        grid.addEventListener('drop', e => {
          e.preventDefault();
          const order = [...grid.querySelectorAll('[data-file]')].map(el => el.dataset.file);
          orderInput.value = order.join(',');
          saveBtn.style.display = 'inline-flex';
        });
      })();
      </script>
      </main>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
