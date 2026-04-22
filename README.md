# Mocasa Hair Transplant — Landing Page v2

Premium landing page for **Mocasa Hair Transplant Miami** with silver/chrome design, PHP admin panel, CSRF-hardened contact form, Cloudflare Turnstile, and SMTP delivery.

**Live:** https://mocasahairtransplant.com  
**Stack:** PHP 8+, file-based JSON storage, no database  
**Hosting:** Hostinger (Git-connected)

## Local dev

```bash
php -S localhost:8081
# open http://localhost:8081
# admin: http://localhost:8081/admin.php
```

## Structure

```
index.php           # Public landing page
admin.php           # Content management panel
privacy.php         # Privacy policy
includes/           # Shared helpers (auth, storage, mail, images)
storage/            # Runtime JSON (gitignored)
assets/img/         # Logo, hero, OG card, before-after gallery
```

## First deploy checklist

1. Push to GitHub
2. Connect Hostinger Git deploy to this repo
3. Visit `/admin.php` → create password → save settings
4. Verify `/storage/` returns 403
5. Set env vars in Hostinger panel (see below)

## Env vars (set in Hostinger)

| Variable | Purpose |
|---|---|
| `MOCASA_SITE_URL` | Public site URL |
| `MOCASA_DATA_DIR` | Private data directory path |
| `MOCASA_MAIL_FROM` | From address for lead emails |
| `MOCASA_SMTP_HOST` | SMTP server host |
| `MOCASA_SMTP_PORT` | SMTP port (587 TLS / 465 SSL) |
| `MOCASA_SMTP_ENCRYPTION` | `tls` or `ssl` |
| `MOCASA_SMTP_USER` | SMTP username |
| `MOCASA_SMTP_PASS` | SMTP password |
| `MOCASA_TURNSTILE_SITE_KEY` | Cloudflare Turnstile site key |
| `MOCASA_TURNSTILE_SECRET_KEY` | Cloudflare Turnstile secret key |

## Features

- Silver/chrome dark design with Cormorant Garamond + Inter fonts
- PHP admin panel — edit all content, upload images, manage gallery
- Before/after gallery with drag-and-drop reordering and lightbox viewer
- CSRF-protected contact form with spam filters and rate limiting
- Responsive WebP images with automatic variant generation (640/960/1280w)
- Scroll-reveal animations, hero text stagger, custom silver cursor
- Schema.org structured data (MedicalClinic, FAQPage, WebSite)
- Google Analytics + Facebook Pixel support
- Cloudflare Turnstile bot protection

© 2026 Mocasa Hair Transplant · Built by Sosa Tech Solutions
