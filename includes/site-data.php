<?php

function mocasaSessionStart(): void
{
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
}

function mocasaRequestMethod(): string
{
  return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function mocasaSendSecurityHeaders(): void
{
  if (headers_sent()) {
    return;
  }

  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('X-Frame-Options: SAMEORIGIN');
  header('Permissions-Policy: camera=(), geolocation=(), microphone=()');

  $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
  if ($https !== '' && $https !== 'off') {
    header('Strict-Transport-Security: max-age=31536000');
  }
}

function mocasaEnvString(string $key): string
{
  $value = getenv($key);
  if ($value === false && isset($_SERVER[$key])) {
    $value = $_SERVER[$key];
  }

  return is_string($value) ? trim($value) : '';
}

function mocasaSiteUrl(string $path = ''): string
{
  static $baseUrl = null;

  if ($baseUrl === null) {
    $configured = mocasaEnvString('MOCASA_SITE_URL');
    $baseUrl = rtrim($configured !== '' ? $configured : 'https://mocasahairtransplant.com', '/');
  }

  if ($path === '') {
    return $baseUrl;
  }

  return $baseUrl . '/' . ltrim($path, '/');
}

function mocasaSameOriginRequest(): bool
{
  $host = $_SERVER['HTTP_HOST'] ?? '';
  if ($host === '') {
    return false;
  }

  $expectedHost = strtolower((string) preg_replace('/:\d+$/', '', $host));
  foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $header) {
    $value = $_SERVER[$header] ?? '';
    if ($value === '') {
      continue;
    }

    $parsedHost = parse_url($value, PHP_URL_HOST);
    if (!is_string($parsedHost) || strtolower($parsedHost) !== $expectedHost) {
      return false;
    }
  }

  return true;
}

function mocasaBaseDir(): string
{
  return dirname(__DIR__);
}

function mocasaLegacyDataDir(): string
{
  return mocasaBaseDir() . '/storage';
}

function mocasaDefaultPrivateDataDir(): string
{
  return dirname(mocasaBaseDir()) . '/mocasa-private';
}

function mocasaNormalizeDirPath(string $dir): string
{
  $dir = trim($dir);
  if ($dir === '') {
    return '';
  }

  if ($dir[0] !== '/') {
    $dir = mocasaBaseDir() . '/' . ltrim($dir, '/');
  }

  return rtrim($dir, '/');
}

function mocasaEnsureDir(string $dir, int $mode = 0755): bool
{
  if (is_dir($dir)) {
    return is_writable($dir);
  }

  return @mkdir($dir, $mode, true) || is_dir($dir);
}

function mocasaMaybeCopyFile(string $from, string $to): void
{
  if (!is_file($from) || is_file($to)) {
    return;
  }

  $targetDir = dirname($to);
  if (!mocasaEnsureDir($targetDir, 0700)) {
    return;
  }

  @copy($from, $to);
}

function mocasaMaybeMigrateLegacyData(string $targetDir): void
{
  $legacyDir = mocasaLegacyDataDir();
  if ($targetDir === $legacyDir || !is_dir($legacyDir)) {
    return;
  }

  foreach (['site-content.json', 'admin-auth.json'] as $filename) {
    mocasaMaybeCopyFile($legacyDir . '/' . $filename, $targetDir . '/' . $filename);
  }
}

function mocasaDataDir(): string
{
  static $resolved = null;

  if ($resolved !== null) {
    return $resolved;
  }

  $legacyDir = mocasaLegacyDataDir();
  $candidates = [];
  $configured = mocasaNormalizeDirPath(mocasaEnvString('MOCASA_DATA_DIR'));
  if ($configured !== '') {
    $candidates[] = $configured;
  }
  $candidates[] = mocasaDefaultPrivateDataDir();

  foreach ($candidates as $candidate) {
    $parent = dirname($candidate);
    if ((is_dir($candidate) && is_writable($candidate)) || (is_dir($parent) && is_writable($parent) && mocasaEnsureDir($candidate, 0700))) {
      $resolved = $candidate;
      @chmod($resolved, 0700);
      break;
    }
  }

  if ($resolved === null) {
    $resolved = $legacyDir;
    mocasaEnsureDir($resolved, 0755);
  }

  mocasaMaybeMigrateLegacyData($resolved);
  return $resolved;
}

function mocasaEnsureDataDir(): void
{
  $dir = mocasaDataDir();
  $mode = $dir === mocasaLegacyDataDir() ? 0755 : 0700;
  mocasaEnsureDir($dir, $mode);
}

function mocasaSiteContentPath(): string
{
  return mocasaDataDir() . '/site-content.json';
}

function mocasaAdminAuthPath(): string
{
  return mocasaDataDir() . '/admin-auth.json';
}

function mocasaRateLimitDir(): string
{
  $dir = mocasaDataDir() . '/ratelimits';
  mocasaEnsureDir($dir, 0700);
  return $dir;
}

function mocasaDefaults(): array
{
  return [
    'site_name' => 'Mocasa Hair Transplant',
    'tagline' => 'Hair & Beard Transplants with Natural Results',
    'whatsapp_number' => '17863380898',
    'whatsapp_prefill' => 'Hi! I’m coming from the Hair Transplant by Mocasa website. I’d like to schedule a free hair transplant consultation in Miami.',
    'phone_display' => '(786) 338-0898',
    'address_line1' => '330 SW 27th Ave STE 506',
    'address_line2' => 'Miami, FL 33135',
    'contact_email' => 'Info@mocasawc.com',
    'email_to' => 'Info@mocasawc.com, vmsosa86@gmail.com',
    'social' => [
      'facebook' => 'https://www.facebook.com/hairtransplantbymocasa',
      'instagram' => 'https://www.instagram.com/hairtransplant_mocasa/',
    ],
    'meta' => [
      'title' => 'Hair & Beard Transplants with Natural Results | Mocasa Hair Transplant Miami',
      'description' => 'Hair and beard transplant consultations in Miami with natural-looking FUE results, curly and Afro hair expertise, and travel packages with hotel support.',
      'og_image' => '/assets/img/mocasa-og-card.png',
      'google_site_verification' => '',
      'google_analytics_id' => '',
      'facebook_pixel_id' => '',
      // Google Ads conversion tracking (account 652-148-5350). Public values, shown in page source.
      'google_ads_id' => 'AW-17043856651',
      'google_ads_labels' => [
        'form' => 'BkciCJ7u_cMdEIu6kr8_',
        'whatsapp' => 'eFvNCJnv_cMdEIu6kr8_',
        'call' => 'B0eSCJzv_cMdEIu6kr8_',
      ],
    ],
    'hero' => [
      'kicker' => 'Miami • FUE • Free Consultation',
      'title' => "Restore Your Hair.\nRestore Your Confidence.",
      'body' => 'Hair and beard transplant consultations in Miami, Florida. Chat with our team on WhatsApp and get answers fast.',
      'image' => '/assets/img/hero.webp',
      'alt' => 'Hair and beard transplant consultation in Miami',
      'bullets' => [
        'Advanced FUE techniques for natural-looking results.',
        'Hair and beard transplant options with a personalized plan.',
        'Travel support available for out-of-town patients.',
      ],
    ],
    'stats' => [
      ['value' => 'FUE',    'label' => 'Advanced Technique'],
      ['value' => 'Hair & Beard', 'label' => 'Restoration Focus'],
      ['value' => '100%',   'label' => 'Personalized Plans'],
      ['value' => 'Free',   'label' => 'Consultations'],
    ],
    'process' => [
      'heading' => 'Your journey to fuller hair',
      'subheading' => 'A simple, honest path from first message to final result.',
      'steps' => [
        [
          'title' => 'Send your photos',
          'body'  => 'Share clear photos on WhatsApp — front, top, sides, and donor area. Our team reviews them quickly.',
        ],
        [
          'title' => 'Free evaluation',
          'body'  => 'We assess donor density, hair loss pattern, and goals, then share a graft estimate and pricing range.',
        ],
        [
          'title' => 'Your transformation',
          'body'  => 'Your FUE procedure is planned with care. Natural growth begins within months, final results within a year.',
        ],
      ],
    ],
    'why_choose' => [
      'heading' => 'Why choose us',
      'items' => [
        [
          'title' => 'Experienced medical team',
          'body' => 'Care guided by an experienced medical team focused on safe planning, natural outcomes, and patient confidence.',
        ],
        [
          'title' => 'All hair types',
          'body' => 'Specialized in all hair types, including curly and Afro-textured hair, with planning tailored to each patient.',
        ],
        [
          'title' => 'Miami location',
          'body' => 'Convenient Miami location about 10 minutes from the airport, making consultations and procedures easier to plan.',
        ],
        [
          'title' => 'Natural hairline design',
          'body' => 'Focused on density, hairlines, and beard restoration that blend naturally with your features.',
        ],
        [
          'title' => 'Large sessions done safely',
          'body' => 'Thousands of grafts can be performed safely in one session when appropriate for the patient and treatment plan.',
        ],
        [
          'title' => 'Travel packages',
          'body' => 'Traveling to Miami? Ask about our packages including hotel and local transportation.',
        ],
      ],
    ],
    'non_surgical' => [
      'heading' => 'Beyond the Transplant',
      'subheading' => 'Complete Hair Restoration',
      'body' => 'Not every patient requires a hair transplant. At Mocasa Wellness Center, we specialize in personalized hair restoration plans tailored to each individual, combining surgical and non-surgical options to achieve the best possible results.',
      'image' => '/assets/img/consultation-scalp-exam.webp',
      'items' => [
        'Advanced non-surgical treatments to strengthen and restore hair',
        'PRP therapy to support natural hair growth',
        'Medical-grade prescriptions when appropriate',
        'Professional hair care products and supplements',
        'Preventative treatments to slow hair loss and maintain results',
      ],
    ],
    'videos' => [
      'heading' => 'See it in action',
      'subheading' => 'Patient testimonials and procedure overviews.',
      'items' => [
        ['title' => 'Patient Testimonial',  'youtube_id' => '', 'caption' => 'Coming soon'],
        ['title' => 'FUE Procedure Overview','youtube_id' => '', 'caption' => 'Coming soon'],
        ['title' => '', 'youtube_id' => '', 'caption' => ''],
        ['title' => '', 'youtube_id' => '', 'caption' => ''],
      ],
    ],
    'featured_shots' => [
      [
        'file' => 'mocasa-hair-transplant-miami-temple-donor-before-01.jpg',
        'title' => 'Paso 1 • Evaluación del área frontal',
        'caption' => 'Revisión de densidad y retroceso en las entradas antes del implante FUE.',
      ],
      [
        'file' => 'mocasa-hairline-loss-miami-before-02.jpg',
        'title' => 'Paso 2 • Diseño de línea frontal',
        'caption' => 'Marcación del patrón a recuperar y planificación de injertos.',
      ],
      [
        'file' => 'mocasa-hair-transplant-results-01.jpg',
        'title' => 'Paso 3 • Resultado en crecimiento',
        'caption' => 'Cobertura y densidad visibles tras el procedimiento de Mocasa Hair Transplant.',
      ],
    ],
  ];
}

function mocasaFaqItems(): array
{
  return [
    [
      'question' => 'How much does a hair transplant cost in Miami?',
      'answer' => 'Pricing depends on graft count, hairline design, donor availability, and whether the case involves scalp or beard restoration. Message us on WhatsApp for a quick estimate range and a personalized plan.',
    ],
    [
      'question' => 'Do you perform beard transplants?',
      'answer' => 'Yes. We evaluate beard density goals, donor availability, and facial design so the result looks natural with your features.',
    ],
    [
      'question' => 'Do you work with curly or Afro-textured hair?',
      'answer' => 'Yes. Curly and Afro-textured hair need careful planning, extraction technique, and design. The consultation reviews that candidacy in detail.',
    ],
    [
      'question' => 'What photos do I need for an online estimate?',
      'answer' => 'Send clear photos of the front, top, right side, left side, and donor area with good lighting, no filters, and a plain background if possible.',
    ],
    [
      'question' => 'Do you offer travel packages for patients coming to Miami?',
      'answer' => 'Yes. Ask about travel support packages that can include hotel coordination and local transportation for out-of-town patients.',
    ],
    [
      'question' => 'Is FUE painful?',
      'answer' => 'Procedures are typically performed with local anesthesia. We explain what to expect before, during, and after treatment so the process is clear.',
    ],
    [
      'question' => 'When will I see results?',
      'answer' => 'Initial growth typically begins around 3–4 months after the procedure. Full density and final results are generally visible between 12–18 months.',
    ],
  ];
}

function mocasaReadJsonFile(string $path): array
{
  if (!is_file($path)) {
    return [];
  }

  $raw = file_get_contents($path);
  if ($raw === false || $raw === '') {
    return [];
  }

  $decoded = json_decode($raw, true);
  return is_array($decoded) ? $decoded : [];
}

function mocasaWriteJsonFile(string $path, array $data): bool
{
  mocasaEnsureDataDir();
  $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
  if ($encoded === false) {
    return false;
  }

  return file_put_contents($path, $encoded . PHP_EOL, LOCK_EX) !== false;
}

function mocasaLoadSiteContent(): array
{
  $defaults = mocasaDefaults();
  $saved = mocasaReadJsonFile(mocasaSiteContentPath());
  $content = array_replace_recursive($defaults, $saved);
  return mocasaApplyContentMigrations($content);
}

function mocasaApplyContentMigrations(array $content): array
{
  // Legacy tagline migration
  $oldTagline = 'Expert Hair Transplants in Miami.';
  $newTagline = 'Hair & Beard Transplants with Natural Results';
  if (($content['tagline'] ?? '') === $oldTagline) {
    $content['tagline'] = $newTagline;
  }

  // Meta migrations
  $oldMetaTitle = 'Mocasa Hair Transplant | Hair Transplant Miami, FL';
  $newMetaTitle = 'Hair & Beard Transplants with Natural Results | Mocasa Hair Transplant Miami';
  if (($content['meta']['title'] ?? '') === $oldMetaTitle) {
    $content['meta']['title'] = $newMetaTitle;
  }

  $oldDescs = [
    'Expert Hair Transplants in Miami. Get a free consultation via WhatsApp. Advanced FUE techniques.',
    'Hair and beard transplant consultations in Miami with natural-looking FUE results, personalized plans, and fast WhatsApp support.',
  ];
  $newDesc = 'Hair and beard transplant consultations in Miami with natural-looking FUE results, curly and Afro hair expertise, and travel packages with hotel support.';
  if (in_array($content['meta']['description'] ?? '', $oldDescs, true)) {
    $content['meta']['description'] = $newDesc;
  }

  if (($content['meta']['og_image'] ?? '') === '/assets/img/logo-mocasa-metal.png') {
    $content['meta']['og_image'] = '/assets/img/mocasa-og-card.png';
  }

  // Hero migrations
  $oldHeroBody = 'Hair transplant consultations in Miami, Florida. Chat with our team on WhatsApp and get answers fast.';
  $newHeroBody = 'Hair and beard transplant consultations in Miami, Florida. Chat with our team on WhatsApp and get answers fast.';
  if (($content['hero']['body'] ?? '') === $oldHeroBody) {
    $content['hero']['body'] = $newHeroBody;
  }

  $legacyHeroBulletsSets = [
    [
      'Advanced FUE techniques for natural-looking results.',
      'Miami area consultations + personalized plan.',
      'Before/after gallery and answers to your questions.',
    ],
    [
      'Advanced FUE techniques for natural-looking results.',
      'Hair and beard transplant options with a personalized plan.',
      'Before/after gallery and answers to your questions.',
    ],
  ];
  $newHeroBullets = [
    'Advanced FUE techniques for natural-looking results.',
    'Hair and beard transplant options with a personalized plan.',
    'Travel support available for out-of-town patients.',
  ];
  if (in_array($content['hero']['bullets'] ?? [], $legacyHeroBulletsSets, true)) {
    $content['hero']['bullets'] = $newHeroBullets;
  }

  // Why-choose migration
  $legacyWhyChoose = [
    [
      [
        'title' => 'Experience',
        'body' => 'Over 20 years helping men and women feel like themselves again with proven results.',
      ],
      [
        'title' => 'Natural hairlines',
        'body' => 'Focused on density and a natural look that blends seamlessly with your existing hair.',
      ],
      [
        'title' => 'Fast consultation',
        'body' => 'Chat on WhatsApp to learn about candidacy, pricing range, and your next steps.',
      ],
    ],
    [
      [
        'title' => 'Experience',
        'body' => 'Over 20 years helping men and women feel like themselves again with proven results.',
      ],
      [
        'title' => 'Natural hair & beard design',
        'body' => 'Focused on density, hairlines, and beard restoration that blend naturally with your features.',
      ],
      [
        'title' => 'Fast consultation',
        'body' => 'Chat on WhatsApp to learn about candidacy, pricing range, and your next steps.',
      ],
    ],
  ];
  $currentWhyChoose = $content['why_choose']['items'] ?? [];
  if (in_array($currentWhyChoose, $legacyWhyChoose, true)) {
    $content['why_choose']['items'] = mocasaDefaults()['why_choose']['items'];
  }

  // Public contact email fallback
  $firstRecipient = mocasaPrimaryEmail((string) ($content['email_to'] ?? ''));
  if (($content['contact_email'] ?? '') === '' && $firstRecipient !== '') {
    $content['contact_email'] = $firstRecipient;
  }

  return $content;
}

function mocasaSaveSiteContent(array $content): bool
{
  return mocasaWriteJsonFile(mocasaSiteContentPath(), $content);
}

function mocasaGalleryOrder(array $content): array
{
  $order = $content['gallery_order'] ?? [];
  return is_array($order) ? array_values(array_filter(array_map('strval', $order))) : [];
}

function mocasaSaveGalleryOrder(array $order): bool
{
  $content = mocasaLoadSiteContent();
  $content['gallery_order'] = array_values(array_filter(array_map('basename', $order)));
  return mocasaSaveSiteContent($content);
}

function mocasaAdminExists(): bool
{
  $auth = mocasaReadJsonFile(mocasaAdminAuthPath());
  return !empty($auth['password_hash']);
}

function mocasaCreateAdmin(string $password): bool
{
  $password = trim($password);
  if (strlen($password) < 12) {
    return false;
  }

  $auth = [
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'created_at' => gmdate('c'),
  ];

  return mocasaWriteJsonFile(mocasaAdminAuthPath(), $auth);
}

function mocasaVerifyAdminPassword(string $password): bool
{
  $auth = mocasaReadJsonFile(mocasaAdminAuthPath());
  $hash = (string) ($auth['password_hash'] ?? '');
  if ($hash === '') {
    return false;
  }

  return password_verify($password, $hash);
}

function mocasaAdminCsrfToken(): string
{
  mocasaSessionStart();
  if (empty($_SESSION['mocasa_admin_csrf'])) {
    $_SESSION['mocasa_admin_csrf'] = bin2hex(random_bytes(32));
  }

  return $_SESSION['mocasa_admin_csrf'];
}

function mocasaAdminAuthenticated(): bool
{
  mocasaSessionStart();
  return !empty($_SESSION['mocasa_admin_authenticated']);
}

function mocasaNormalizeLines(string $value): array
{
  $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
  $clean = [];
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line !== '') {
      $clean[] = mb_substr($line, 0, 160);
    }
  }

  return array_slice($clean, 0, 6);
}

/**
 * Extracts a YouTube video ID from either a full URL or a raw ID.
 * Accepts: youtu.be/ID, youtube.com/watch?v=ID, youtube.com/embed/ID, youtube.com/shorts/ID, raw ID.
 */
function mocasaExtractYoutubeId(string $input): string
{
  $input = trim($input);
  if ($input === '') {
    return '';
  }

  // Raw ID (11 chars, alphanumeric + - _)
  if (preg_match('~^[A-Za-z0-9_-]{11}$~', $input)) {
    return $input;
  }

  // Full URL patterns
  $patterns = [
    '~youtu\.be/([A-Za-z0-9_-]{11})~',
    '~youtube\.com/watch\?v=([A-Za-z0-9_-]{11})~',
    '~youtube\.com/embed/([A-Za-z0-9_-]{11})~',
    '~youtube\.com/shorts/([A-Za-z0-9_-]{11})~',
    '~youtube\.com/v/([A-Za-z0-9_-]{11})~',
  ];
  foreach ($patterns as $pattern) {
    if (preg_match($pattern, $input, $m)) {
      return $m[1];
    }
  }

  return '';
}

function mocasaBeforeAfterDir(): string
{
  return mocasaBaseDir() . '/assets/img/before-after';
}

function mocasaIsGeneratedVariantBasename(string $basename): bool
{
  return (bool) preg_match('/-\d+w\.webp$/i', $basename);
}

function mocasaListBeforeAfterImages(?array $order = null): array
{
  $files = glob(mocasaBeforeAfterDir() . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE);
  $items = [];
  foreach ($files ?: [] as $file) {
    $basename = basename($file);
    if (is_file($file) && !mocasaIsGeneratedVariantBasename($basename)) {
      $items[] = $basename;
    }
  }

  if (!empty($order)) {
    $ordered = array_values(array_intersect($order, $items));
    $rest = array_values(array_diff($items, $ordered));
    return array_merge($ordered, $rest);
  }

  sort($items);
  return $items;
}

function mocasaFeaturedBasenames(array $content): array
{
  $used = [];
  foreach (($content['featured_shots'] ?? []) as $shot) {
    $file = basename((string) ($shot['file'] ?? ''));
    if ($file !== '') {
      $used[] = $file;
    }
  }
  return array_values(array_unique($used));
}

function mocasaSafeFilename(string $name): string
{
  $name = pathinfo($name, PATHINFO_FILENAME);
  $name = strtolower($name);
  $name = preg_replace('/[^a-z0-9]+/', '-', $name) ?? 'upload';
  $name = trim($name, '-');
  return $name !== '' ? $name : 'upload';
}

function mocasaFilesystemPath(string $publicPath): string
{
  $path = parse_url($publicPath, PHP_URL_PATH);
  $clean = ltrim(is_string($path) ? $path : $publicPath, '/');
  return mocasaBaseDir() . '/' . $clean;
}

function mocasaVariantPublicPath(string $publicPath, string $suffix, string $extension = 'webp'): string
{
  $path = parse_url($publicPath, PHP_URL_PATH);
  $path = is_string($path) ? $path : $publicPath;
  $dir = dirname($path);
  $dir = $dir === '/' || $dir === '.' ? '' : $dir;
  $filename = pathinfo($path, PATHINFO_FILENAME);
  return ($dir !== '' ? $dir : '') . '/' . $filename . $suffix . '.' . $extension;
}

function mocasaLoadImageResource(string $path): ?array
{
  $info = @getimagesize($path);
  if ($info === false) {
    return null;
  }

  $type = (int) ($info[2] ?? 0);
  $image = null;
  if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
    $image = @imagecreatefromjpeg($path);
  } elseif ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
    $image = @imagecreatefrompng($path);
  } elseif ($type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
    $image = @imagecreatefromwebp($path);
  }

  if ($image === false || $image === null) {
    return null;
  }

  return [
    'image' => $image,
    'width' => (int) $info[0],
    'height' => (int) $info[1],
    'type' => $type,
  ];
}

function mocasaCreateTransparentCanvas(int $width, int $height)
{
  $canvas = imagecreatetruecolor($width, $height);
  imagealphablending($canvas, false);
  imagesavealpha($canvas, true);
  $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
  imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
  return $canvas;
}

function mocasaResizeImageResource($sourceImage, int $sourceWidth, int $sourceHeight, int $maxWidth, int $maxHeight): array
{
  $ratio = min($maxWidth / max($sourceWidth, 1), $maxHeight / max($sourceHeight, 1), 1);
  $targetWidth = max(1, (int) round($sourceWidth * $ratio));
  $targetHeight = max(1, (int) round($sourceHeight * $ratio));
  $canvas = mocasaCreateTransparentCanvas($targetWidth, $targetHeight);
  imagecopyresampled($canvas, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
  return [$canvas, $targetWidth, $targetHeight];
}

function mocasaNormalizeImageFile(string $path, ?string $extension = null, int $maxWidth = 2400, int $maxHeight = 2400): bool
{
  $loaded = mocasaLoadImageResource($path);
  if ($loaded === null) {
    return false;
  }

  [$resized] = mocasaResizeImageResource($loaded['image'], $loaded['width'], $loaded['height'], $maxWidth, $maxHeight);
  $extension = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));
  $tempPath = $path . '.tmp';
  $saved = false;

  if ($extension === 'jpg' || $extension === 'jpeg') {
    $saved = imagejpeg($resized, $tempPath, 84);
  } elseif ($extension === 'png') {
    $saved = imagepng($resized, $tempPath, 6);
  } elseif ($extension === 'webp' && function_exists('imagewebp')) {
    $saved = imagewebp($resized, $tempPath, 84);
  }

  if (!$saved) {
    @unlink($tempPath);
    return false;
  }

  return @rename($tempPath, $path);
}

function mocasaBuildWebpVariant(string $publicPath, string $suffix, int $maxWidth, int $maxHeight, int $quality = 82): ?string
{
  $sourcePath = mocasaFilesystemPath($publicPath);
  if (!is_file($sourcePath) || !function_exists('imagewebp')) {
    return null;
  }

  $targetPublicPath = mocasaVariantPublicPath($publicPath, $suffix, 'webp');
  $targetPath = mocasaFilesystemPath($targetPublicPath);
  $targetDir = dirname($targetPath);
  if (!mocasaEnsureDir($targetDir, 0755)) {
    return null;
  }

  if (is_file($targetPath) && filemtime($targetPath) >= filemtime($sourcePath)) {
    return $targetPublicPath;
  }

  $loaded = mocasaLoadImageResource($sourcePath);
  if ($loaded === null) {
    return null;
  }

  [$resized] = mocasaResizeImageResource($loaded['image'], $loaded['width'], $loaded['height'], $maxWidth, $maxHeight);
  $saved = imagewebp($resized, $targetPath, $quality);
  return $saved ? $targetPublicPath : null;
}

function mocasaBuildHeroVariants(string $publicPath): array
{
  $variants = [];
  foreach ([640, 960, 1280] as $width) {
    $variant = mocasaBuildWebpVariant($publicPath, '-' . $width . 'w', $width, 1400);
    if ($variant !== null) {
      $variants[$width] = $variant;
    }
  }
  return $variants;
}

function mocasaBuildGalleryVariants(string $publicPath): array
{
  if (mocasaIsGeneratedVariantBasename(basename($publicPath))) {
    return [];
  }

  $variants = [];
  foreach ([480, 960] as $width) {
    $variant = mocasaBuildWebpVariant($publicPath, '-' . $width . 'w', $width, $width);
    if ($variant !== null) {
      $variants[$width] = $variant;
    }
  }
  return $variants;
}

function mocasaImageDimensions(string $publicPath): array
{
  static $cache = [];

  if (isset($cache[$publicPath])) {
    return $cache[$publicPath];
  }

  $path = mocasaFilesystemPath($publicPath);
  $info = @getimagesize($path);
  $cache[$publicPath] = $info !== false ? [(int) $info[0], (int) $info[1]] : [0, 0];
  return $cache[$publicPath];
}

function mocasaUploadImage(array $file, string $relativeDir): array
{
  if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    return ['ok' => false, 'error' => 'Upload failed.'];
  }

  $tmp = (string) ($file['tmp_name'] ?? '');
  $originalName = (string) ($file['name'] ?? 'image');
  $size = (int) ($file['size'] ?? 0);
  if ($size <= 0 || $size > 5 * 1024 * 1024) {
    return ['ok' => false, 'error' => 'Image must be 5 MB or smaller.'];
  }

  $imageInfo = @getimagesize($tmp);
  if ($imageInfo === false) {
    return ['ok' => false, 'error' => 'Only valid image files are allowed.'];
  }

  $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
  if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
    return ['ok' => false, 'error' => 'Allowed formats: jpg, jpeg, png, webp.'];
  }

  $targetDir = mocasaBaseDir() . '/' . trim($relativeDir, '/');
  if (!mocasaEnsureDir($targetDir, 0755)) {
    return ['ok' => false, 'error' => 'Upload directory is not writable.'];
  }

  $filename = mocasaSafeFilename($originalName) . '-' . date('Ymd-His') . '.' . $extension;
  $targetPath = $targetDir . '/' . $filename;
  if (!move_uploaded_file($tmp, $targetPath)) {
    return ['ok' => false, 'error' => 'Could not save the uploaded image.'];
  }

  mocasaNormalizeImageFile($targetPath, $extension);

  return [
    'ok' => true,
    'path' => '/' . trim($relativeDir, '/') . '/' . $filename,
    'basename' => $filename,
  ];
}

function mocasaDeleteBeforeAfterImage(string $basename): bool
{
  if (!preg_match('/^[A-Za-z0-9._-]+\.(jpg|jpeg|png|webp)$/i', $basename)) {
    return false;
  }

  $path = mocasaBeforeAfterDir() . '/' . $basename;
  $deleted = is_file($path) ? unlink($path) : false;
  $publicPath = '/assets/img/before-after/' . $basename;
  foreach ([480, 960] as $width) {
    $variantPath = mocasaFilesystemPath(mocasaVariantPublicPath($publicPath, '-' . $width . 'w', 'webp'));
    if (is_file($variantPath)) {
      @unlink($variantPath);
    }
  }

  return $deleted;
}

function mocasaClientIp(): string
{
  $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
  return $ip !== '' ? $ip : 'unknown';
}

function mocasaRateLimitFile(string $bucket): string
{
  return mocasaRateLimitDir() . '/' . sha1($bucket) . '.json';
}

function mocasaRateLimitStatus(string $bucket, int $windowSeconds, int $maxInWindow): array
{
  $file = mocasaRateLimitFile($bucket);
  $now = time();
  $hits = [];

  if (is_file($file)) {
    $decoded = mocasaReadJsonFile($file);
    $hits = array_values(array_filter(array_map('intval', $decoded['hits'] ?? []), fn($t) => ($now - $t) < $windowSeconds));
  }

  $retryAfter = 0;
  if (!empty($hits) && count($hits) >= $maxInWindow) {
    $retryAfter = max(1, $windowSeconds - ($now - min($hits)));
  }

  return [
    'hits' => $hits,
    'allowed' => count($hits) < $maxInWindow,
    'retry_after' => $retryAfter,
  ];
}

function mocasaRateLimitHit(string $bucket, int $windowSeconds, int $maxInWindow): array
{
  $status = mocasaRateLimitStatus($bucket, $windowSeconds, $maxInWindow);
  if (!$status['allowed']) {
    return $status;
  }

  $status['hits'][] = time();
  mocasaWriteJsonFile(mocasaRateLimitFile($bucket), ['hits' => $status['hits']]);
  $status['allowed'] = count($status['hits']) < $maxInWindow;
  return $status;
}

function mocasaRateLimitReset(string $bucket): void
{
  $file = mocasaRateLimitFile($bucket);
  if (is_file($file)) {
    @unlink($file);
  }
}

function mocasaEmailList(string $value): array
{
  $raw = preg_split('/[;,]+/', $value) ?: [];
  $emails = [];
  foreach ($raw as $candidate) {
    $candidate = trim($candidate);
    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
      $emails[] = strtolower($candidate);
    }
  }

  return array_values(array_unique($emails));
}

function mocasaPrimaryEmail(string $value): string
{
  $emails = mocasaEmailList($value);
  return $emails[0] ?? '';
}

function mocasaMailFromAddress(): string
{
  $configured = mocasaEnvString('MOCASA_MAIL_FROM');
  if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
    return $configured;
  }

  return 'noreply@hairtransplantbymocasa.com';
}

function mocasaSmtpConfig(): ?array
{
  $host = mocasaEnvString('MOCASA_SMTP_HOST');
  if ($host === '') {
    return null;
  }

  $encryption = strtolower(mocasaEnvString('MOCASA_SMTP_ENCRYPTION'));
  if (!in_array($encryption, ['', 'tls', 'ssl'], true)) {
    $encryption = '';
  }

  $port = (int) mocasaEnvString('MOCASA_SMTP_PORT');
  if ($port <= 0) {
    $port = $encryption === 'ssl' ? 465 : 587;
  }

  return [
    'host' => $host,
    'port' => $port,
    'encryption' => $encryption,
    'username' => mocasaEnvString('MOCASA_SMTP_USER'),
    'password' => mocasaEnvString('MOCASA_SMTP_PASS'),
    'from' => mocasaMailFromAddress(),
  ];
}

function mocasaSmtpRead($stream, array $acceptedCodes): bool
{
  $response = '';
  while (($line = fgets($stream, 515)) !== false) {
    $response .= $line;
    if (strlen($line) < 4 || $line[3] !== '-') {
      break;
    }
  }

  if ($response === '') {
    return false;
  }

  $code = (int) substr($response, 0, 3);
  return in_array($code, $acceptedCodes, true);
}

function mocasaSmtpCommand($stream, string $command, array $acceptedCodes): bool
{
  if (fwrite($stream, $command . "\r\n") === false) {
    return false;
  }

  return mocasaSmtpRead($stream, $acceptedCodes);
}

function mocasaSendViaSmtp(array $config, array $recipients, string $subject, string $body): bool
{
  $transport = $config['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
  $stream = @stream_socket_client(
    $transport . $config['host'] . ':' . $config['port'],
    $errno,
    $errstr,
    10,
    STREAM_CLIENT_CONNECT
  );

  if ($stream === false) {
    return false;
  }

  stream_set_timeout($stream, 10);
  $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';

  if (!mocasaSmtpRead($stream, [220])) {
    fclose($stream);
    return false;
  }
  if (!mocasaSmtpCommand($stream, 'EHLO ' . $ehloHost, [250])) {
    fclose($stream);
    return false;
  }

  if ($config['encryption'] === 'tls') {
    if (!mocasaSmtpCommand($stream, 'STARTTLS', [220])) {
      fclose($stream);
      return false;
    }
    $cryptoEnabled = @stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
    if ($cryptoEnabled !== true) {
      fclose($stream);
      return false;
    }
    if (!mocasaSmtpCommand($stream, 'EHLO ' . $ehloHost, [250])) {
      fclose($stream);
      return false;
    }
  }

  if ($config['username'] !== '') {
    if (!mocasaSmtpCommand($stream, 'AUTH LOGIN', [334])) {
      fclose($stream);
      return false;
    }
    if (!mocasaSmtpCommand($stream, base64_encode($config['username']), [334])) {
      fclose($stream);
      return false;
    }
    if (!mocasaSmtpCommand($stream, base64_encode($config['password']), [235])) {
      fclose($stream);
      return false;
    }
  }

  if (!mocasaSmtpCommand($stream, 'MAIL FROM:<' . $config['from'] . '>', [250])) {
    fclose($stream);
    return false;
  }
  foreach ($recipients as $recipient) {
    if (!mocasaSmtpCommand($stream, 'RCPT TO:<' . $recipient . '>', [250, 251])) {
      fclose($stream);
      return false;
    }
  }
  if (!mocasaSmtpCommand($stream, 'DATA', [354])) {
    fclose($stream);
    return false;
  }

  $headers = [
    'Date: ' . date('r'),
    'From: ' . $config['from'],
    'To: ' . implode(', ', $recipients),
    'Subject: ' . $subject,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
  ];
  $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
  $payload = preg_replace('/(?m)^\./', '..', $payload) ?? $payload;
  if (fwrite($stream, $payload . "\r\n.\r\n") === false || !mocasaSmtpRead($stream, [250])) {
    fclose($stream);
    return false;
  }

  mocasaSmtpCommand($stream, 'QUIT', [221]);
  fclose($stream);
  return true;
}

function mocasaSendLeadEmail(array $content, string $subject, string $body): bool
{
  $recipients = mocasaEmailList((string) ($content['email_to'] ?? ''));
  if (empty($recipients)) {
    return false;
  }

  $smtp = mocasaSmtpConfig();
  if ($smtp !== null) {
    return mocasaSendViaSmtp($smtp, $recipients, $subject, $body);
  }

  $from = mocasaMailFromAddress();
  $headers = [];
  $headers[] = 'From: ' . $from;
  $headers[] = 'Reply-To: ' . $from;
  $headers[] = 'Content-Type: text/plain; charset=UTF-8';

  return mail(implode(', ', $recipients), $subject, $body, implode("\r\n", $headers));
}

function mocasaTurnstileSiteKey(): string
{
  return mocasaEnvString('MOCASA_TURNSTILE_SITE_KEY');
}

function mocasaTurnstileEnabled(): bool
{
  return mocasaTurnstileSiteKey() !== '' && mocasaEnvString('MOCASA_TURNSTILE_SECRET_KEY') !== '';
}

function mocasaVerifyTurnstile(string $token): bool
{
  if (!mocasaTurnstileEnabled()) {
    return true;
  }

  $secret = mocasaEnvString('MOCASA_TURNSTILE_SECRET_KEY');
  if ($token === '' || $secret === '') {
    return false;
  }

  $payload = http_build_query([
    'secret' => $secret,
    'response' => $token,
    'remoteip' => mocasaClientIp(),
  ]);

  $raw = false;
  if (function_exists('curl_init')) {
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => $payload,
      CURLOPT_TIMEOUT => 10,
      CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
  }

  if ($raw === false) {
    $context = stream_context_create([
      'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $payload,
        'timeout' => 10,
      ],
    ]);
    $raw = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
  }

  if ($raw === false) {
    return false;
  }

  $decoded = json_decode($raw, true);
  return is_array($decoded) && !empty($decoded['success']);
}

function mocasaSanitizeSiteContent(array $post, array $existing): array
{
  $content = $existing;

  $content['site_name'] = mb_substr(trim((string) ($post['site_name'] ?? $content['site_name'])), 0, 120);
  $content['tagline'] = mb_substr(trim((string) ($post['tagline'] ?? $content['tagline'])), 0, 160);
  $content['whatsapp_number'] = preg_replace('/\D+/', '', (string) ($post['whatsapp_number'] ?? $content['whatsapp_number']));
  $content['whatsapp_prefill'] = mb_substr(trim((string) ($post['whatsapp_prefill'] ?? $content['whatsapp_prefill'])), 0, 500);
  $content['phone_display'] = mb_substr(trim((string) ($post['phone_display'] ?? $content['phone_display'])), 0, 40);
  $content['address_line1'] = mb_substr(trim((string) ($post['address_line1'] ?? $content['address_line1'])), 0, 120);
  $content['address_line2'] = mb_substr(trim((string) ($post['address_line2'] ?? $content['address_line2'])), 0, 120);

  $contactEmail = trim((string) ($post['contact_email'] ?? $content['contact_email']));
  $content['contact_email'] = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) ? $contactEmail : $content['contact_email'];

  $recipients = mocasaEmailList((string) ($post['email_to'] ?? $content['email_to']));
  if (!empty($recipients)) {
    $content['email_to'] = implode(', ', $recipients);
  }

  $content['social']['facebook'] = mb_substr(trim((string) ($post['social_facebook'] ?? $content['social']['facebook'])), 0, 250);
  $content['social']['instagram'] = mb_substr(trim((string) ($post['social_instagram'] ?? $content['social']['instagram'])), 0, 250);

  $content['meta']['title'] = mb_substr(trim((string) ($post['meta_title'] ?? $content['meta']['title'])), 0, 150);
  $content['meta']['description'] = mb_substr(trim((string) ($post['meta_description'] ?? $content['meta']['description'])), 0, 300);
  $content['meta']['google_site_verification'] = mb_substr(trim((string) ($post['google_site_verification'] ?? $content['meta']['google_site_verification'])), 0, 200);
  $content['meta']['google_analytics_id'] = strtoupper(mb_substr(trim((string) ($post['google_analytics_id'] ?? $content['meta']['google_analytics_id'])), 0, 30));
  $content['meta']['facebook_pixel_id'] = preg_replace('/\D+/', '', (string) ($post['facebook_pixel_id'] ?? $content['meta']['facebook_pixel_id']));

  $content['hero']['kicker'] = mb_substr(trim((string) ($post['hero_kicker'] ?? $content['hero']['kicker'])), 0, 120);
  $content['hero']['title'] = mb_substr(trim((string) ($post['hero_title'] ?? $content['hero']['title'])), 0, 200);
  $content['hero']['body'] = mb_substr(trim((string) ($post['hero_body'] ?? $content['hero']['body'])), 0, 400);
  $content['hero']['alt'] = mb_substr(trim((string) ($post['hero_alt'] ?? $content['hero']['alt'])), 0, 160);
  $content['hero']['bullets'] = mocasaNormalizeLines((string) ($post['hero_bullets'] ?? implode("\n", $content['hero']['bullets'] ?? [])));

  // Stats (4 editable items)
  $stats = [];
  for ($i = 0; $i < 4; $i++) {
    $stats[] = [
      'value' => mb_substr(trim((string) ($post["stat_value_{$i}"] ?? ($content['stats'][$i]['value'] ?? ''))), 0, 30),
      'label' => mb_substr(trim((string) ($post["stat_label_{$i}"] ?? ($content['stats'][$i]['label'] ?? ''))), 0, 60),
    ];
  }
  $content['stats'] = $stats;

  // Process (heading + 3 steps)
  $content['process']['heading'] = mb_substr(trim((string) ($post['process_heading'] ?? ($content['process']['heading'] ?? ''))), 0, 120);
  $content['process']['subheading'] = mb_substr(trim((string) ($post['process_subheading'] ?? ($content['process']['subheading'] ?? ''))), 0, 200);
  $processSteps = [];
  for ($i = 0; $i < 3; $i++) {
    $processSteps[] = [
      'title' => mb_substr(trim((string) ($post["process_title_{$i}"] ?? ($content['process']['steps'][$i]['title'] ?? ''))), 0, 120),
      'body'  => mb_substr(trim((string) ($post["process_body_{$i}"] ?? ($content['process']['steps'][$i]['body'] ?? ''))), 0, 320),
    ];
  }
  $content['process']['steps'] = $processSteps;

  // Why-choose (heading + 6 items)
  $content['why_choose']['heading'] = mb_substr(trim((string) ($post['why_choose_heading'] ?? $content['why_choose']['heading'])), 0, 120);
  $whyChooseItems = [];
  for ($i = 0; $i < 6; $i++) {
    $whyChooseItems[] = [
      'title' => mb_substr(trim((string) ($post["why_choose_title_{$i}"] ?? ($content['why_choose']['items'][$i]['title'] ?? ''))), 0, 120),
      'body' => mb_substr(trim((string) ($post["why_choose_body_{$i}"] ?? ($content['why_choose']['items'][$i]['body'] ?? ''))), 0, 260),
    ];
  }
  $content['why_choose']['items'] = $whyChooseItems;

  // Videos (heading + subheading + 4 slots)
  $content['videos']['heading'] = mb_substr(trim((string) ($post['videos_heading'] ?? ($content['videos']['heading'] ?? ''))), 0, 120);
  $content['videos']['subheading'] = mb_substr(trim((string) ($post['videos_subheading'] ?? ($content['videos']['subheading'] ?? ''))), 0, 200);
  $videoItems = [];
  for ($i = 0; $i < 4; $i++) {
    $rawInput = (string) ($post["video_url_{$i}"] ?? '');
    $existingId = (string) ($content['videos']['items'][$i]['youtube_id'] ?? '');
    $extractedId = $rawInput !== '' ? mocasaExtractYoutubeId($rawInput) : $existingId;
    $videoItems[] = [
      'title' => mb_substr(trim((string) ($post["video_title_{$i}"] ?? ($content['videos']['items'][$i]['title'] ?? ''))), 0, 120),
      'youtube_id' => $extractedId,
      'caption' => mb_substr(trim((string) ($post["video_caption_{$i}"] ?? ($content['videos']['items'][$i]['caption'] ?? ''))), 0, 200),
    ];
  }
  $content['videos']['items'] = $videoItems;

  // Featured shots
  $existingFiles = mocasaListBeforeAfterImages();
  $featuredShots = [];
  for ($i = 0; $i < 3; $i++) {
    $selected = basename((string) ($post["featured_file_{$i}"] ?? ''));
    if ($selected !== '' && !in_array($selected, $existingFiles, true)) {
      $selected = '';
    }
    $featuredShots[] = [
      'file' => $selected !== '' ? $selected : ($content['featured_shots'][$i]['file'] ?? ''),
      'title' => mb_substr(trim((string) ($post["featured_title_{$i}"] ?? ($content['featured_shots'][$i]['title'] ?? ''))), 0, 120),
      'caption' => mb_substr(trim((string) ($post["featured_caption_{$i}"] ?? ($content['featured_shots'][$i]['caption'] ?? ''))), 0, 220),
    ];
  }
  $content['featured_shots'] = $featuredShots;

  // Non-surgical section
  $content['non_surgical']['heading']    = mb_substr(trim((string) ($post['non_surgical_heading']    ?? ($content['non_surgical']['heading']    ?? ''))), 0, 120);
  $content['non_surgical']['subheading'] = mb_substr(trim((string) ($post['non_surgical_subheading'] ?? ($content['non_surgical']['subheading'] ?? ''))), 0, 200);
  $content['non_surgical']['body']       = mb_substr(trim((string) ($post['non_surgical_body']       ?? ($content['non_surgical']['body']       ?? ''))), 0, 600);
  $content['non_surgical']['items']      = mocasaNormalizeLines((string) ($post['non_surgical_items'] ?? implode("\n", $content['non_surgical']['items'] ?? [])));

  return $content;
}

function mocasaGalleryImageAlt(string $basename): string
{
  $stem = strtolower((string) pathinfo($basename, PATHINFO_FILENAME));
  $stem = preg_replace('/^mocasa-/', '', $stem) ?? $stem;
  $stem = preg_replace('/\b(before|after)\b/', '', $stem) ?? $stem;
  $stem = preg_replace('/\b0*[0-9]+\b/', '', $stem) ?? $stem;
  $stem = trim((string) preg_replace('/[-_]+/', ' ', $stem));

  if ($stem === '') {
    return 'Hair transplant result in Miami';
  }

  $label = ucwords($stem);
  $label = str_replace('Fue', 'FUE', $label);
  return $label . ' hair transplant result in Miami';
}
