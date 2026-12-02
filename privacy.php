<?php
require_once __DIR__ . '/includes/site-data.php';

mocasaSendSecurityHeaders();
$cfg = mocasaLoadSiteContent();
$publicContactEmail = $cfg['contact_email'] ?? mocasaPrimaryEmail((string) ($cfg['email_to'] ?? ''));
$phoneDigits = preg_replace('/[^0-9+]/', '', (string) ($cfg['phone_display'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Privacy Policy | <?= htmlspecialchars($cfg['site_name']) ?></title>
  <meta name="robots" content="noindex" />
  <link rel="canonical" href="<?= htmlspecialchars(mocasaSiteUrl('/privacy.php')) ?>" />
  <link rel="icon" href="/assets/img/logo-mocasa-metal.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    *{margin:0;padding:0;box-sizing:border-box}
    :root{
      --silver:#c0c0c0;
      --silver-light:#e8e8e8;
      --dark:#000;
      --dark2:#0a0a0a;
      --dark3:#141414;
      --text:#e8e8e8;
      --muted:#888;
      --border:rgba(255,255,255,.08);
    }
    body{
      margin:0;
      font-family:'Inter',sans-serif;
      color:var(--text);
      background:var(--dark);
      line-height:1.7;
      min-height:100vh;
    }
    a{color:var(--silver);text-decoration:none;transition:.2s}
    a:hover{color:var(--silver-light)}
    .nav-top{padding:18px 5%;border-bottom:1px solid var(--border);background:var(--dark2)}
    .nav-top img{height:42px}
    .container{max-width:820px;margin:0 auto;padding:60px 24px}
    h1{
      font-family:'Cormorant Garamond',serif;
      font-size:clamp(2rem,5vw,3rem);
      font-weight:600;
      margin-bottom:10px;
      color:#fff;
    }
    h1 span{color:var(--silver);font-style:italic;font-weight:500}
    h2{
      font-family:'Cormorant Garamond',serif;
      font-size:1.5rem;
      font-weight:600;
      margin:36px 0 14px;
      color:#fff;
    }
    p{color:#aaa;margin-bottom:14px}
    ul{padding-left:22px;margin:10px 0 20px;color:#aaa}
    li{margin-bottom:8px}
    strong{color:var(--silver-light)}
    .card{
      background:var(--dark3);
      border:1px solid var(--border);
      border-radius:4px;
      padding:40px;
      box-shadow:0 4px 20px rgba(0,0,0,.3);
    }
    .back-link{
      display:inline-flex;
      align-items:center;
      gap:8px;
      margin-bottom:28px;
      font-size:.8rem;
      letter-spacing:2px;
      text-transform:uppercase;
      color:var(--silver);
    }
    .meta{
      font-size:.75rem;
      letter-spacing:2px;
      text-transform:uppercase;
      color:var(--muted);
      margin-bottom:24px;
      display:block;
    }
    .gold-line{width:50px;height:2px;background:var(--silver);margin:14px 0 24px}
    footer{
      text-align:center;
      padding:30px 0;
      color:var(--muted);
      font-size:.75rem;
      border-top:1px solid var(--border);
      background:var(--dark2);
    }
    .footer-credit{display:block;margin-top:4px}
    .footer-credit a{color:inherit}
    .footer-credit a:hover{color:var(--silver-light)}
    @media(max-width:600px){
      .card{padding:28px 20px}
      .container{padding:40px 20px}
    }
  </style>
</head>
<body>

<div class="nav-top">
  <a href="/"><img src="/assets/img/logo-mocasa-metal.png" alt="<?= htmlspecialchars($cfg['site_name']) ?>" /></a>
</div>

<div class="container">
  <a href="/" class="back-link">← Back to Home</a>

  <div class="card">
    <h1>Privacy <span>Policy</span></h1>
    <span class="meta">Last Updated: February 27, 2026</span>
    <div class="gold-line"></div>

    <p>At <strong><?= htmlspecialchars($cfg['site_name']) ?></strong>, we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, and safeguard your information when you visit our website.</p>

    <h2>Information We Collect</h2>
    <p>We collect information you provide directly to us, such as when you fill out a contact form, request a consultation, or communicate with us via WhatsApp.</p>
    <ul>
      <li><strong>Personal Information:</strong> Name, phone number, email address, and photos provided for consultation purposes.</li>
      <li><strong>Usage Data:</strong> We may unknowingly collect non-personal information about how you access and use the site (e.g., standard server logs).</li>
    </ul>

    <h2>How We Use Your Information</h2>
    <ul>
      <li>To provide and manage our services, including scheduling consultations.</li>
      <li>To communicate with you regarding your inquiries.</li>
      <li>To improve our website and customer service.</li>
    </ul>

    <h2>Data Security</h2>
    <p>We implement reasonable security measures to maintain the safety of your personal information. However, please be aware that no method of transmission over the internet is 100% secure.</p>

    <h2>Third-Party Services</h2>
    <p>We may use third-party tools (like WhatsApp, Google Analytics, Google Ads conversion measurement, or YouTube embeds) to facilitate our services. These third parties have their own privacy policies governing how they use data.</p>

    <h2>Contact Us</h2>
    <p>If you have any questions about this Privacy Policy, please contact us at:</p>
    <p>
      <strong><?= htmlspecialchars($cfg['site_name']) ?></strong><br>
      <?= htmlspecialchars($cfg['address_line1']) ?><br>
      <?= htmlspecialchars($cfg['address_line2']) ?><br>
      Phone: <a href="tel:<?= htmlspecialchars($phoneDigits) ?>"><?= htmlspecialchars($cfg['phone_display']) ?></a><br>
      <?php if (!empty($publicContactEmail)): ?>
        Email: <a href="mailto:<?= htmlspecialchars($publicContactEmail) ?>"><?= htmlspecialchars($publicContactEmail) ?></a>
      <?php endif; ?>
    </p>
  </div>
</div>

<footer>
  <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($cfg['site_name']) ?>. All rights reserved.<span class="footer-credit">Website by <a href="https://sosatechsolutions.com/" target="_blank" rel="noopener">Sosa Tech Solutions</a></span></p>
</footer>

</body>
</html>
