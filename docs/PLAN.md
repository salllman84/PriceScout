# Development Plan — PriceScout

## Current Status

| Field | Value |
|-------|-------|
| **Active Phase** | Phase 18 (Final Pre-Freeze Launch Polish) — `Fulfillment Ops` Users, Cost Snapshots, Multi-SKU Wholesale Bag, Trust Pages & Branded Error Views |
| **Status** | ✅ Complete (Pre-Defense Freeze Ready) |
| **Last Updated** | 2026-12-04 |
| **Next Step** | Railway auto-deploy runs `unit_cost_snapshot_pkr` migration & backfill cleanly; platform ready for FYP freeze & live demo |

---

## Phase 0: Documentation & Planning
> _Deliverables: Project docs, requirements, architecture, UI/UX spec, and this plan._

- [x] Read and analyze the FYP proposal
- [x] Create `AGENTS.md` (persistent operating rules & scope guardrails)
- [x] Create `docs/REQUIREMENTS.md` (functional & non-functional requirements)
- [x] Create `docs/ARCHITECTURE.md` (system architecture, DB schema, scraper design)
- [x] Create `docs/UI_UX.md` (design philosophy, pages, components, responsiveness)
- [x] Create `docs/PLAN.md` (this file)
- [x] Scrapeability testing of 9 candidate stores
- [x] Finalize store selection (5 stores: 4 Pakistani + 1 international)
- [x] Update `docs/REQUIREMENTS.md` with finalized stores and multi-currency support
- [x] Update `docs/ARCHITECTURE.md` with multi-currency normalization design
- [x] User review and approval of all documentation

---

## Phase 1: Project Setup & Database Schema
> _Deliverables: Laravel project scaffolded, MySQL database with migrations, seed data for stores._

- [x] Initialize Laravel project with PHP 8.x
- [x] Install and configure dependencies (Tailwind CSS, Guzzle, Symfony DomCrawler)
- [x] Configure MySQL database connection
- [x] Create migration: `stores` table
- [x] Create migration: `products` table
- [x] Create migration: `store_listings` table
- [x] Create migration: `scrape_logs` table
- [x] Add database indexes for search and price sorting performance
- [x] Create Eloquent models with relationships (`Store`, `Product`, `StoreListing`, `ScrapeLog`)
- [x] Seed `stores` table with the finalized 4–6 target stores
- [x] Verify: Run migrations, confirm all tables and indexes exist
- [x] Verify: Test model relationships with tinker

---

## Phase 2: Store Scrapers & Scheduler
> _Deliverables: One working scraper per store, daily scheduler, scrape logging._

- [x] Finalize target store list (inspect page structures, confirm scrapability)
- [x] Create `StoreScraper` interface/contract
- [x] Create `BaseScraper` abstract class (HTTP client, delay, logging helpers)
- [x] Implement scraper for Store 1 (`CzoneScraper`)
- [x] Implement scraper for Store 2 (`ZahComputersScraper`)
- [x] Implement scraper for Store 3 (`JunaidTechScraper`)
- [x] Implement scraper for Store 4 (`RbTechScraper`)
- [x] Implement scraper for Store 5 (`OverclockersUkScraper`)
- [x] Create `ScraperOrchestrator` service (runs all active scrapers with fault isolation)
- [x] Create `ScrapeStores` Artisan command (`pricescout:scrape {--store=}`)
- [x] Configure Laravel scheduler to run the command daily
- [x] Implement scrape logging to `scrape_logs` table
- [x] Verify: Run each scraper individually and confirm data is saved correctly
- [x] Verify: Run the orchestrator and confirm one scraper failing does not block others
- [x] Verify: Check `scrape_logs` entries for accuracy

---

## Phase 3: Product Matching Logic
> _Deliverables: Title normalization, brand/model extraction, product grouping._

- [x] Build title normalization utility (lowercase, remove special chars, standardize spacing)
- [x] Build brand extraction logic (known brand list + heuristic matching)
- [x] Build model number extraction logic (regex patterns for common formats)
- [x] Create `ProductMatcherService`
- [x] Implement matching workflow: normalize → extract brand/model → find or create canonical product → link `store_listings.product_id`
- [x] Handle unmatched listings (display individually, never hide)
- [x] Integrate matching into the scraping pipeline (run after each scrape)
- [x] Verify: Test with real scraped data from at least 2 stores
- [x] Verify: Confirm identical products from different stores are grouped correctly
- [x] Verify: Confirm unmatched listings are still visible and not lost

---

## Phase 4: Search & Comparison UI
> _Deliverables: Home page, search results page, sort toggle, lowest-price badge, Visit Store buttons._

- [x] Create home page layout (centered search bar, tagline, minimal design)
- [x] Implement search controller and route
- [x] Build search query logic (tokenized keyword search across products & active listings)
- [x] Create search results / comparison view (Blade template)
- [x] Build product comparison card component
- [x] Implement store listing rows within cards (sorted by price)
- [x] Add lowest-price badge/highlight on cheapest store row
- [x] Add Visit Store / Buy button (opens in new tab)
- [x] Implement sort toggle (Low → High / High → Low)
- [x] Build empty state view (no results found)
- [x] Build error state view (graceful fallback)
- [x] Apply Tailwind CSS responsive styles (mobile-first)
- [x] Verify: Search returns correct, relevant results
- [x] Verify: Prices are sorted correctly in both directions
- [x] Verify: Lowest price badge appears on the correct listing
- [x] Verify: Visit Store buttons link to the correct product pages
- [x] Verify: UI is fully responsive on mobile, tablet, and desktop

---

## Phase 5: Testing & Polish
> _Deliverables: End-to-end tested, polished, deployment-ready application._

- [x] End-to-end test: full scrape → match → search → compare flow
- [x] Test search accuracy with various keyword queries
- [x] Test sort toggle behavior
- [x] Test all Visit Store / Buy links for correctness (no broken links)
- [x] Test mobile responsiveness across screen sizes
- [x] Test scraper fault isolation (simulate one store being down)
- [x] Performance check: search results load within 2 seconds
- [x] Fix any UI/UX issues found during testing
- [x] Clean up code, add comments, remove debugging artifacts
- [x] Final review of all documentation for accuracy
- [x] Prepare for deployment / final presentation (`README.md`)

---

## Phase 6A: Catalog & Store Expansion
> _Deliverables: 8 active stores (7 Pakistani + 1 UK), category schema, paginated multi-category scrapers, and expanded matching._

- [x] Test scrapeability of 5 candidate Pakistani tech stores (`eezepc.com`, `techarc.pk`, `pakbyte.pk`, `xcessorieshub.com`, `xtremehardware.pk`)
- [x] Select and seed 3 new scrape-friendly stores (`TechArc`, `EezePC`, `XcessoriesHub`) in `StoreSeeder` and `docs/REQUIREMENTS.md`
- [x] Add indexed `category` column to `products` and `store_listings` via migration and sync `docs/ARCHITECTURE.md`
- [x] Upgrade all 5 existing scrapers + add 3 new scrapers with expanded accessory categories and pagination
- [x] Update `ProductMatcherService` brand dictionary, spec-token filtering, and category propagation
- [x] Re-run full 8-store scrape (`pricescout:scrape`) and matching (`pricescout:match`)
- [x] Verify store/category counts, multi-store product groupings, and full PHPUnit suite

---

## Phase 6B: Budget Search, Rich Homepage & Polished 404/Empty UI
> _Deliverables: Budget/category filtering, rich home page category/store showcase, and polished 404/empty views._

- [x] Add `SearchQueryParser` for natural-language budget & singular/plural category detection
- [x] Add budget (`min_price`, `max_price`), `category`, `brand`, `store`, `multi_store`, and `stores_desc` sort filters + removable active filter chips on `/search`
- [x] Enhance home page with live catalog stats, 9-category grid, Shop by Budget cards, Top Multi-Store Comparisons, and 8-store strip
- [x] Polish no-results empty state (context-aware budget/filter recovery) and create custom `errors/404.blade.php`
- [x] Add PHPUnit tests and verify all Phase 6B features end-to-end (`21 passed`, live HTTP verified)

---

## Phase 7A: Multi-Department Expansion & Variant/PTA Matching
> _Deliverables: 12 active stores across 5 departments & 23 categories, Magento/PriceOye/Mega.pk/Shophive scrapers, out-of-stock filtering, `variant_key`/`pta_status`/`slug` schema & matching._

- [x] Verify clean Git v1.0 checkpoint (`47031e5` on `master`) and `.gitignore` exclusions
- [x] Implement 2-level category taxonomy (`department` + 23 `items`) in `config/categories.php` and add `department`, `variant_key`, `pta_status`, and unique `slug` migration
- [x] Probe candidate stores (`PriceOye`, `Mega.pk`, `Paklap`, `Shophive`, `Techroid`, `Tejar.pk`) and select + seed 4 new scrape-friendly stores (12 active stores total)
- [x] Update `BaseStoreScraper` (Magento 2 card parser, out-of-stock filtering, 0.35–0.60s polite delay), create 4 new scrapers, and expand existing 8 scrapers across PC components, laptops, mobiles, tablets, and accessories
- [x] Register new scrapers and sync `department` in `ScrapeOrchestrator`
- [x] Upgrade `ProductMatcherService` with expanded brand aliases, CPU/GPU/laptop/mobile/tablet patterns, `variant_key`, `pta_status`, and unique `slug` generation
- [x] Execute full live scrape + match across all 12 stores (`7,402` active listings, `5,916` canonical products, `757` multi-store comparisons across all 5 departments)
- [x] Add PHPUnit tests for 12-store pipeline, PTA/storage/VRAM/wattage/laptop variant separation, and unique slugs (`24 passed, 172 assertions`)
- [x] Sync `AGENTS.md`, `docs/REQUIREMENTS.md`, `docs/ARCHITECTURE.md`, and `docs/PLAN.md`

---

## Phase 7B: Production Header, Department Pages, Autocomplete & SEO Product Pages
> _Deliverables: Sticky 5-department header & dropdowns, redesigned multi-department homepage, `/department/{slug}`, `/product/{slug}` + JSON-LD, `/out/{listing}` tracking, `/api/suggest` live autocomplete._

- [x] Implement sticky 5-department header (`layouts/app.blade.php`) with hover/mobile dropdowns (`CatalogNavigationService` + `AppServiceProvider` view composer) and inner-page compact search
- [x] Redesign `/` (`home.blade.php`) with autocomplete hero search, 5-item cross-department budget strip, 5 parent department showcases (`8` cards each via `<x-showcase-card>`), and 12 active stores strip
- [x] Build dedicated `/department/{department}` pages (`DepartmentController` + `department.blade.php`) with Subcategory/Brand bars, department budget presets, PTA status filters (`mobiles`/`tablets`), 15/page pagination, and 404 handling
- [x] Add `outbound_clicks` migration, `/out/{listing}` click-tracking redirect (`OutboundClickController`), dedicated `/product/{slug}` SEO pages (`ProductController` + `product.blade.php` with schema.org `Product`/`AggregateOffer` JSON-LD), and upgraded `<x-product-card>`
- [x] Implement `/api/suggest?q=...` endpoint (`SearchSuggestController`), vanilla-JS live keyboard autocomplete (`resources/js/app.js`), multi-department `/search` filter upgrades, and updated `errors/404.blade.php`
- [x] Rebuild Vite/Tailwind bundle (`npm run build`), expand feature tests (`27 passed, 227 assertions`), and verify live HTTP responses across `/`, all 5 departments, `/product/<slug>`, and `/api/suggest`
- [x] Update `docs/UI_UX.md`, `docs/ARCHITECTURE.md`, `docs/PLAN.md`, and `README.md`, and commit Phase 7 changes to Git

---

## Phase 8: Store Logos, Performance Caching, Technical SEO & Referral Analytics
> _Deliverables: Locally hosted logos across all 12 stores (`<x-store-badge>`), 30-min homepage & nav caching, XML sitemaps + robots.txt + canonical/OG tags, UTM attribution & `pricescout:stats` CLI analytics._

- [x] Push `master` cleanly to `origin` (`https://github.com/salllman84/PriceScout.git`)
- [x] Add `logo_path` migration on `stores`, download all 12 store logos locally into `public/images/stores/`, update `StoreSeeder`, and build reusable `<x-store-badge />` with monogram fallback across homepage, product cards, and SEO product pages
- [x] Add 30-minute scalar-array `Cache::remember()` in `CatalogNavigationService` and `SearchController::home()` with automatic invalidation inside `pricescout:match` / `ProductMatcherService` (`0.46s` cold → `~0.03s` warm)
- [x] Implement dynamic XML sitemaps (`/sitemap.xml`, `/sitemaps/pages.xml`, chunked `/sitemaps/products-{page}.xml`), hardened `public/robots.txt`, and dynamic canonical/meta/OpenGraph/noindex tags across layouts and views
- [x] Append `utm_source=pricescout&utm_medium=referral` in `OutboundClickController` (preserving existing query params) and add `php artisan pricescout:stats` CLI analytics command
- [x] Rebuild Vite assets, add `SeoAndCachingTest` (`31 passed, 479 assertions`), verify live HTTP 200 across all sitemaps/pages/logos, update docs, commit, and push to GitHub

---

## Phase 9: Production Container & Free Staging Deployment Prep
> _Deliverables: Multi-stage production Dockerfile (Nginx + PHP 8.4-FPM + Supervisor + OPcache), Aiven MySQL TLS support, reverse-proxy HTTPS handling, Render Blueprint, GitHub Actions CI & daily scrape workflows, and `docs/DEPLOY.md`._

- [x] Create multi-stage `docker/production/Dockerfile`, `nginx.conf.template`, `supervisord.conf`, `opcache.ini`, `entrypoint.sh`, and `.dockerignore`
- [x] Configure MySQL TLS CA / SSL verification options (`config/database.php`), trusted proxies (`bootstrap/app.php`), forced production HTTPS (`AppServiceProvider`), and `render.yaml`
- [x] Add `.github/workflows/daily-scrape.yml` (03:00 AM PKT + manual dispatch) and `.github/workflows/tests.yml` (push/PR CI)
- [x] Write step-by-step free deployment guide (`docs/DEPLOY.md`) for Aiven MySQL + Render + GitHub Actions
- [x] Build and smoke-test `pricescout-prod` container locally, verify PHPUnit suite, update docs, commit, and push to GitHub

---

## Phase 10: Price-Drop Deals, Programmatic SEO Pages, Monetization Hooks & Private Founder Ops Dashboard
> _Deliverables: Automatic PKR price-drop tracking & `/deals`, `/{department}/under-{budget}` & `/{department}/{category}/under-{budget}` SEO landing pages, `affiliate_url_template` redirects & toggleable `<x-ad-slot>` placements, and HTTP Basic Auth `/ops` founder dashboard._

- [x] Update `AGENTS.md` to keep the public site 100% no-login while allowing one `.env` Basic Auth internal `/ops` founder dashboard
- [x] Add `current_min_price_pkr`, `previous_min_price_pkr`, and indexed `price_dropped_at` to `products`, update batched `ProductMatcherService::matchAll()` price-drop shift logic, render `↓ Dropped Rs. X` badges across cards/product pages, and launch `GET /deals`
- [x] Implement programmatic SEO budget landing routes (`/{department}/under-{budget}` & `/{department}/{category}/under-{budget}`) with canonical URLs/meta/H1s, register curated tiers in `SitemapController` (`/sitemaps/pages.xml`), and upgrade homepage Shop by Budget links
- [x] Add `affiliate_url_template` migration & `OutboundClickController` redirect support plus toggleable `<x-ad-slot>` Blade component (`ADSENSE_ENABLED=false` by default)
- [x] Build `OpsBasicAuth` middleware & `/ops` founder dashboard (KPI summary, 12-store health/active toggle/affiliate template management, top 15 clicked products, and cache clear) and add `Disallow: /ops` to `public/robots.txt`
- [x] Rebuild Vite assets, add `Phase10MonetizationAndDealsTest` (`37 passed`), sync docs, commit, and push to GitHub

---

## Phase 11: Production Admin, Marketing & Business Management Platform
> _Deliverables: Hardened `/{department}/under-{budget}` routing + deploy cache flush, Laravel session `/admin` auth & RBAC (`super_admin`, `marketer`, `editor`), sidebar admin UI (`/admin`, `/admin/analytics` + CSV export, `/admin/stores`, `/admin/products`, `/admin/settings`, `/admin/reports`, `/admin/users`), time-series click tracking (`outbound_click_events`), featured products, per-listing `custom_affiliate_url`, cached `site_settings`, and no-login public wrong-price reporting._

- [x] Update `AGENTS.md` to preserve 100% login-free public shopping while permitting internal session-authenticated `/admin` RBAC routes (`Disallow: /admin`)
- [x] Fix `/{department}/under-{budget}` ordering and explicit static constraints in `routes/web.php` plus entrypoint cache invalidation; verify all 5 departments return `200` with `route:cache` enabled
- [x] Add migrations & models for `users` (`role`, `is_active`), `outbound_click_events`, `products.is_featured`, `store_listings.custom_affiliate_url`, `site_settings`, and `price_reports`
- [x] Implement idempotent `AdminUserSeeder`, `pricescout:reset-admin-password {email}`, `EnsureUserHasRole` RBAC middleware, full auth views (`/admin/login`, forgot/reset password, profile), and redirect `/ops` → `/admin`
- [x] Build dedicated dark-sidebar admin UI (`layouts/admin.blade.php`) with Overview, 7d/30d/All-Time Analytics & CSV export, Stores & Scraper failure diagnostics, Products & Custom Affiliate overrides, Cached Marketing/Site Settings, Public Price Reports modal + queue, and Team Management
- [x] Rebuild Vite assets, add `Phase11AdminAndBusinessPlatformTest` (`42 passed`), sync docs, commit, and push to GitHub

---

## Phase 12A: Enterprise OOP Architecture Refactor, Polymorphic Widgets, Strategy/Decorator Monetization & Audit Trail
> _Deliverables: Multi-level `StaffRoleInterface` hierarchy (`SuperAdminRole extends MarketerRole extends EditorRole`), Super Admin role preview impersonation, `DashboardWidgetRegistry` + 5 polymorphic widgets, Strategy (`OutboundClickResolver`) + Decorator (`BotClickFilter`) monetization pipeline, and immutable `audit_logs` governance._

- [x] Build polymorphic `app/Domain/Roles/` hierarchy (`StaffRoleInterface`, `AbstractStaffRole`, `EditorRole`, `MarketerRole`, `SuperAdminRole`, `StaffRoleFactory`), `User::roleProfile()` / `hasPermission()`, `EnsureUserHasPermission` (`permission:...`), and permission-driven `layouts/admin.blade.php` sidebar
- [x] Implement Super Admin "Preview as Role" impersonation (`POST /admin/impersonate` & `POST /admin/impersonate/stop`) with prominent amber preview banner and audit logging
- [x] Implement `app/Domain/Widgets/` (`DashboardWidgetInterface`, `AbstractDashboardWidget`, `DashboardWidgetRegistry`, and 5 concrete widgets) wired into `AdminDashboardController` and `admin/dashboard.blade.php`
- [x] Add `channel`, `is_valid_billable`, `filter_reason`, and salted `ip_hash` migration to `outbound_click_events`, build `app/Domain/Monetization/` (`OutboundUrlStrategyInterface`, 3 concrete strategies, `OutboundClickResolver`, `BotClickFilter`), update `OutboundClickController` and `AdminAnalyticsController` (billable vs filtered metrics + channel CSV export)
- [x] Create `audit_logs` migration, immutable `AuditLog` model, `AuditLogger` service, wire all admin mutations, and build `GET /admin/audit-logs` (`permission:audit.view`) with JSON diff viewer
- [x] Update `docs/ARCHITECTURE.md`, `docs/PLAN.md`, and `README.md`, add `OopRoleAndMonetizationTest` & `Phase12AEnterpriseOopTest` (`49 passed`), verify `npm run build` & `config/route/view:cache`, commit, and push

---

## Phase 12B: Price History Ledger & Interactive Charts, Catalog MDM & Search Intelligence
> _Deliverables: `price_histories` time-series ledger + batched `PriceHistoryRecorder`, `PriceIntelligenceService` (30d/90d series, All-Time Low, inflated-discount check, Deal Quality Score) + pure SVG chart, `CatalogMdmService` (`mergeProducts` + `product_redirects` 301s, `splitListing`, `match_locked`), and `SearchSynonymService` + `SearchLog` + `ZeroResultSearchWidget`._

- [x] Create `price_histories` migration with chunked baseline backfill, integrate `PriceHistoryRecorder` in batched `ScrapeOrchestrator::runStore()`, and sync `price_histories.product_id` in bulk inside `ProductMatcherService::matchAll()`
- [x] Implement `PriceIntelligenceService`, pure SVG + Vite 30d/90d interactive Price History Chart, All-Time Low badge, inflated-discount notice on `/product/{slug}`, and Deal Quality Score badges on `/deals`
- [x] Implement `store_listings.match_locked` matcher guard, `product_redirects` 301 redirects in `ProductController::show()`, `CatalogMdmService` (`mergeProducts`, `splitListing`, `unlockListing`), and Admin MDM controls in `/admin/products` (`permission:catalog.moderate`)
- [x] Implement `search_logs` & seeded `search_synonyms`, cached `SearchSynonymService` query expansion in `/search` & `/api/suggest`, `/admin/search-intelligence` (`permission:search.view` / `search.manage`), and `ZeroResultSearchWidget` registered via `DashboardWidgetRegistry`
- [x] Run migrations, `npm run build`, route/config/view cache check, full `php artisan test` (`54 passed, 879 assertions`), benchmark `ProductMatcherService::matchAll()` (`11` queries across `7,402` listings), commit, and push

---

## Phase 12C (Final Enterprise Suite): Self-Healing Scrapers, B2B Billing & Partner State Machine
> _Deliverables: Cloudflare/timeout diagnostics on Czone, ZAH & Overclockers UK, `HttpClientStrategyInterface` (`StandardBrowserHttpStrategy` + `ProxyHttpStrategy`), per-category partial-failure resilience (`status='partial'`), Dry-Run URL Tester + Cloud Scrape trigger, B2B CPC rate cards + `StatementExporterFactory` (CSV/HTML) + `RevenueEstimateWidget`, and `/partner-with-us` + `LeadStateInterface` pipeline._

- [x] Diagnose Czone, ZAH Computers, and Overclockers UK HTTP behavior, build `app/Domain/Scraping/` (`HttpResponseDto`, `HttpClientStrategyInterface`, `StandardBrowserHttpStrategy`, `ProxyHttpStrategy`, `HttpClientStrategyFactory`), isolate category failures into `scrape_logs` `partial` diagnostics, and add Dry-Run URL Tester & Cloud Scrape Dispatch on `/admin/stores`
- [x] Add `cpc_rate_pkr`, `is_verified_partner`, `use_proxy`, `shipping_summary`, `warranty_summary`, and `partner_contact_email` migration, build `app/Domain/Billing/` (`PartnerStatementDto`, `PartnerStatementBuilder`, `StatementExporterInterface`, `CsvPartnerStatementExporter`, `PrintableHtmlStatementExporter`, `StatementExporterFactory`), storefront trust chips, and Open/Closed `RevenueEstimateWidget`
- [x] Create `partner_leads` migration, `app/Domain/Partners/States/` State Machine (`NewLeadState` → `ContactedLeadState` → `OnboardingLeadState` → `ActivePartnerState` / `DeclinedLeadState`, `InvalidLeadTransitionException`), public `/partner-with-us`, and `/admin/partners` (`permission:partners.view` / `partners.manage`)
- [x] Run migrations, `npm run build`, route/config/view cache checks, `Phase12CScrapersBillingAndPartnersTest` + full `php artisan test` (`58 passed, 947 assertions`), commit, and push

---

## Phase 13: Multi-Tenant Merchant Portal (`/partner`), `MerchantRole` Branch, Competitor Matrix & Scheduled Sponsored Deals
> _Deliverables: Multi-branch `MerchantRole extends AbstractStaffRole`, `users.store_id` tenant scoping (`EnsureMerchantScoped`), Super Admin merchant impersonation, `/partner` portal (`Overview`, `Traffic & Statements`, `Store Profile`, `Price Disputes`), `CompetitorMatrixService` + 8th `CompetitorLeaderWidget`, and scheduled `Product::scopeCurrentlySponsored()` placements._

- [x] Add `users.store_id` & `price_reports.merchant_response` migration, implement multi-branch `MerchantRole extends AbstractStaffRole`, `EnsureMerchantScoped`, `AdminAuthController` login routing, `AdminUserController` store binding, and `AdminImpersonationController` merchant preview
- [x] Build `/partner` self-service portal (`layouts/partner.blade.php` + 4 `PartnerPortal` controllers reusing `PartnerStatementBuilder` & `StatementExporterFactory` polymorphically with strict store-ID ownership guards)
- [x] Implement cached batched `CompetitorMatrixService`, `/admin/analytics#competitor-matrix`, and 8th Open/Closed `CompetitorLeaderWidget` in `AppServiceProvider`
- [x] Add `sponsored_starts_at`, `sponsored_ends_at`, and `sponsored_priority` migration + `Product::scopeCurrentlySponsored()` across `/deals`, `/department/{dept}`, `/search`, and `/admin/products` scheduling controls
- [x] Run migrations, `npm run build`, route/config/view cache checks, `Phase13MerchantPortalAndMatrixTest` + full `php artisan test` (`60 passed, 1,039 assertions`), benchmark CompetitorMatrix (`4` queries, `48.5 ms` across `757` multi-store products), commit, and push

---

## Phase 14: Shopper Compare Engine, Zero-Account Alerts, Store Reliability Scores, Buying Guides CMS & Report State Machine
> _Deliverables: Sticky LocalStorage `pricescout_compare_tray` + `/compare` & `/compare/{slugA}-vs-{slugB}` (`comparison_logs` telemetry), zero-login `POST /product/{slug}/alert` & `pricescout:evaluate-alerts` (`PriceDropAlertMail` + masked metrics), batched 30-min cached `StoreReliabilityScorer` (`0.0–5.0★`), `buying_guides` CMS (`/guides`, `/admin/guides` + `[product:slug]` batch hydration + `Article` JSON-LD & sitemap), and `ReportStateInterface` State Machine on `price_reports`._

- [x] Build `app/Domain/Compare/` (`ProductComparisonService`, `CompareController`), LocalStorage sticky tray + non-nested `+ Compare` buttons (`product-card`, `showcase-card`, `product`), `/compare` & SEO `/compare/{slugA}-vs-{slugB}`, and bot-filtered `comparison_logs` surfaced in `/admin/search-intelligence`
- [x] Build `app/Domain/Alerts/` (`PriceAlert`, `PriceAlertController`, `PriceDropAlertMail`, batched `PriceAlertEvaluatorService`, `pricescout:evaluate-alerts`) integrated into `ProductMatcherService::matchAll()`, `.github/workflows/daily-scrape.yml`, and masked privacy metrics in `/admin/reports`
- [x] Implement batched 30-min cached `StoreReliabilityScorer` (`app/Domain/Trust/`) displayed on `product.blade.php`, `/admin/stores`, and `/partner`
- [x] Create `buying_guides` CMS (`GuideContentRenderer` XSS-safe Markdown + single-batch `[product:slug]` shortcodes, `GuideController` + `Article` JSON-LD + sitemap, `AdminGuideController` gated via `guides.view`/`guides.manage`)
- [x] Implement `app/Domain/Reports/States/` (`OpenReportState`, `InReviewReportState`, `ResolvedReportState`, `DismissedReportState`, `ReportStateFactory`, `PriceReportService`) with HTTP `422` transition guards and `AuditLogger`
- [x] Run migrations, `npm run build`, cache checks, `StoreReliabilityScorer` benchmark (`29.12 ms` across 12 stores, 4 batched domain SQL queries + 2 DB cache ops), `Phase14ShopperGrowthAndTrustTest` + full `php artisan test` (`65 passed, 1,153 assertions`), commit, and push

---

## Phase 15 (Final Enterprise Phase): DevOps Control Plane, Outbound Webhooks Bus, Live FX Manager, Catalog Guardrails & Session Security
> _Deliverables: Super-Admin `/admin/system` diagnostics, selective cache flushing, batched `TelemetryPrunerService` (`pricescout:prune-telemetry`), 9th Open/Closed `SystemHealthWidget`, fault-isolated HMAC-signed `WebhookDispatcherService` (Generic JSON, Discord, Slack, Telegram), cached `CurrencyRateService` + 1-click live FX sync, cached `CatalogGuardrailService` + `/admin/catalog-rules`, and 5-attempt login lockout + DB session revocation._

- [x] Build `app/Domain/System/` (`SystemDiagnosticsService`, `TelemetryPrunerService`, `PruneTelemetryCommand`), exclusive `SuperAdminRole` `system.view`/`system.manage` permissions & `/admin/system`, and 9th `SystemHealthWidget` in `AppServiceProvider`
- [x] Build `app/Domain/Webhooks/` (`WebhookEndpoint`, `WebhookPayloadFormatterInterface`, 4 concrete formatters, `WebhookFormatterFactory`, fault-isolated HMAC-signed `WebhookDispatcherService`) integrated into scrapers, reports, partner leads, and triggered alerts
- [x] Implement `currency_rates` + `CurrencyRateService` (`spread_percent`, 1-click live FX API sync), updated `CurrencyNormalizer`, and FX UI inside `/admin/settings`
- [x] Implement `brand_aliases` & `catalog_quarantine_rules`, batched cached `CatalogGuardrailService` inside `ProductMatcherService` & `ScrapeOrchestrator` (`items_skipped`), and `/admin/catalog-rules` (`permission:catalog.moderate`)
- [x] Implement 5-attempt `RateLimiter` login lockout (`auth.lockout` audit log) in `AdminAuthController`, `SessionManagerService`, self-service `/admin/profile` device revocation, and Super Admin **Force Logout** in `/admin/users`
- [x] Update docs (`ARCHITECTURE.md`, `PLAN.md`, `README.md`, `AGENTS.md`), run migrations, `npm run build`, cache checks, and full `php artisan test` (`70 passed, 1,255 assertions`), commit, and push

---

## Phase 16A: First-Party Direct Commerce Channel (`app/Domain/Commerce/`)
> _Deliverables: Isolated `direct_products`, `direct_price_tiers`, `direct_orders`, and `direct_order_items` tables + idempotent `DirectProductSeeder` (4 SKUs: `PS-AB-18W`, `PS-AC-33W`, `PS-CC-65W`, `PS-CL-27W`), Strategy/Factory Pricing (`WholesaleTierPricingStrategy`, `SingleUnitRetailPricingStrategy`, `HybridPricingStrategy`), transactional row-locked `DirectOrderService`, zero-login `/wholesale`, `/wholesale/{slug}` interactive calculator + WhatsApp handoff, `/track-order`, and `/admin/direct-products` (`commerce.view` / `commerce.manage`) + WhatsApp/Bank settings._

- [x] Create `2026_12_04_000001_create_direct_commerce_tables.php`, Eloquent models (`DirectProduct` hiding `cost_price_pkr`, `DirectPriceTier`, `DirectOrder`, `DirectOrderItem`), idempotent `DirectProductSeeder`, and `entrypoint.sh` auto-seed hook
- [x] Implement `app/Domain/Commerce/Pricing/` (`PriceQuoteDto`, `PricingStrategyInterface`, `AbstractPricingStrategy`, `WholesaleTierPricingStrategy`, `SingleUnitRetailPricingStrategy`, `HybridPricingStrategy`, `PricingStrategyFactory`) & `DirectOrderService` (`lockForUpdate`, smart B2B payment enforcement, normalized phone tracking)
- [x] Build zero-login `/wholesale`, `/wholesale/{slug}` (interactive bulk calculator + dynamic WhatsApp `wa.me` builder), signed `/wholesale/order-confirmed/{orderNumber}`, `/track-order`, header/footer navigation & XML sitemap entries
- [x] Add `commerce.view` / `commerce.manage` to `MarketerRole`, build `/admin/direct-products` CRUD + 1-click selling mode switcher + internal margin % view, and add `commerce_whatsapp_number` & `commerce_bank_details` in `SiteSettingsService` / `/admin/settings`
- [x] Update `AGENTS.md`, `ARCHITECTURE.md`, `PLAN.md`, `README.md`; run `npm run build`, cache checks, `CommercePricingStrategyTest` & `Phase16ADirectCommerceTest` + full `php artisan test` (`76 passed, 1,346 assertions`), commit, and push

---

## Phase 16B: Direct Commerce Fulfillment Operations (`app/Domain/Commerce/`)
> _Deliverables: Order Lifecycle State Machine (`OrderStateInterface`, `DirectOrderFulfillmentService`), 3rd Orthogonal Role Branch (`DirectFulfillmentRole`), Polymorphic Exporters (`PrintableWholesaleInvoiceExporter`, `CourierDispatchCsvExporter`), Post-Commit Webhooks (`order.placed`, `stock.low_threshold`), 10th Polymorphic Widget (`DirectCommerceWidget`), and Automatic `PriceScout Direct` Comparison Catalog Sync (`DirectCatalogSyncService`)._

- [x] Implement `app/Domain/Commerce/States/` (`OrderStateInterface`, `PendingOrderState` → `ConfirmedOrderState` → `PackingOrderState` → `DispatchedOrderState` → `DeliveredOrderState` / `CancelledOrderState`, `OrderStateFactory`, `InvalidOrderTransitionException`) & row-locked `DirectOrderFulfillmentService` with atomic stock restore on cancellation & `AuditLogger`
- [x] Add 3rd orthogonal role branch `DirectFulfillmentRole` (`fulfillment`) across `StaffRoleFactory`, `User`, and `AdminImpersonationController`, scoping `/admin/orders` & `/admin/direct-products` stock updates while strictly isolating pricing/cost margin to `commerce.manage`
- [x] Build `/admin/orders` queue (`AdminDirectOrderController`, `admin/orders.blade.php`) & `app/Domain/Commerce/Export/` (`OrderDocumentExporterFactory`, `PrintableWholesaleInvoiceExporter`, CSV-injection-guarded `CourierDispatchCsvExporter`)
- [x] Fire `order.placed` & `stock.low_threshold` post-commit webhooks inside `DirectOrderService`, add 10th scalar-query Open/Closed `DirectCommerceWidget` (priority `15`), and sync active in-stock `hybrid`/`retail_only` SKUs under verified store `pricescout-direct` (`DirectCatalogSyncService`) with safe `ScrapeOrchestrator`/`StoreSeeder` isolation
- [x] Update `ARCHITECTURE.md`, `PLAN.md`, `README.md`; update `OopRoleAndMonetizationTest.php` & add `Phase16BFulfillmentAndSyncTest.php`; run `npm run build`, cache checks, and full `php artisan test` (`81 passed, 1,459 assertions`), commit, and push

---

## Phase 17: Checkout Hardening, Cable Graphics, Responsive UI & Workspace Separation
> _Deliverables: Strict server-side checkout hardening (`1..50000` qty, sample-pack quantity forcing, honeypot, 24h normalized-phone unpaid limit, session `checkout_token` idempotency), 4 dedicated SVG cable visuals + backfill migration + Admin preset picker, single-line desktop header nav & mobile stacked tier cards & dynamic footer store count, recoverable cancelled orders (`cancelled → pending` stock re-check), and clean In-Store vs. Out-Store Admin sidebar groups & scoped dashboard tabs._

- [x] Harden `DirectStorefrontController::placeOrder()` & `DirectOrderService::placeOrder()` with strict whitelisting, `1..50000` qty limits, `allow_sample_pack` forcing, hidden honeypot trap, `checkout_token` session idempotency, and `OrderRateLimitException` (3 unpaid pending orders / 24h / normalized phone)
- [x] Create 4 dedicated cable SVGs (`public/images/cables/*.svg`), update `DirectProductSeeder` + idempotent backfill migration `2026_12_04_000002_backfill_direct_product_cable_images.php`, add `DirectProduct::resolvedImageUrl()`, and add Admin cable image preset picker + live thumbnail preview
- [x] Fix desktop navbar `whitespace-nowrap shrink-0` alignment (`layouts/app.blade.php`), dynamic footer active store count, and responsive dual mobile stacked cards + desktop tier table (`direct/show.blade.php`)
- [x] Make cancelled orders recoverable (`CancelledOrderState` -> `pending`) with locked stock verification (`422 InsufficientStockException`), `direct_order.restored` audit logging, `Private Team Note`, and clean Stage Actions toolbar on `/admin/orders`
- [x] Implement 4-group `groupedNavigation()` (`Command Center`, `In-Store (Our Cables)`, `Out-Store (External Stores)`, `Growth & Platform`) & `DashboardWidgetInterface::domain()` (`in_store`, `out_store`, `platform`) workspace tabs on `/admin`
- [x] Update `ARCHITECTURE.md`, `PLAN.md`, `README.md`; add `Phase17SecurityUxAndWorkspaceSeparationTest.php` + update `OopRoleAndMonetizationTest.php` & `Phase16BFulfillmentAndSyncTest.php`; run `npm run build`, cache checks, and full `php artisan test` (`86 passed, 1,579 assertions`), commit, and push

---

## Phase 18: Final Pre-Freeze Launch Polish (`app/Domain/Commerce/`)
> _Deliverables: Dynamic `StaffRoleFactory` user management fixing `Fulfillment Ops` creation, `unit_cost_snapshot_pkr` historical snapshot & backfill + privacy-gated profit/margin analytics, zero-login Multi-SKU Wholesale Bag (`/wholesale/bag`) with ascending-ID deadlock-free locking, `/about`, `/privacy`, `/warranty-and-returns` Trust pages, and branded `403`/`500` error views._

- [x] Source `/admin/users` roles, validation, sorting & badges dynamically from `StaffRoleFactory` so `Fulfillment Ops` (`fulfillment`) is first-class without `store_id`
- [x] Add migration `2026_12_04_000003_add_unit_cost_snapshot_to_direct_order_items_table.php` + `DirectOrderItem::$hidden` snapshot + `commerce.manage`-gated 30d Gross Profit & Net Margin analytics in `DirectCommerceWidget` and `/admin/orders`
- [x] Build zero-login Multi-SKU Wholesale Bag (`GET /wholesale/bag`, `GET /wholesale/bag-quote`, `POST /wholesale/bag/order`) backed by `DirectOrderService::placeMultiItemOrder()` with ascending-ID `lockForUpdate()`, combined wholesale/retail COD rules, atomic multi-SKU cancel/restore inside `DirectOrderFulfillmentService`, and `localStorage` `pricescout_wholesale_bag` tray/builder JS
- [x] Implement `TrustPageController` (`/about`, `/privacy`, `/warranty-and-returns`), footer/sitemap registration, and standalone PriceScout-branded `errors/403.blade.php` & `errors/500.blade.php`
- [x] Update `ARCHITECTURE.md`, `PLAN.md`, `README.md`; add `Phase18LaunchPolishAndMultiSkuBagTest.php`; run `npm run build`, cache checks, and full `php artisan test` (`90 passed, 1,692 assertions`), commit, and push

---

## Notes

- **Store selection** will be finalized at the start of Phase 2 (or end of Phase 1) after inspecting candidate store websites.
- Each phase must be **reviewed and verified** before moving to the next.
- This plan will be updated with checkmarks and notes as work progresses.
