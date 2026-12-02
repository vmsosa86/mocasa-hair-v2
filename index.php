<?php
require_once __DIR__ . '/includes/site-data.php';

mocasaSessionStart();
mocasaSendSecurityHeaders();
$cfg = mocasaLoadSiteContent();
$requestMethod = mocasaRequestMethod();
$canonicalUrl = mocasaSiteUrl('/');
$faqItems = mocasaFaqItems();
$ogImagePath = (string) ($cfg['meta']['og_image'] ?: '/assets/img/mocasa-og-card.png');
$absoluteOgImage = mocasaSiteUrl($ogImagePath);
$phoneDigits = preg_replace('/[^0-9+]/', '', (string) ($cfg['phone_display'] ?? ''));
$heroImagePath = (string) ($cfg['hero']['image'] ?? '/assets/img/hero.png');
$heroVariants = mocasaBuildHeroVariants($heroImagePath);
$heroImageSrc = $heroVariants[1280] ?? $heroVariants[960] ?? $heroImagePath;
$absoluteHeroSchemaImage = mocasaSiteUrl($heroVariants[1280] ?? $heroImagePath);
$heroSrcsetParts = [];
foreach ($heroVariants as $width => $variantPath) {
  $heroSrcsetParts[] = $variantPath . ' ' . $width . 'w';
}
$heroSrcset = implode(', ', $heroSrcsetParts);
[$heroWidth, $heroHeight] = mocasaImageDimensions($heroImagePath);

// Featured shots
$featuredShots = $cfg['featured_shots'] ?? [];
$featuredFilenames = array_values(array_filter(array_map(fn($shot) => basename((string) ($shot['file'] ?? '')), $featuredShots)));
$featuredDisplayShots = [];
foreach ($featuredShots as $shot) {
  $file = basename((string) ($shot['file'] ?? ''));
  if ($file === '') continue;
  $publicPath = '/assets/img/before-after/' . $file;
  $variants = mocasaBuildGalleryVariants($publicPath);
  $variantSet = [];
  foreach ($variants as $width => $variantPath) {
    $variantSet[] = $variantPath . ' ' . $width . 'w';
  }
  $featuredDisplayShots[] = [
    'src' => $variants[960] ?? $variants[480] ?? $publicPath,
    'srcset' => implode(', ', $variantSet),
    'full' => $publicPath,
    'alt' => trim((string) ($shot['title'] ?? '') . ' — ' . (string) ($shot['caption'] ?? '')),
    'title' => (string) ($shot['title'] ?? ''),
    'caption' => (string) ($shot['caption'] ?? ''),
  ];
}

// Gallery items (excluding featured)
$galleryItems = [];
foreach (mocasaListBeforeAfterImages(mocasaGalleryOrder($cfg)) as $basename) {
  if (in_array($basename, $featuredFilenames, true)) continue;
  $publicPath = '/assets/img/before-after/' . $basename;
  $variants = mocasaBuildGalleryVariants($publicPath);
  $variantSet = [];
  foreach ($variants as $width => $variantPath) {
    $variantSet[] = $variantPath . ' ' . $width . 'w';
  }
  $galleryItems[] = [
    'src' => $variants[480] ?? $variants[960] ?? $publicPath,
    'srcset' => implode(', ', $variantSet),
    'full' => $publicPath,
    'alt' => mocasaGalleryImageAlt($basename),
  ];
}

// Videos
$videoItems = [];
foreach (($cfg['videos']['items'] ?? []) as $video) {
  $id = (string) ($video['youtube_id'] ?? '');
  $title = (string) ($video['title'] ?? '');
  if ($id === '' && $title === '') continue; // skip completely empty slots
  $videoItems[] = [
    'youtube_id' => $id,
    'title' => $title !== '' ? $title : 'Video',
    'caption' => (string) ($video['caption'] ?? ''),
  ];
}

// Schema.org
$schemaBlocks = [
  [
    '@context' => 'https://schema.org',
    '@type' => ['MedicalClinic', 'Organization'],
    'name' => $cfg['site_name'],
    'description' => $cfg['meta']['description'],
    'image' => [$absoluteOgImage, $absoluteHeroSchemaImage],
    'logo' => mocasaSiteUrl('/assets/img/logo-mocasa-metal.png'),
    'url' => $canonicalUrl,
    'telephone' => '+' . preg_replace('/\D+/', '', (string) ($cfg['whatsapp_number'] ?? '')),
    'priceRange' => '$$$',
    'address' => [
      '@type' => 'PostalAddress',
      'streetAddress' => $cfg['address_line1'],
      'addressLocality' => 'Miami',
      'addressRegion' => 'FL',
      'postalCode' => '33135',
      'addressCountry' => 'US',
    ],
    'geo' => [
      '@type' => 'GeoCoordinates',
      'latitude' => 25.7663,
      'longitude' => -80.2263,
    ],
    'openingHoursSpecification' => [[
      '@type' => 'OpeningHoursSpecification',
      'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
      'opens' => '09:00:00',
      'closes' => '18:00:00',
    ]],
    'sameAs' => array_values(array_filter([$cfg['social']['facebook'], $cfg['social']['instagram']])),
    'email' => $cfg['contact_email'],
    'areaServed' => ['Miami', 'South Florida'],
    'medicalSpecialty' => ['Hair Restoration', 'Beard Restoration'],
    'hasMap' => 'https://maps.google.com/?q=Mocasa+Hair+Transplant+Miami',
    'currenciesAccepted' => 'USD',
    'paymentAccepted' => 'Cash, Credit Card, Financing',
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => $cfg['site_name'],
    'alternateName' => $cfg['tagline'],
    'url' => $canonicalUrl,
    'inLanguage' => 'en-US',
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'serviceType' => 'Hair Transplant',
    'name' => 'FUE Hair Transplant Miami',
    'description' => 'Minimally invasive follicular unit extraction (FUE) hair transplant performed by specialist surgeons at Mocasa Hair Transplant in Miami, FL.',
    'provider' => [
      '@type' => 'MedicalClinic',
      'name' => $cfg['site_name'],
      'url' => $canonicalUrl,
    ],
    'areaServed' => [
      '@type' => 'City',
      'name' => 'Miami',
    ],
    'hasOfferCatalog' => [
      '@type' => 'OfferCatalog',
      'name' => 'Hair Restoration Services',
      'itemListElement' => [
        ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'FUE Hair Transplant']],
        ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Beard Transplant']],
        ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'PRP Therapy']],
        ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Non-Surgical Hair Restoration']],
      ],
    ],
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(
      fn($item) => [
        '@type' => 'Question',
        'name' => $item['question'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
      ],
      $faqItems
    ),
  ],
];

$waLink = 'https://wa.me/' . $cfg['whatsapp_number'] . '?text=' . urlencode($cfg['whatsapp_prefill']);
$title = htmlspecialchars($cfg['meta']['title']);
$desc = htmlspecialchars($cfg['meta']['description']);
$heroTitleHtml = nl2br(htmlspecialchars((string) ($cfg['hero']['title'] ?? '')));

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$old = ['name' => '', 'phone' => '', 'message' => ''];

// FORM HANDLER (same security stack as before)
$formStatus = '';
$leadSent = false; // true only for a real lead email, never for silently dropped spam
if ($requestMethod === 'POST' && isset($_POST['contact_form'])) {
  $name = trim((string) ($_POST['name'] ?? ''));
  $phone = trim((string) ($_POST['phone'] ?? ''));
  $message = trim((string) ($_POST['message'] ?? ''));
  $hp = trim((string) ($_POST['website'] ?? ''));
  $csrfToken = (string) ($_POST['csrf_token'] ?? '');
  $formStartedAt = (int) ($_POST['form_started_at'] ?? 0);
  $turnstileToken = trim((string) ($_POST['cf-turnstile-response'] ?? ''));
  $old['name'] = $name;
  $old['phone'] = $phone;
  $old['message'] = $message;

  if ($hp !== '' || !hash_equals($_SESSION['csrf_token'], $csrfToken) || !mocasaSameOriginRequest()) {
    $formStatus = 'success';
  } elseif (mocasaTurnstileEnabled() && !mocasaVerifyTurnstile($turnstileToken)) {
    $formStatus = 'turnstile_required';
  } else {
    $ip = mocasaClientIp();
    $windowSeconds = 10 * 60;
    $maxInWindow = 5;
    $bucket = 'mocasa-form-' . sha1($ip);
    $now = time();
    $limitStatus = mocasaRateLimitStatus($bucket, $windowSeconds, $maxInWindow);
    if (!$limitStatus['allowed']) {
      $formStatus = 'rate_limited';
    } else {
      mocasaRateLimitHit($bucket, $windowSeconds, $maxInWindow);
      $name = mb_substr($name, 0, 120);
      $phone = mb_substr($phone, 0, 32);
      $message = mb_substr($message, 0, 2000);
      $old['name'] = $name;
      $old['phone'] = $phone;
      $old['message'] = $message;
      $digits = preg_replace('/\D+/', '', $phone);
      $hasLink = (bool) preg_match('/https?:\/\//i', $message . ' ' . $name);
      $tooShort = (mb_strlen($message) > 0 && mb_strlen($message) < 6);
      $tooFast = $formStartedAt <= 0 || ($now - $formStartedAt) < 3;
      $tooOld = $formStartedAt > $now || ($now - $formStartedAt) > 86400;
      $spamPhrases = ['searchregister', 'google search index', 'seo', 'backlinks', 'traffic', 'rank', 'crypto', 'bitcoin', 'casino', 'viagra', 'cheap', 'offer', 'marketing', 'guarantee'];
      $blob = mb_strtolower($name . ' ' . $message);
      $phraseHit = false;
      foreach ($spamPhrases as $p) {
        if (str_contains($blob, $p)) { $phraseHit = true; break; }
      }
      $isRepeatedPhone = preg_match('/^(.)\1{7,}$/', $digits);

      if ($name === '' || $digits === '') {
        $formStatus = 'missing_fields';
      } elseif (strlen($digits) < 10 || strlen($digits) > 15) {
        $formStatus = 'invalid_phone';
      } elseif ($tooFast || $tooOld || $hasLink || $phraseHit || $isRepeatedPhone) {
        $formStatus = 'success';
      } elseif ($tooShort) {
        $formStatus = 'missing_fields';
      } else {
        $safeName = preg_replace("/\r|\n/", ' ', $name);
        $safePhone = preg_replace("/\r|\n/", ' ', $phone);
        $safeMessage = str_replace(["\r\n", "\r"], "\n", $message);
        $subject = "New Lead: {$safeName}";
        $body = "Name: {$safeName}\nPhone: {$safePhone}\nIP: {$ip}\nPage: {$canonicalUrl}\n---\n{$safeMessage}";
        $formStatus = mocasaSendLeadEmail($cfg, $subject, $body) ? 'success' : 'error';
        $leadSent = ($formStatus === 'success');
      }
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= $title ?></title>
  <meta name="description" content="<?= $desc ?>" />
  <meta name="robots" content="index, follow" />
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>" />
  <meta property="og:title" content="<?= $title ?>" />
  <meta property="og:description" content="<?= $desc ?>" />
  <meta property="og:type" content="website" />
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>" />
  <meta property="og:image" content="<?= htmlspecialchars($absoluteOgImage) ?>" />
  <meta property="og:image:width" content="1200" />
  <meta property="og:image:height" content="630" />
  <meta property="og:locale" content="en_US" />
  <meta property="og:site_name" content="<?= htmlspecialchars($cfg['site_name']) ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?= $title ?>" />
  <meta name="twitter:description" content="<?= $desc ?>" />
  <meta name="twitter:image" content="<?= htmlspecialchars($absoluteOgImage) ?>" />
  <?php if (!empty($cfg['meta']['google_site_verification'])): ?>
    <meta name="google-site-verification" content="<?= htmlspecialchars($cfg['meta']['google_site_verification']) ?>" />
  <?php endif; ?>

  <link rel="icon" type="image/png" href="/assets/img/logo-mocasa-metal.png" />
  <link rel="apple-touch-icon" href="/assets/img/logo-mocasa-metal.png" />
  <?php if ($heroImageSrc !== ''): ?>
    <link rel="preload" as="image" href="<?= htmlspecialchars($heroImageSrc) ?>"<?= $heroSrcset !== '' ? ' imagesrcset="' . htmlspecialchars($heroSrcset) . '" imagesizes="100vw"' : '' ?> />
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" onload="this.onload=null;this.rel='stylesheet'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap"></noscript>

  <?php
    $gaId = (string) ($cfg['meta']['google_analytics_id'] ?? '');
    $gaId = preg_match('/^G-[A-Z0-9]+$/', $gaId) ? $gaId : '';
    $adsId = (string) ($cfg['meta']['google_ads_id'] ?? '');
    $adsId = preg_match('/^AW-\d{6,20}$/', $adsId) ? $adsId : '';
    $adsSendTo = [];
    if ($adsId !== '') {
      foreach ((array) ($cfg['meta']['google_ads_labels'] ?? []) as $adsKey => $adsLabel) {
        if (preg_match('/^[A-Za-z0-9_-]{6,60}$/', (string) $adsLabel)) {
          $adsSendTo[(string) $adsKey] = $adsId . '/' . $adsLabel;
        }
      }
    }
    $gtagLoaderId = $gaId !== '' ? $gaId : $adsId;
  ?>
  <?php if ($gtagLoaderId !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($gtagLoaderId) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag() { dataLayer.push(arguments); }
      gtag('js', new Date());
      <?php if ($gaId !== ''): ?>gtag('config', '<?= htmlspecialchars($gaId) ?>');<?php endif; ?>

      <?php if ($adsId !== ''): ?>gtag('config', '<?= htmlspecialchars($adsId) ?>');<?php endif; ?>

    </script>
  <?php endif; ?>

  <?php if (preg_match('/^\d{5,20}$/', (string) ($cfg['meta']['facebook_pixel_id'] ?? ''))): ?>
    <script>
      !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
      n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
      n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window, document,'script',
      'https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', '<?= htmlspecialchars($cfg['meta']['facebook_pixel_id']) ?>');
      fbq('track', 'PageView');
    </script>
  <?php endif; ?>
  <?php if (mocasaTurnstileEnabled()): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <?php endif; ?>
  <?php foreach ($schemaBlocks as $schemaBlock): ?>
    <script type="application/ld+json"><?= json_encode($schemaBlock, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php endforeach; ?>

  <style>
    *{margin:0;padding:0;box-sizing:border-box}
    :root{
      --silver:#c0c0c0;
      --silver-light:#e8e8e8;
      --silver-deep:#8a8a8a;
      --dark:#000;
      --dark2:#0a0a0a;
      --dark3:#141414;
      --text:#e8e8e8;
      --muted:#777;
      --border:rgba(255,255,255,.08);
    }
    html{scroll-behavior:smooth}
    body{background:var(--dark);color:var(--text);font-family:'Inter',sans-serif;overflow-x:hidden;line-height:1.6;padding-bottom:84px}
    a{color:inherit;text-decoration:none}
    img{max-width:100%;display:block}

    /* NAV */
    nav{position:fixed;top:0;width:100%;z-index:100;padding:4px 5%;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(to bottom,rgba(0,0,0,.9),transparent);backdrop-filter:blur(4px);transition:background .3s}
    nav.scrolled{background:rgba(0,0,0,.95);border-bottom:1px solid var(--border)}
    .nav-logo{height:120px;width:auto;filter:drop-shadow(0 2px 8px rgba(0,0,0,.6))}
    .nav-right{display:flex;gap:12px;align-items:center}
    .nav-cta{background:var(--silver);color:#000;padding:10px 22px;font-size:.78rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;transition:.3s;border-radius:2px}
    .nav-cta:hover{background:var(--silver-light)}

    /* HERO */
    .hero{position:relative;height:100vh;min-height:680px;display:flex;align-items:center;overflow:hidden}
    .hero-bg{position:absolute;inset:0;background-size:cover;background-position:center;filter:brightness(.7)}
    .hero-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(0,0,0,.75) 0%,rgba(10,10,10,.4) 100%)}
    .hero-content{position:relative;z-index:2;padding:0 8%;max-width:820px}
    .hero-badge{display:inline-block;border:1px solid var(--silver);color:var(--silver);font-size:.7rem;letter-spacing:3px;text-transform:uppercase;padding:6px 16px;margin-bottom:28px}
    .hero h1{font-family:'Cormorant Garamond',serif;font-size:clamp(2.5rem,6vw,5rem);font-weight:600;line-height:1.1;margin-bottom:24px;color:#fff}
    .hero h1 em{font-style:normal;color:var(--silver);font-weight:500}
    .hero p{font-size:1rem;line-height:1.8;color:#bbb;max-width:520px;margin-bottom:32px}
    .hero-bullets{list-style:none;display:grid;gap:10px;margin:0 0 36px}
    .hero-bullets li{display:flex;gap:12px;align-items:center;color:#ccc;font-size:.92rem}
    .hero-bullets .check{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:rgba(192,192,192,.12);border:1px solid var(--silver);color:var(--silver);font-size:11px;flex-shrink:0}
    .hero-btns{display:flex;gap:14px;flex-wrap:wrap}
    .btn-primary{display:inline-flex;align-items:center;gap:10px;background:var(--silver);color:#000;padding:14px 30px;font-size:.78rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;transition:.3s;border:0;cursor:pointer;font-family:inherit}
    .btn-primary:hover{background:var(--silver-light);transform:translateY(-1px)}
    .btn-secondary{display:inline-flex;align-items:center;gap:10px;border:1px solid rgba(255,255,255,.25);color:#fff;padding:14px 30px;font-size:.78rem;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;transition:.3s;background:transparent;cursor:pointer;font-family:inherit}
    .btn-secondary:hover{border-color:var(--silver);color:var(--silver)}
    .btn-primary svg,.btn-secondary svg{width:16px;height:16px;fill:currentColor}

    /* STATS BAR */
    .stats{background:var(--dark2);padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:1px;border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
    .stat{background:var(--dark);padding:44px 20px;text-align:center;border-right:1px solid var(--border)}
    .stat:last-child{border-right:0}
    .stat-num{font-family:'Cormorant Garamond',serif;font-size:clamp(1.8rem,3.5vw,2.8rem);color:var(--silver);font-weight:700;line-height:1}
    .stat-label{font-size:.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-top:10px}

    /* SECTION COMMON */
    .section{padding:100px 8%}
    .section-alt{background:var(--dark2)}
    .section-label{font-size:.7rem;letter-spacing:4px;text-transform:uppercase;color:var(--silver);margin-bottom:16px;display:inline-block}
    .section-title{font-family:'Cormorant Garamond',serif;font-size:clamp(2rem,4vw,3.2rem);font-weight:600;line-height:1.2;color:#fff}
    .section-title span{color:var(--silver);font-style:italic;font-weight:500}
    .section-lead{color:#999;font-size:.95rem;line-height:1.8;max-width:620px;margin-top:18px}
    .gold-line{width:50px;height:2px;background:var(--silver);margin:20px 0}
    .section-header{margin-bottom:56px}
    .section-header.center{text-align:center}
    .section-header.center .section-lead{margin-left:auto;margin-right:auto}

    /* PROCESS */
    .process-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2px}
    .process-card{background:var(--dark3);padding:48px 34px;position:relative;overflow:hidden;transition:.3s;border:1px solid var(--border)}
    .process-card:hover{background:#1c1c1e;border-color:rgba(192,192,192,.2)}
    .process-num{font-family:'Cormorant Garamond',serif;font-size:5rem;font-weight:700;color:rgba(192,192,192,.1);position:absolute;top:18px;right:24px;line-height:1}
    .process-card h3{font-family:'Cormorant Garamond',serif;font-size:1.5rem;margin-bottom:14px;color:#fff}
    .process-card p{color:#888;font-size:.9rem;line-height:1.8}

    /* GALLERY */
    .featured-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:3px;margin-bottom:3px}
    .gallery-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:3px}
    .ba-item{position:relative;overflow:hidden;aspect-ratio:1;cursor:pointer;background:#0a0a0a}
    .ba-item img{width:100%;height:100%;object-fit:cover;transition:.5s;filter:brightness(.82)}
    .ba-item:hover img{transform:scale(1.06);filter:brightness(1)}
    .ba-item-label{position:absolute;bottom:0;left:0;right:0;padding:20px 18px 16px;background:linear-gradient(to top,rgba(0,0,0,.92),transparent);color:#fff;opacity:0;transition:.3s;transform:translateY(10px)}
    .ba-item:hover .ba-item-label{opacity:1;transform:translateY(0)}
    .ba-item-label strong{display:block;color:var(--silver);font-size:.75rem;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:6px}
    .ba-item-label span{font-size:.82rem;color:#ccc;line-height:1.5}
    .gallery-cta{text-align:center;margin-top:48px}

    /* VIDEOS */
    .videos-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:24px}
    .video-card{background:var(--dark3);border:1px solid var(--border);border-radius:4px;overflow:hidden;transition:.3s}
    .video-card:hover{border-color:rgba(192,192,192,.25)}
    .video-frame{aspect-ratio:16/9;background:#000;position:relative;overflow:hidden}
    .video-frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
    .video-placeholder{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;height:100%;color:var(--muted)}
    .video-placeholder .play-btn{width:60px;height:60px;border:2px solid var(--silver);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--silver);font-size:1.3rem}
    .video-placeholder span{font-size:.75rem;letter-spacing:2px;text-transform:uppercase;color:#666}
    .yt-facade{position:absolute;inset:0;cursor:pointer;background:#000}
    .yt-facade img{width:100%;height:100%;object-fit:cover;opacity:.75;transition:opacity .3s}
    .yt-facade:hover img{opacity:.9}
    .yt-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:64px;height:64px;background:rgba(0,0,0,.7);border:2px solid rgba(192,192,192,.7);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--silver);font-size:1.4rem;transition:.3s;pointer-events:none}
    .yt-facade:hover .yt-play{background:rgba(192,192,192,.15);border-color:#fff;color:#fff;transform:translate(-50%,-50%) scale(1.08)}
    .video-meta{padding:20px 22px}
    .video-meta h3{font-family:'Cormorant Garamond',serif;font-size:1.2rem;color:#fff;margin-bottom:6px}
    .video-meta p{font-size:.82rem;color:var(--muted)}

    /* WHY CHOOSE */
    .why-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2px}
    .why-card{background:var(--dark3);padding:42px 32px;border-top:2px solid transparent;border-left:1px solid var(--border);border-right:1px solid var(--border);border-bottom:1px solid var(--border);transition:.3s}
    .why-card:hover{border-top-color:var(--silver);background:#1c1c1e}
    .why-card h3{font-family:'Cormorant Garamond',serif;font-size:1.4rem;margin-bottom:12px;color:#fff}
    .why-card p{color:#888;font-size:.88rem;line-height:1.8}

    /* Non-surgical */
    .ns-grid{display:grid;grid-template-columns:1fr 1fr;gap:80px;align-items:center}
    .ns-image-wrap{position:relative;border-radius:4px;overflow:hidden;aspect-ratio:4/5}
    .ns-image-wrap img{width:100%;height:100%;object-fit:cover;display:block}
    .ns-image-wrap::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(192,192,192,.08) 0%,transparent 60%);pointer-events:none}
    .ns-body p{color:#888;font-size:.95rem;line-height:1.9;margin-bottom:28px}
    .ns-list{list-style:none;padding:0;margin:0 0 36px}
    .ns-list li{display:flex;align-items:flex-start;gap:14px;color:#bbb;font-size:.9rem;line-height:1.7;padding:10px 0;border-bottom:1px solid rgba(255,255,255,.06)}
    .ns-list li:first-child{border-top:1px solid rgba(255,255,255,.06)}
    .ns-list li::before{content:'—';color:var(--silver);flex-shrink:0;margin-top:2px}
    @media(max-width:768px){.ns-grid{grid-template-columns:1fr;gap:40px}.ns-image-wrap{aspect-ratio:16/9}}

    /* FAQ */
    .faq-grid{display:grid;grid-template-columns:1fr 1.6fr;gap:70px;align-items:start}
    .faq-list{border-top:1px solid var(--border)}
    .faq-item{border-bottom:1px solid var(--border);padding:24px 0;cursor:pointer}
    .faq-q{display:flex;justify-content:space-between;align-items:center;font-size:.95rem;color:#ddd;font-weight:500}
    .faq-q .icon{color:var(--silver);font-size:1.3rem;transition:.3s;flex-shrink:0;margin-left:20px}
    .faq-a{color:#888;font-size:.88rem;line-height:1.9;margin-top:14px;display:none}
    .faq-item.open .faq-a{display:block}
    .faq-item.open .icon{transform:rotate(45deg)}
    .faq-item:hover .faq-q{color:#fff}

    /* CTA */
    .cta-section{background:linear-gradient(135deg,#050505 0%,#1a1a1a 50%,#050505 100%);padding:110px 8%;text-align:center;position:relative;overflow:hidden}
    .cta-section::before{content:'';position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:700px;height:700px;background:radial-gradient(circle,rgba(192,192,192,.08),transparent 70%);pointer-events:none}
    .cta-section>*{position:relative;z-index:1}
    .cta-section .section-title{margin-bottom:20px;color:#fff}
    .cta-section p{color:#888;max-width:520px;margin:0 auto 44px;line-height:1.8}
    .cta-btns{display:flex;gap:14px;justify-content:center;flex-wrap:wrap}

    /* CONTACT */
    .contact{display:grid;grid-template-columns:1fr 1fr;background:var(--dark2)}
    .contact-info{padding:80px 7%;background:var(--dark3);border-right:1px solid var(--border)}
    .contact-info h2{font-family:'Cormorant Garamond',serif;font-size:2.2rem;margin-bottom:20px;color:#fff}
    .contact-detail{display:flex;align-items:flex-start;gap:16px;margin-bottom:26px}
    .contact-detail-icon{font-size:1.1rem;margin-top:2px;width:24px;text-align:center}
    .contact-detail-text small{font-size:.68rem;letter-spacing:2px;text-transform:uppercase;color:var(--silver);display:block;margin-bottom:4px}
    .contact-detail-text a{color:#ddd;font-size:.92rem;transition:.3s}
    .contact-detail-text a:hover{color:#fff}
    .contact-form{padding:80px 7%}
    .contact-form h2{font-family:'Cormorant Garamond',serif;font-size:2.2rem;margin-bottom:20px;color:#fff}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px}
    .form-group{margin-bottom:14px}
    .form-group label{font-size:.68rem;letter-spacing:2px;text-transform:uppercase;color:var(--silver);display:block;margin-bottom:8px}
    .form-group input,.form-group textarea{width:100%;background:#0a0a0a;border:1px solid var(--border);color:#ddd;padding:13px 16px;font-family:'Inter',sans-serif;font-size:.9rem;outline:none;transition:.3s;border-radius:2px}
    .form-group input:focus,.form-group textarea:focus{border-color:var(--silver);background:#111}
    .form-group textarea{height:110px;resize:vertical;min-height:80px}
    .submit-btn{width:100%;background:var(--silver);color:#000;border:none;padding:15px;font-size:.78rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;cursor:pointer;transition:.3s;font-family:'Inter',sans-serif;border-radius:2px}
    .submit-btn:hover{background:var(--silver-light)}
    .form-status{padding:14px 16px;border-radius:4px;margin-bottom:18px;font-size:.88rem;border:1px solid}
    .form-status.success{background:rgba(34,197,94,.1);color:#86efac;border-color:rgba(34,197,94,.3)}
    .form-status.error{background:rgba(239,68,68,.1);color:#fca5a5;border-color:rgba(239,68,68,.3)}
    .form-status.warn{background:rgba(250,204,21,.08);color:#fde047;border-color:rgba(250,204,21,.3)}
    .form-note{font-size:.72rem;color:#999;margin-top:10px;line-height:1.6}

    /* FOOTER */
    footer{background:var(--dark);border-top:1px solid var(--border);padding:36px 8%;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}
    .footer-logo{height:38px;width:auto}
    .footer-copy{font-size:.75rem;color:var(--muted)}
    .footer-credit{display:block;margin-top:4px}
    .footer-credit a{transition:.3s}
    .footer-credit a:hover{color:var(--silver)}
    .footer-links{display:flex;gap:22px}
    .footer-links a{font-size:.72rem;color:var(--muted);letter-spacing:1px;text-transform:uppercase;transition:.3s}
    .footer-links a:hover{color:var(--silver)}

    /* FLOATING WA */
    .wa-float{position:fixed;bottom:24px;right:24px;z-index:999;width:56px;height:56px;background:#25D366;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(37,211,102,.4);transition:.3s;animation:waPulse 2.5s infinite}
    .wa-float:hover{transform:scale(1.1)}
    @keyframes waPulse{0%,100%{box-shadow:0 4px 20px rgba(37,211,102,.4)}50%{box-shadow:0 4px 32px rgba(37,211,102,.7)}}
    .wa-float svg{width:28px;height:28px;fill:#fff}

    /* STICKY CTA */
    .sticky-cta{position:fixed;left:0;right:0;bottom:0;background:rgba(0,0,0,.96);backdrop-filter:blur(10px);border-top:1px solid var(--border);padding:14px 5%;z-index:90;display:flex;justify-content:space-between;align-items:center;gap:16px}
    .sticky-cta-text{font-weight:700;font-size:.85rem;letter-spacing:1px;text-transform:uppercase;color:var(--silver)}
    .sticky-cta-btns{display:flex;gap:10px}
    .sticky-cta .btn-primary,.sticky-cta .btn-secondary{padding:10px 20px;font-size:.7rem}

    /* LIGHTBOX */
    #lightbox{position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.95);display:flex;align-items:center;justify-content:center;opacity:0;pointer-events:none;transition:opacity .25s ease}
    #lightbox.open{opacity:1;pointer-events:all}
    #lightbox-img{max-width:90vw;max-height:88vh;object-fit:contain;border:1px solid rgba(255,255,255,.08);display:block;transition:opacity .2s ease}
    #lightbox-img.loading{opacity:0}
    #lightbox-close{position:fixed;top:20px;right:24px;color:#fff;font-size:2rem;cursor:pointer;line-height:1;opacity:.7;transition:opacity .2s;background:none;border:none;font-family:inherit}
    #lightbox-close:hover{opacity:1}
    #lightbox-prev,#lightbox-next{position:fixed;top:50%;transform:translateY(-50%);color:#fff;font-size:2rem;cursor:pointer;opacity:.5;transition:opacity .2s;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);padding:14px 18px;line-height:1}
    #lightbox-prev{left:16px}#lightbox-next{right:16px}
    #lightbox-prev:hover,#lightbox-next:hover{opacity:1;background:rgba(255,255,255,.1)}
    #lightbox-counter{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);color:var(--silver);font-size:.72rem;letter-spacing:2px;text-transform:uppercase}
    @media(max-width:600px){#lightbox-prev{left:4px}#lightbox-next{right:4px}#lightbox-img{max-width:96vw}}

    /* CURSOR */
    body{cursor:none}
    #cur-dot{position:fixed;width:8px;height:8px;background:var(--silver);border-radius:50%;pointer-events:none;z-index:9999;transform:translate(-50%,-50%);transition:width .2s,height .2s,background .2s;mix-blend-mode:difference}
    #cur-ring{position:fixed;width:32px;height:32px;border:1px solid rgba(192,192,192,.5);border-radius:50%;pointer-events:none;z-index:9998;transform:translate(-50%,-50%);transition:width .3s,height .3s,border-color .3s}
    a:hover~#cur-dot,button:hover~#cur-dot{width:14px;height:14px}
    @media(hover:none){body{cursor:auto}#cur-dot,#cur-ring{display:none}}

    /* HERO STAGGER */
    .hero-badge,.hero h1,.hero p,.hero-bullets,.hero-btns{opacity:0;transform:translateY(22px)}

    /* REVEAL ANIMATIONS */
    .reveal-up{opacity:0;transform:translateY(28px);transition:opacity .7s ease,transform .7s ease}
    .reveal-up.visible{opacity:1;transform:translateY(0)}
    @keyframes liftFade{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
    @media(prefers-reduced-motion:reduce){
      html{scroll-behavior:auto}
      body{cursor:auto}
      #cur-dot,#cur-ring{display:none}
      .hero-badge,.hero h1,.hero p,.hero-bullets,.hero-btns{opacity:1;transform:none}
      .reveal-up{opacity:1;transform:none;transition:none}
      .ba-item img,.video-card,.why-card,.process-card{transition:none}
    }

    /* RESPONSIVE */
    @media(max-width:980px){
      .stats{grid-template-columns:repeat(2,1fr)}
      .stat:nth-child(2){border-right:0}
      .stat:nth-child(1),.stat:nth-child(2){border-bottom:1px solid var(--border)}
      .process-grid,.why-grid{grid-template-columns:1fr}
      .videos-grid{grid-template-columns:1fr}
      .contact{grid-template-columns:1fr}
      .contact-info{border-right:0;border-bottom:1px solid var(--border)}
      .faq-grid{grid-template-columns:1fr;gap:40px}
      .featured-grid{grid-template-columns:1fr}
      .gallery-grid{grid-template-columns:repeat(2,1fr)}
      .section{padding:70px 6%}
    }
    @media(max-width:600px){
      nav{padding:2px 5%}
      .nav-logo{height:116px}
      .nav-cta{padding:8px 16px;font-size:.7rem}
      .hero{min-height:560px}
      .hero-content{padding:0 6%}
      .hero h1{font-size:2.2rem}
      .form-row{grid-template-columns:1fr}
      footer{flex-direction:column;text-align:center}
      .sticky-cta{padding:10px 4%;flex-wrap:wrap}
      .sticky-cta-text{font-size:.75rem;width:100%;text-align:center}
      .sticky-cta-btns{width:100%;justify-content:center}
      body{padding-bottom:100px}
    }
  </style>
</head>
<body>
<div id="lightbox">
  <button id="lightbox-close" aria-label="Close">✕</button>
  <button id="lightbox-prev" aria-label="Previous">‹</button>
  <img id="lightbox-img" src="" alt="" width="1280" height="1280" />
  <button id="lightbox-next" aria-label="Next">›</button>
  <div id="lightbox-counter"></div>
</div>
<div id="cur-dot"></div>
<div id="cur-ring"></div>

<!-- NAV -->
<nav id="mainNav">
  <a href="/">
    <picture>
      <source type="image/webp" srcset="/assets/img/logo-mocasa-metal.webp">
      <img src="/assets/img/logo-mocasa-metal.png" alt="<?= htmlspecialchars($cfg['site_name']) ?> logo" class="nav-logo" width="400" height="349" fetchpriority="high" />
    </picture>
  </a>
  <div class="nav-right">
    <a href="<?= htmlspecialchars($waLink) ?>" class="nav-cta" target="_blank" rel="noopener">Free Consultation</a>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <?php if ($heroImageSrc !== ''): ?>
    <div class="hero-bg" style="background-image:url('<?= htmlspecialchars($heroImageSrc) ?>')"></div>
  <?php endif; ?>
  <div class="hero-overlay"></div>
  <div class="hero-content reveal">
    <div class="hero-badge"><?= htmlspecialchars($cfg['hero']['kicker']) ?></div>
    <h1><?= $heroTitleHtml ?></h1>
    <p><?= htmlspecialchars($cfg['hero']['body']) ?></p>
    <?php if (!empty($cfg['hero']['bullets'])): ?>
      <ul class="hero-bullets">
        <?php foreach ($cfg['hero']['bullets'] as $bullet): ?>
          <li><span class="check">✓</span> <?= htmlspecialchars($bullet) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="hero-btns">
      <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413"/></svg>
        WhatsApp Now
      </a>
      <a href="tel:<?= htmlspecialchars($phoneDigits) ?>" class="btn-secondary">Call <?= htmlspecialchars($cfg['phone_display']) ?></a>
    </div>
  </div>
</section>

<!-- STATS -->
<?php if (!empty($cfg['stats'])): ?>
<section class="stats">
  <?php foreach (array_slice($cfg['stats'], 0, 4) as $stat): ?>
    <?php if (!empty($stat['value']) || !empty($stat['label'])): ?>
      <div class="stat">
        <div class="stat-num"><?= htmlspecialchars($stat['value'] ?? '') ?></div>
        <div class="stat-label"><?= htmlspecialchars($stat['label'] ?? '') ?></div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<!-- PROCESS -->
<?php if (!empty($cfg['process']['steps'])): ?>
<section class="section" id="process">
  <div class="section-header center">
    <div class="section-label">How It Works</div>
    <h2 class="section-title"><?= htmlspecialchars($cfg['process']['heading'] ?? 'Your journey') ?></h2>
    <?php if (!empty($cfg['process']['subheading'])): ?>
      <p class="section-lead"><?= htmlspecialchars($cfg['process']['subheading']) ?></p>
    <?php endif; ?>
  </div>
  <div class="process-grid">
    <?php foreach (array_slice($cfg['process']['steps'], 0, 3) as $i => $step): ?>
      <?php if (!empty($step['title']) || !empty($step['body'])): ?>
        <div class="process-card reveal reveal-d<?= min($i, 2) ?>">
          <div class="process-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></div>
          <h3><?= htmlspecialchars($step['title'] ?? '') ?></h3>
          <p><?= htmlspecialchars($step['body'] ?? '') ?></p>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- BEFORE & AFTER -->
<?php if (!empty($featuredDisplayShots) || !empty($galleryItems)): ?>
<section class="section section-alt" id="results">
  <div class="section-header">
    <div class="section-label">Real Results</div>
    <h2 class="section-title">Before <span>&</span> After</h2>
    <p class="section-lead">Real patients, real transformations. Message us on WhatsApp to see more cases and get a free consultation.</p>
  </div>

  <?php if (!empty($featuredDisplayShots)): ?>
    <div class="featured-grid">
      <?php foreach ($featuredDisplayShots as $shot): ?>
        <div class="ba-item">
          <img
            src="<?= htmlspecialchars($shot['src']) ?>"
            alt="<?= htmlspecialchars($shot['alt']) ?>"
            <?= $shot['srcset'] !== '' ? 'srcset="' . htmlspecialchars($shot['srcset']) . '"' : '' ?>
            sizes="(min-width: 980px) 33vw, 100vw"
            width="640" height="640"
            loading="lazy"
            decoding="async"
          />
          <div class="ba-item-label">
            <strong><?= htmlspecialchars($shot['title']) ?></strong>
            <span><?= htmlspecialchars($shot['caption']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($galleryItems)): ?>
    <div style="display:flex;align-items:center;gap:16px;margin:32px 0 24px;">
      <div style="flex:1;height:1px;background:var(--border);"></div>
      <span style="font-size:.68rem;letter-spacing:3px;text-transform:uppercase;color:var(--silver);white-space:nowrap;">More Results</span>
      <div style="flex:1;height:1px;background:var(--border);"></div>
    </div>
    <div class="gallery-grid" id="lightbox-gallery">
      <?php foreach (array_slice($galleryItems, 0, 8) as $item): ?>
        <div class="ba-item lb-trigger" data-full="<?= htmlspecialchars($item['full']) ?>" data-alt="<?= htmlspecialchars($item['alt']) ?>" style="cursor:zoom-in;">
          <img
            src="<?= htmlspecialchars($item['src']) ?>"
            alt="<?= htmlspecialchars($item['alt']) ?>"
            <?= $item['srcset'] !== '' ? 'srcset="' . htmlspecialchars($item['srcset']) . '"' : '' ?>
            sizes="(min-width: 980px) 25vw, 50vw"
            width="640" height="640"
            loading="lazy"
            decoding="async"
          />
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="gallery-cta">
    <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">💬 See More Cases on WhatsApp</a>
  </div>
</section>
<?php endif; ?>

<!-- VIDEOS -->
<?php if (!empty($videoItems)): ?>
<section class="section" id="videos">
  <div class="section-header">
    <div class="section-label">Testimonials & Procedures</div>
    <h2 class="section-title"><?= htmlspecialchars($cfg['videos']['heading'] ?? 'See it in action') ?></h2>
    <?php if (!empty($cfg['videos']['subheading'])): ?>
      <p class="section-lead"><?= htmlspecialchars($cfg['videos']['subheading']) ?></p>
    <?php endif; ?>
  </div>
  <div class="videos-grid">
    <?php foreach ($videoItems as $video): ?>
      <div class="video-card">
        <div class="video-frame">
          <?php if ($video['youtube_id'] !== ''): ?>
            <div class="yt-facade" data-ytid="<?= htmlspecialchars($video['youtube_id']) ?>" title="<?= htmlspecialchars($video['title']) ?>">
              <img src="https://i.ytimg.com/vi/<?= htmlspecialchars($video['youtube_id']) ?>/hqdefault.jpg" alt="<?= htmlspecialchars($video['title']) ?>" width="480" height="360" loading="lazy" decoding="async">
              <div class="yt-play">▶</div>
            </div>
          <?php else: ?>
            <div class="video-placeholder">
              <div class="play-btn">▶</div>
              <span>Coming Soon</span>
            </div>
          <?php endif; ?>
        </div>
        <div class="video-meta">
          <h3><?= htmlspecialchars($video['title']) ?></h3>
          <?php if ($video['caption'] !== ''): ?>
            <p><?= htmlspecialchars($video['caption']) ?></p>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- WHY CHOOSE -->
<?php $whyItems = array_filter($cfg['why_choose']['items'] ?? [], fn($i) => !empty($i['title']) || !empty($i['body'])); ?>
<?php if (!empty($whyItems)): ?>
<section class="section section-alt" id="why">
  <div class="section-header center">
    <div class="section-label">Why Mocasa</div>
    <h2 class="section-title"><?= htmlspecialchars($cfg['why_choose']['heading'] ?? 'Why choose us') ?></h2>
  </div>
  <div class="why-grid">
    <?php foreach ($whyItems as $item): ?>
      <div class="why-card">
        <h3><?= htmlspecialchars($item['title'] ?? '') ?></h3>
        <p><?= htmlspecialchars($item['body'] ?? '') ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- NON-SURGICAL -->
<?php $ns = $cfg['non_surgical'] ?? []; ?>
<?php if (!empty($ns['heading'])): ?>
<section class="section section-alt" id="non-surgical">
  <div class="ns-grid">
    <div class="ns-image-wrap">
      <?php
        $nsImg = $ns['image'] ?? '/assets/img/consultation-scalp-exam.webp';
        $nsAlt = 'Hair restoration consultation at Mocasa';
        $nsWebp = htmlspecialchars(preg_replace('/\.(png|jpe?g)$/i', '.webp', $nsImg) ?? $nsImg);
        $nsSrc  = htmlspecialchars($nsImg);
      ?>
      <picture>
        <source type="image/webp" srcset="<?= $nsWebp ?>">
        <img src="<?= $nsSrc ?>" alt="<?= htmlspecialchars($nsAlt) ?>" loading="lazy" width="1200" height="1490">
      </picture>
    </div>
    <div class="ns-body">
      <div class="section-label"><?= htmlspecialchars($ns['subheading'] ?? 'Complete Hair Restoration') ?></div>
      <h2 class="section-title"><?= htmlspecialchars($ns['heading']) ?></h2>
      <div class="gold-line"></div>
      <?php if (!empty($ns['body'])): ?>
        <p><?= nl2br(htmlspecialchars($ns['body'])) ?></p>
      <?php endif; ?>
      <?php $nsItems = array_filter(is_array($ns['items']) ? $ns['items'] : []); ?>
      <?php if (!empty($nsItems)): ?>
        <ul class="ns-list">
          <?php foreach ($nsItems as $item): ?>
            <li><?= htmlspecialchars($item) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">Free Consultation</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FAQ -->
<section class="section" id="faq">
  <div class="faq-grid">
    <div>
      <div class="section-label">FAQ</div>
      <h2 class="section-title">Common <span>Questions</span></h2>
      <div class="gold-line"></div>
      <p style="color:#777;font-size:.9rem;line-height:1.8;margin-bottom:24px">Have more questions? Message us directly on WhatsApp and our team will answer honestly and fast.</p>
      <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">💬 Ask Us Anything</a>
    </div>
    <div class="faq-list">
      <?php foreach ($faqItems as $i => $faq): ?>
        <div class="faq-item<?= $i === 0 ? ' open' : '' ?>">
          <div class="faq-q"><?= htmlspecialchars($faq['question']) ?> <span class="icon">+</span></div>
          <div class="faq-a"><?= htmlspecialchars($faq['answer']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="section-label">Get Started</div>
  <h2 class="section-title">Ready for Your <span>Transformation?</span></h2>
  <p>Your free consultation starts with a single message. Send your photos and get an honest evaluation — fast and no obligation.</p>
  <div class="cta-btns">
    <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">💬 WhatsApp Now</a>
    <a href="tel:<?= htmlspecialchars($phoneDigits) ?>" class="btn-secondary">📞 <?= htmlspecialchars($cfg['phone_display']) ?></a>
  </div>
</section>

<!-- CONTACT -->
<section class="contact" id="contact">
  <div class="contact-info">
    <div class="section-label">Location & Contact</div>
    <h2>Find Us in Miami</h2>
    <div class="gold-line"></div>
    <div class="contact-detail">
      <div class="contact-detail-icon">📍</div>
      <div class="contact-detail-text">
        <small>Address</small>
        <a href="#"><?= htmlspecialchars($cfg['address_line1']) ?><br/><?= htmlspecialchars($cfg['address_line2']) ?></a>
      </div>
    </div>
    <div class="contact-detail">
      <div class="contact-detail-icon">📞</div>
      <div class="contact-detail-text">
        <small>Phone</small>
        <a href="tel:<?= htmlspecialchars($phoneDigits) ?>"><?= htmlspecialchars($cfg['phone_display']) ?></a>
      </div>
    </div>
    <div class="contact-detail">
      <div class="contact-detail-icon">💬</div>
      <div class="contact-detail-text">
        <small>WhatsApp</small>
        <a href="<?= htmlspecialchars($waLink) ?>" target="_blank" rel="noopener">Message us directly</a>
      </div>
    </div>
    <?php if (!empty($cfg['contact_email'])): ?>
      <div class="contact-detail">
        <div class="contact-detail-icon">✉</div>
        <div class="contact-detail-text">
          <small>Email</small>
          <a href="mailto:<?= htmlspecialchars($cfg['contact_email']) ?>"><?= htmlspecialchars($cfg['contact_email']) ?></a>
        </div>
      </div>
    <?php endif; ?>
    <div class="contact-detail">
      <div class="contact-detail-icon">🕐</div>
      <div class="contact-detail-text">
        <small>Hours</small>
        <a href="#">Mon–Fri · 9:00 AM – 6:00 PM</a>
      </div>
    </div>
  </div>
  <div class="contact-form">
    <div class="section-label">Free Estimate</div>
    <h2>Get Your Quote</h2>

    <?php if ($formStatus === 'success'): ?>
      <div class="form-status success"><strong>Thank you!</strong> We received your request and will contact you shortly.</div>
    <?php elseif ($formStatus === 'error'): ?>
      <div class="form-status error"><strong>Something went wrong.</strong> Please try again or reach us on WhatsApp.</div>
    <?php elseif ($formStatus === 'missing_fields'): ?>
      <div class="form-status warn"><strong>Check the form:</strong> add your name, a valid phone, and a longer message if you include one.</div>
    <?php elseif ($formStatus === 'invalid_phone'): ?>
      <div class="form-status warn"><strong>Check the phone number:</strong> enter a valid number with area code.</div>
    <?php elseif ($formStatus === 'rate_limited'): ?>
      <div class="form-status warn"><strong>Too many attempts:</strong> wait a few minutes or contact us on WhatsApp.</div>
    <?php elseif ($formStatus === 'turnstile_required'): ?>
      <div class="form-status warn"><strong>Verification needed:</strong> complete the anti-bot check and submit again.</div>
    <?php endif; ?>

    <form method="POST" action="#contact">
      <input type="hidden" name="contact_form" value="1">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="form_started_at" value="<?= time() ?>">
      <div style="display:none"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

      <div class="form-row">
        <div class="form-group">
          <label>Name</label>
          <input type="text" name="name" required maxlength="120" autocomplete="name" value="<?= htmlspecialchars($old['name']) ?>" placeholder="Your full name">
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone" required maxlength="32" autocomplete="tel" value="<?= htmlspecialchars($old['phone']) ?>" placeholder="(305) 555-0123">
        </div>
      </div>
      <div class="form-group">
        <label>Message (Optional)</label>
        <textarea name="message" maxlength="2000" placeholder="Tell us about your goals or questions..."><?= htmlspecialchars($old['message']) ?></textarea>
      </div>
      <?php if (mocasaTurnstileEnabled()): ?>
        <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars(mocasaTurnstileSiteKey()) ?>" style="margin-bottom:14px"></div>
      <?php endif; ?>
      <button type="submit" class="submit-btn">Get Free Quote →</button>
      <div class="form-note">Fastest option: WhatsApp. Form is protected with spam &amp; rate-limit filters.</div>
    </form>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <picture>
    <source type="image/webp" srcset="/assets/img/logo-mocasa-metal.webp">
    <img src="/assets/img/logo-mocasa-metal.png" alt="<?= htmlspecialchars($cfg['site_name']) ?>" class="footer-logo" width="400" height="349" loading="lazy" />
  </picture>
  <div class="footer-copy">© <?= date('Y') ?> · <?= htmlspecialchars($cfg['site_name']) ?> · Miami, Florida<span class="footer-credit">Website by <a href="https://sosatechsolutions.com/" target="_blank" rel="noopener">Sosa Tech Solutions</a></span></div>
  <div class="footer-links">
    <a href="/privacy.php">Privacy Policy</a>
    <a href="#faq">FAQ</a>
    <a href="#contact">Contact</a>
  </div>
</footer>

<!-- STICKY CTA -->
<div class="sticky-cta">
  <div class="sticky-cta-text">Free Consultation</div>
  <div class="sticky-cta-btns">
    <a href="<?= htmlspecialchars($waLink) ?>" class="btn-primary" target="_blank" rel="noopener">WhatsApp</a>
    <a href="tel:<?= htmlspecialchars($phoneDigits) ?>" class="btn-secondary">Call</a>
  </div>
</div>

<!-- FLOATING WA -->
<a href="<?= htmlspecialchars($waLink) ?>" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
</a>

<?php if (preg_match('/^\d{5,20}$/', (string) ($cfg['meta']['facebook_pixel_id'] ?? ''))): ?>
  <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=<?= htmlspecialchars($cfg['meta']['facebook_pixel_id']) ?>&ev=PageView&noscript=1" alt="" /></noscript>
<?php endif; ?>

<?php if ($adsSendTo !== []): ?>
<script>
// ── Google Ads conversions: WhatsApp clicks, call clicks, quote form ──
(function(){
  var sendTo = <?= json_encode($adsSendTo, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  function fire(key){
    if (sendTo[key] && typeof gtag === 'function') gtag('event', 'conversion', {send_to: sendTo[key]});
  }
  document.addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (href.indexOf('https://wa.me/') === 0) fire('whatsapp');
    else if (href.indexOf('tel:') === 0) fire('call');
  }, true);
  <?php if ($leadSent): ?>fire('form');<?php endif; ?>

})();
</script>
<?php endif; ?>

<script>
// ── Lightbox ─────────────────────────────────────────────
(function(){
  const lb = document.getElementById('lightbox');
  const img = document.getElementById('lightbox-img');
  const counter = document.getElementById('lightbox-counter');
  const items = [...document.querySelectorAll('.lb-trigger')];
  let current = 0;

  function show(i){
    current = (i + items.length) % items.length;
    const full = items[current].dataset.full;
    const alt  = items[current].dataset.alt;
    img.classList.add('loading');
    const tmp = new Image();
    tmp.onload = () => { img.src = full; img.alt = alt; img.classList.remove('loading'); };
    tmp.src = full;
    counter.textContent = (current+1) + ' / ' + items.length;
  }

  function open(i){ show(i); lb.classList.add('open'); document.body.style.overflow='hidden'; }
  function close(){ lb.classList.remove('open'); document.body.style.overflow=''; }

  items.forEach((el,i) => el.addEventListener('click', ()=> open(i)));
  document.getElementById('lightbox-close').addEventListener('click', close);
  document.getElementById('lightbox-prev').addEventListener('click', ()=> show(current-1));
  document.getElementById('lightbox-next').addEventListener('click', ()=> show(current+1));
  lb.addEventListener('click', e=>{ if(e.target===lb) close(); });
  document.addEventListener('keydown', e=>{
    if(!lb.classList.contains('open')) return;
    if(e.key==='Escape') close();
    if(e.key==='ArrowLeft') show(current-1);
    if(e.key==='ArrowRight') show(current+1);
  });
})();

// ── Cursor (mouse-only devices) ──────────────────────────
if(window.matchMedia('(hover:hover) and (pointer:fine)').matches){
  const dot  = document.getElementById('cur-dot');
  const ring = document.getElementById('cur-ring');
  let rx=0, ry=0, mx=0, my=0;
  document.addEventListener('mousemove', e=>{ mx=e.clientX; my=e.clientY; dot.style.left=mx+'px'; dot.style.top=my+'px'; });
  (function loopRing(){
    rx+=(mx-rx)*.12; ry+=(my-ry)*.12;
    ring.style.left=rx+'px'; ring.style.top=ry+'px';
    requestAnimationFrame(loopRing);
  })();
  document.querySelectorAll('a,button').forEach(el=>{
    el.addEventListener('mouseenter',()=>{ dot.style.width='14px'; dot.style.height='14px'; ring.style.width='48px'; ring.style.height='48px'; ring.style.borderColor='rgba(192,192,192,.8)'; });
    el.addEventListener('mouseleave',()=>{ dot.style.width='8px'; dot.style.height='8px'; ring.style.width='32px'; ring.style.height='32px'; ring.style.borderColor='rgba(192,192,192,.5)'; });
  });
}

// ── Hero stagger ─────────────────────────────────────────
(function heroIn(){
  const els = ['.hero-badge','hero h1','.hero p','.hero-bullets','.hero-btns'];
  const nodes = [
    document.querySelector('.hero-badge'),
    document.querySelector('.hero h1'),
    document.querySelector('.hero p'),
    document.querySelector('.hero-bullets'),
    document.querySelector('.hero-btns'),
  ].filter(Boolean);
  nodes.forEach((el,i)=>{
    el.style.transition=`opacity .7s ease ${.15+i*.14}s, transform .7s ease ${.15+i*.14}s`;
    requestAnimationFrame(()=>requestAnimationFrame(()=>{
      el.style.opacity='1'; el.style.transform='translateY(0)';
    }));
  });
})();

// ── Scroll reveals ───────────────────────────────────────
const revealObs = new IntersectionObserver((entries)=>{
  entries.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('visible'); revealObs.unobserve(e.target); } });
},{threshold:.12});
document.querySelectorAll('.stat,.process-card,.why-card,.video-card,.ba-item,.faq-item,.contact-detail,.ns-image-wrap,.ns-body').forEach((el,i)=>{
  el.classList.add('reveal-up');
  el.style.transitionDelay=(i%4)*.08+'s';
  revealObs.observe(el);
});

// ── FAQ accordion ────────────────────────────────────────
document.querySelectorAll('.faq-item').forEach(item=>{
  item.querySelector('.faq-q').addEventListener('click',()=>{
    const isOpen=item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i=>i.classList.remove('open'));
    if(!isOpen) item.classList.add('open');
  });
});

// ── Nav scroll ───────────────────────────────────────────
const nav=document.getElementById('mainNav');
window.addEventListener('scroll',()=>{
  nav.classList.toggle('scrolled',window.scrollY>50);
});

// ── YouTube facade ───────────────────────────────────────
document.querySelectorAll('.yt-facade').forEach(facade=>{
  facade.addEventListener('click',()=>{
    const id=facade.dataset.ytid;
    const title=facade.getAttribute('title')||'';
    const iframe=document.createElement('iframe');
    iframe.src=`https://www.youtube-nocookie.com/embed/${id}?rel=0&autoplay=1`;
    iframe.title=title;
    iframe.allow='accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
    iframe.allowFullscreen=true;
    iframe.referrerPolicy='strict-origin-when-cross-origin';
    iframe.style.cssText='position:absolute;inset:0;width:100%;height:100%;border:0';
    facade.replaceWith(iframe);
  },{once:true});
});
</script>
</body>
</html>
