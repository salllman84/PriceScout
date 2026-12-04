# PriceScout

**PriceScout** is a minimalist, search-first price comparison engine for consumer tech and computing products (**PC Components, Laptops, Mobile Phones, Tablets, and Accessories**) across **12 active Pakistani & international online stores**. Visitors search or browse any department and immediately compare sorted PKR prices—with variant/PTA tier separation, live autocomplete, SEO product comparison pages, and direct **Visit Store / Buy** links. Zero accounts, zero login, zero clutter.

---

## Supported Stores (12 Active)

| Store | Region | Native Currency | Scraping Source |
|---|---|---|---|
| **Czone** (`czone`) | Pakistan | PKR | WebX SSR HTML |
| **ZAH Computers** (`zah-computers`) | Pakistan | PKR | JSON-LD `ItemList` |
| **JunaidTech** (`junaidtech`) | Pakistan | PKR | WebX SSR HTML |
| **RB Tech & Games** (`rb-tech-games`) | Pakistan | PKR | Flatsome WooCommerce HTML |
| **Overclockers UK** (`overclockers-uk`) | UK | GBP | JSON-LD `ItemList` |
| **TechArc** (`techarc`) | Pakistan | PKR | WoodMart WooCommerce HTML |
| **EezePC** (`eezepc`) | Pakistan | PKR | WoodMart WooCommerce HTML |
| **XcessoriesHub** (`xcessorieshub`) | Pakistan | PKR | WooCommerce HTML |
| **PriceOye** (`priceoye`) | Pakistan | PKR | SSR HTML (`.productBox`) |
| **Mega.pk** (`mega-pk`) | Pakistan | PKR | SSR HTML (`.lap_thu_box`) |
| **Paklap** (`paklap`) | Pakistan | PKR | Magento 2 HTML (`.product-item`) |
| **Shophive** (`shophive`) | Pakistan | PKR | Magento 2 HTML (`.product-item`) |

> **Multi-Currency Normalization:** Native prices (`original_price` + `currency`) are converted into `normalized_price_pkr` using manually configured rates in `config/currency.php` (`GBP => 350.0`, `PKR => 1.0`). Product cards and SEO product pages show both normalized PKR prices and native GBP values side by side.

---

## Departments & 23 Categories

- **PC Components (`/department/pc-components`):** CPUs, Graphics Cards, RAM, SSDs, Motherboards, Power Supplies, PC Cases, CPU Coolers, Monitors
- **Laptops (`/department/laptops`):** Laptops (with top brand dropdown & CPU/GPU/RAM/SSD variant matching)
- **Mobile Phones (`/department/mobiles`):** Mobile Phones (with top brand dropdown, storage variant splitting & `PTA Approved` / `Non-PTA` / `JV` tier separation)
- **Tablets (`/department/tablets`):** Tablets (with top brand dropdown, storage variant & PTA tier filtering)
- **Accessories (`/department/accessories`):** Keyboards, Mice, Headsets, Mousepads, Controllers, Webcams, Microphones, Speakers, Laptop Accessories, Mobile Accessories, Cables & Hubs

---

## Quick Start (Docker)

```bash
# 1. Start PHP 8.4 and MySQL 8.0 containers
docker compose up -d

# 2. Run database migrations and seed all 12 stores
docker exec pricescout-app php artisan migrate --seed

# 3. Scrape live product listings (automatically runs matching afterward)
docker exec pricescout-app php artisan pricescout:scrape

# (Optional) Scrape a single store by slug or run matching standalone
docker exec pricescout-app php artisan pricescout:scrape --store=priceoye
docker exec pricescout-app php artisan pricescout:match

# 4. Inspect CLI catalog & outbound referral click stats
docker exec -e HOME=/tmp pricescout-app php artisan pricescout:stats

# 6. Create / update internal Super Admin password if needed
docker exec -it pricescout-app php artisan pricescout:reset-admin-password admin@example.com

# 7. Run the PHPUnit test suite
docker exec -e HOME=/tmp pricescout-app php artisan test
```

Open **http://localhost:8000** in your browser once containers are running.

To rebuild Tailwind CSS / JS assets after frontend changes:

```bash
docker run --rm -u $(id -u):$(id -g) -e HOME=/tmp -v "$PWD":/app -w /app node:20-alpine npm run build
```

---

## Daily Automated Scheduler

The background collection pipeline is scheduled in `routes/console.php`:

```php
Schedule::command('pricescout:scrape')
    ->dailyAt('03:00')
    ->withoutOverlapping();
```

- Each store scraper runs inside an isolated `try/catch` boundary (`ScrapeOrchestrator`), filtering out-of-stock cards and logging counts/errors in `scrape_logs` so one failing store never blocks others.
- After scraping finishes, `ProductMatcherService` normalizes titles, extracts canonical `brand`, `model_number`, `variant_key`, `pta_status`, `department`, and unique `slug`, and groups identical store offers together.
- Verify the registered schedule anytime with:

```bash
docker exec pricescout-app php artisan schedule:list
```

---

## Key Routes & Demo URLs

| Route | Description |
|---|---|
| `/` | Hero search with live autocomplete, 1-row cross-department budget strip, 5 parent department showcases (8 cards each), and 12 active stores strip |
| `/department/pc-components` | Department landing page with subcategory bar, budget presets, brand/store/multi-store filters |
| `/department/mobiles` | Mobile Phones page with top brands bar and PTA status filter (`PTA Approved` / `Non-PTA` / `JV`) |
| `/department/laptops` | Laptops page with top brands bar and laptop-tuned PKR budget presets |
| `/deals` | Recent PKR price drops across all 12 stores with 0–100 Deal Quality Scores, All-Time Low tags & multi-store savings fallback |
| `/wholesale` | Factory-direct zero-login B2B wholesale & retail cable catalog (`PS-AB-18W`, `PS-AC-33W`, `PS-CC-65W`, `PS-CL-27W`) with dedicated connector visuals, responsive mobile tier cards, `pricescout_wholesale_bag` multi-SKU cart builder (`/wholesale/bag`), hardened anti-abuse checkout (`checkout_token`, honeypot, 24h unpaid cap) & WhatsApp handoff |
| `/wholesale/bag` | Zero-login multi-SKU mixed carton bag & unified invoice checkout (`1..10` cable SKUs, combined wholesale/retail COD rules, combined WhatsApp message) |
| `/track-order` | Passwordless dispatch & courier lookup by Order Number (`PS-YYYY-XXXX`) + normalized WhatsApp mobile number |
| `/about`, `/privacy`, `/warranty-and-returns` | Public Trust, Zero-Login Privacy (`ip_hash`), and Direct Cable / External Store Warranty policy pages |
| `/compare/{slugA}-vs-{slugB}` | Canonical SEO side-by-side product comparison matrix + sticky localStorage compare tray (`/compare?products=...`) |
| `/guides` | Editorial buying guides (`buying_guides` CMS) with live `[product:slug]` price-card embeds and `Article` JSON-LD |
| `/mobiles/under-50000` | Programmatic SEO budget landing pages (`/{department}/under-{budget}` and `/{department}/{category}/under-{budget}`) |
| `/product/{slug}` | Canonical SEO product comparison page with 30d/90d interactive SVG price history chart, zero-login price drop alerts, algorithmic store `★` reliability badges, Verified Partner & warranty/shipping chips, savings banner, and JSON-LD `AggregateOffer` (with 301 redirect support on merged slugs) |
| `/partner-with-us` | Public login-free B2B merchant partnership pitch & onboarding application (`partner_leads`) |
| `/search?q=headset+under+5000` | Smart natural-language search with cached synonym/typo expansion across departments, budgets, brands, PTA tiers & stores |
| `/api/suggest?q=iphone` | Fast JSON product autocomplete endpoint powering header & hero search bars |
| `/out/{listing}` | Outbound click tracker (`OutboundClickResolver` + `BotClickFilter` writing billable/bot-filtered `outbound_click_events`) supporting `custom_affiliate`, `store_affiliate`, or `utm_referral` |
| `/admin` | Internal session-authenticated Admin platform driven by 3-branch polymorphic RBAC (`super_admin`, `marketer`, `editor`, plus `fulfillment` for direct cable warehouse ops) organized into In-Store vs. Out-Store grouped sidebar navigation & scoped `/admin?scope=...` workspace tabs across a 10-widget Open/Closed registry, `/admin/orders` recoverable State Machine queue with printable B2B invoices & courier CSV export, `/admin/system` DevOps Control Plane, Outbound Webhooks Bus, Live FX Manager, `/admin/catalog-rules`, `/admin/guides` CMS, `/admin/search-intelligence`, `/admin/partners` & `/admin/reports` State Machines, CSV/HTML B2B Billing Statements, active session security controls, and `/admin/audit-logs`; never linked publicly |
| `/partner` | Store-scoped multi-tenant B2B Merchant Self-Service Portal (`MerchantRole`, `EnsureMerchantScoped`) with category win-rate benchmark, CSV/HTML billing statements, fulfillment/warranty profile, and shopper dispute responses |
| `/ops` | Redirects (`302`) to `/admin` |
| `/sitemap.xml` | Dynamic XML sitemap index referencing static/budget pages (`/sitemaps/pages.xml`) and 1,000-URL product chunks (`/sitemaps/products-{page}.xml`) |
| `/robots.txt` | Crawler rules allowing `/`, `/department/`, `/product/`, `/deals` and disallowing `/out/`, `/api/`, `/admin`, `/partner`, `/ops` |

---

## Project Documentation

- [`AGENTS.md`](AGENTS.md) — Scope guardrails and operating rules
- [`docs/REQUIREMENTS.md`](docs/REQUIREMENTS.md) — Functional/non-functional requirements & store list
- [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) — System architecture, DB schema, and multi-currency design
- [`docs/UI_UX.md`](docs/UI_UX.md) — Production header, department browse, autocomplete & SEO page UX spec
- [`docs/DEPLOY.md`](docs/DEPLOY.md) — Free staging deployment guide (Render + Aiven MySQL + GitHub Actions)
- [`docs/PLAN.md`](docs/PLAN.md) — Phase-by-phase development roadmap
