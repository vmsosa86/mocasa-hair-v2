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
sitemap.xml         # Static sitemap (update lastmod on deploy)
robots.txt          # Crawl rules — blocks admin/storage/includes
includes/           # Shared helpers (auth, storage, mail, images)
storage/            # Runtime JSON (gitignored)
assets/img/         # Logo, hero, OG card, before-after gallery
assets/img/before-after/  # Gallery images (WebP + 640/960/1280w variants)
```

## First deploy checklist

1. Push to GitHub (repo must be **public** for Hostinger Git deploy)
2. Connect Hostinger Git deploy to this repo
3. Visit `/admin.php` → create password → save settings
4. Verify `/storage/` returns 403
5. Set env vars in Hostinger panel (see below)
6. Submit sitemap to Google Search Console → Sitemaps → `mocasahairtransplant.com/sitemap.xml`
7. Add Google Site Verification meta value in admin panel → SEO Settings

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
- Non-surgical treatments section (editable: heading, body, bullet list, image)
- CSRF-protected contact form with spam filters and rate limiting
- Responsive WebP images with automatic variant generation (640/960/1280w)
- Scroll-reveal animations, hero text stagger, custom silver cursor
- Schema.org structured data: MedicalClinic, Organization, WebSite, Service (OfferCatalog), FAQPage
- Full SEO: canonical, OG tags (with width/height), Twitter card, apple-touch-icon, robots meta
- Google Analytics + Facebook Pixel support
- Cloudflare Turnstile bot protection
- Performance: async Google Fonts, hero image preload, lazy+decoded gallery images, explicit img dimensions, Brotli/Gzip, immutable cache headers

## Admin-editable sections

| Section | Fields |
|---|---|
| Site Settings | Name, tagline, phone, address, WhatsApp, emails, social links |
| Hero | Kicker, title, body, bullets, background image |
| Stats Bar | 4 stat value/label pairs |
| Process Steps | Heading, subheading, 3 steps |
| Why Choose Us | Heading, 6 card title/body pairs |
| Non-Surgical Treatments | Subheading, heading, body, bullet list |
| Videos | Heading, subheading, 4 YouTube slots |
| Featured Shots | 3 highlighted before/after photos with title/caption |
| Gallery | Drag-and-drop reorder of all before/after images |
| SEO | Meta title, description, GA ID, Facebook Pixel ID, Google Site Verification |

## Images

- `assets/img/logo-mocasa-metal.png` — 818×713 (trimmed transparent padding)
- `assets/img/hero.webp` — hero background (WebP variants auto-generated at 640/960/1280w)
- `assets/img/mocasa-og-card.png` — 1200×630 OG share card
- `assets/img/consultation-scalp-exam.webp` — non-surgical section (1200×1490, AI-generated)
- `assets/img/before-after/` — gallery images, WebP preferred

© 2026 Mocasa Hair Transplant · Built by Sosa Tech Solutions
