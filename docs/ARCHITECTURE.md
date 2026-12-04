# Architecture — PriceScout

## 1. High-Level System Architecture

PriceScout uses a **lightweight three-tier web architecture** with a scheduled background collection layer.

```mermaid
flowchart TD
    subgraph Presentation["Presentation Layer"]
        A["Blade Templates + Tailwind CSS"]
    end

    subgraph Application["Application Layer"]
        B["Laravel Backend"]
        B1["Search Controller"]
        B2["Product Matching Service"]
        B3["Price Sorting Logic"]
        B4["Currency Normalization"]
    end

    subgraph Background["Background Collection Layer"]
        C["Laravel Scheduler (Daily Cron)"]
        C1["Czone Scraper"]
        C2["ZAH Computers Scraper"]
        C3["JunaidTech Scraper"]
        C4["RB Tech Scraper"]
        C5["Overclockers UK Scraper"]
    end

    subgraph Data["Data Layer"]
        D[("MySQL Database")]
    end

    A -->|"Search query"| B
    B --> B1
    B1 --> B2
    B1 --> B3
    B3 --> B4
    B --> A
    B1 -->|"Query"| D

    C --> C1 & C2 & C3 & C4 & C5
    C1 -->|"Write listings (PKR)"| D
    C2 -->|"Write listings (PKR)"| D
    C3 -->|"Write listings (PKR)"| D
    C4 -->|"Write listings (PKR)"| D
    C5 -->|"Write listings (GBP)"| D
```

### Layer Responsibilities

| Layer | Responsibility |
|-------|---------------|
| **Presentation** | Server-rendered Blade views with Tailwind CSS. Search bar, comparison cards, sort toggle, Visit Store buttons. Displays both original and normalized prices. |
| **Application** | Laravel controllers and services: processes search queries, runs product matching, normalizes currencies, sorts prices, returns results. |
| **Background Collection** | Laravel scheduler triggers daily scraping jobs. Each store has an isolated scraper class. Results are written to the database with logging. |
| **Data** | MySQL database storing stores (with currency), canonical products, per-store listings (with original price + currency + normalized price), and scrape run logs. |

---

## 2. Tech Stack

| Layer / Area | Technology | Purpose |
|-------------|------------|---------|
| Backend Framework | PHP 8.x, Laravel | Routing, search logic, Eloquent ORM, task scheduling |
| Frontend | Blade, Tailwind CSS | Clean, responsive search interface |
| Web Scraping | Guzzle HTTP, Symfony DomCrawler | Fetching store pages and parsing product data |
| Database | MySQL | Relational storage for all application data |
| Version Control | Git, GitHub | Source code management |

---

## 3. Database Schema Design

### 3.1 Entity-Relationship Overview

```mermaid
erDiagram
    stores ||--o{ store_listings : "has many"
    products ||--o{ store_listings : "has many"
    stores ||--o{ scrape_logs : "has many"

    stores {
        bigint id PK
        varchar name
        varchar slug
        varchar base_url
        char currency "PKR, GBP, etc."
        varchar logo_path "nullable local asset under public/images/stores/"
        boolean is_active
        timestamps created_at
        timestamps updated_at
    }

    products {
        bigint id PK
        varchar slug UK "unique SEO-friendly URL slug"
        varchar normalized_title
        varchar brand
        varchar model_number
        varchar variant_key "nullable (8GB-256GB, 16GB, 750W, 1TB, etc.)"
        varchar pta_status "nullable (pta_approved, non_pta, jv)"
        varchar category "cpus, gpus, laptops, mobiles, keyboards, etc."
        varchar department "pc-components, laptops, mobiles, tablets, accessories"
        varchar image_url
        timestamps created_at
        timestamps updated_at
    }

    store_listings {
        bigint id PK
        bigint store_id FK
        bigint product_id FK "nullable until matched"
        varchar raw_title
        varchar category "cpus, gpus, laptops, mobiles, keyboards, etc."
        varchar department "pc-components, laptops, mobiles, tablets, accessories"
        varchar variant_key "nullable variant signature"
        varchar pta_status "nullable (pta_approved, non_pta, jv)"
        decimal original_price "10,2 — price in store's native currency"
        char currency "PKR, GBP, etc."
        decimal normalized_price_pkr "12,2 — normalized to PKR for sorting"
        varchar product_url
        varchar image_url
        boolean is_active
        int outbound_clicks "default 0 — tracked via /out/{listing}"
        timestamp last_scraped_at
        timestamps created_at
        timestamps updated_at
    }

    scrape_logs {
        bigint id PK
        bigint store_id FK
        enum status "success, failed"
        int items_found
        int items_updated
        int items_failed
        text error_details "nullable"
        timestamp started_at
        timestamp finished_at
        timestamps created_at
    }
```

### 3.2 Table Details

#### `stores`
| Column | Type | Notes |
|--------|------|-------|
| `id` | BIGINT UNSIGNED, PK, AUTO_INCREMENT | |
| `name` | VARCHAR(255) | Display name (e.g., "Czone") |
| `slug` | VARCHAR(100), UNIQUE | URL-safe identifier |
| `base_url` | VARCHAR(500) | Store's home/base URL |
| `currency` | CHAR(3), DEFAULT 'PKR' | ISO 4217 currency code (PKR, GBP, etc.) |
| `logo_path` | VARCHAR(255), NULLABLE | Local store logo path (e.g., `images/stores/czone.avif`) |
| `is_active` | BOOLEAN, DEFAULT true | Soft toggle to disable a store |
| `created_at` | TIMESTAMP | Laravel managed |
| `updated_at` | TIMESTAMP | Laravel managed |

#### `products`
| Column | Type | Notes |
|--------|------|-------|
| `id` | BIGINT UNSIGNED, PK, AUTO_INCREMENT | |
| `slug` | VARCHAR(255), UNIQUE, NULLABLE | Unique SEO-friendly URL identifier |
| `normalized_title` | VARCHAR(500) | Cleaned, lowercase canonical title |
| `brand` | VARCHAR(255), INDEX | Extracted brand name |
| `model_number` | VARCHAR(255), INDEX | Extracted model identifier |
| `variant_key` | VARCHAR(100), NULLABLE, INDEX | Variant signature (`8GB-256GB`, `8GB`, `750W`, `1TB`, etc.) |
| `pta_status` | VARCHAR(30), NULLABLE, INDEX | Mobile PTA tier (`pta_approved`, `non_pta`, `jv`, or `null`) |
| `category` | VARCHAR(50), NULLABLE, INDEX | Leaf category across 23 canonical items |
| `department` | VARCHAR(50), NULLABLE, INDEX | Top-level department (`pc-components`, `laptops`, `mobiles`, `tablets`, `accessories`) |
| `image_url` | VARCHAR(1000), NULLABLE | Display image for the grouped product |
| `created_at` | TIMESTAMP | |
| `updated_at` | TIMESTAMP | |

#### `store_listings`
| Column | Type | Notes |
|--------|------|-------|
| `id` | BIGINT UNSIGNED, PK, AUTO_INCREMENT | |
| `store_id` | BIGINT UNSIGNED, FK → stores.id | |
| `product_id` | BIGINT UNSIGNED, FK → products.id, NULLABLE | NULL until the matching engine groups it |
| `raw_title` | VARCHAR(500) | Original title as scraped from the store |
| `category` | VARCHAR(50), NULLABLE, INDEX | Canonical leaf category scraped from store |
| `department` | VARCHAR(50), NULLABLE, INDEX | Derived department from `config/categories.php` |
| `variant_key` | VARCHAR(100), NULLABLE | Extracted variant signature for this listing |
| `pta_status` | VARCHAR(30), NULLABLE | Extracted PTA status (`pta_approved`, `non_pta`, `jv`, or `null`) |
| `original_price` | DECIMAL(10,2) | Price in the store's native currency |
| `currency` | CHAR(3) | ISO 4217 currency code (redundant with store for query convenience) |
| `normalized_price_pkr` | DECIMAL(12,2) | Normalized price in PKR for cross-currency sorting |
| `product_url` | VARCHAR(1000) | Direct link to the product on the store |
| `image_url` | VARCHAR(1000), NULLABLE | Product image from this store |
| `is_active` | BOOLEAN, DEFAULT true | False if the listing was not found in the latest scrape |
| `outbound_clicks` | INT UNSIGNED, DEFAULT 0 | Total outbound merchant clicks routed through `/out/{listing}` |
| `last_scraped_at` | TIMESTAMP | When this listing was last confirmed/updated |
| `created_at` | TIMESTAMP | |
| `updated_at` | TIMESTAMP | |

#### `scrape_logs`
| Column | Type | Notes |
|--------|------|-------|
| `id` | BIGINT UNSIGNED, PK, AUTO_INCREMENT | |
| `store_id` | BIGINT UNSIGNED, FK → stores.id | |
| `status` | ENUM('success', 'failed') | Overall result of the run |
| `items_found` | INT UNSIGNED, DEFAULT 0 | Total listings found on pages |
| `items_updated` | INT UNSIGNED, DEFAULT 0 | Listings inserted or updated in DB |
| `items_failed` | INT UNSIGNED, DEFAULT 0 | Listings that failed validation |
| `error_details` | TEXT, NULLABLE | Error message / stack trace if failed |
| `started_at` | TIMESTAMP | When the scrape job started |
| `finished_at` | TIMESTAMP, NULLABLE | When it completed |
| `created_at` | TIMESTAMP | |

### 3.3 Indexes for Performance

| Table | Index | Columns | Purpose |
|-------|-------|---------|---------|
| `products` | `idx_products_brand_model` | `brand`, `model_number` | Fast product matching lookups |
| `products` | `idx_products_normalized_title` | `normalized_title` | Full-text or LIKE search |
| `products` | `idx_products_category` | `category` | Category filtering and browse counts |
| `products` | `FULLTEXT idx_products_search` | `normalized_title`, `brand`, `model_number` | MySQL full-text search for keyword queries |
| `store_listings` | `idx_listings_product_price` | `product_id`, `normalized_price_pkr` | Fast price-sorted retrieval per product (uses normalized PKR price) |
| `store_listings` | `idx_listings_category` | `category` | Category filtering on listings |
| `store_listings` | `idx_listings_store` | `store_id` | Filter listings by store |
| `store_listings` | `idx_listings_active` | `is_active` | Filter out inactive listings |
| `scrape_logs` | `idx_scrape_logs_store_date` | `store_id`, `started_at` | Query latest scrape status per store |

---

## 4. Multi-Currency Normalization

### 4.1 Strategy

PriceScout supports stores in multiple currencies (currently PKR and GBP). To enable accurate cross-currency price sorting:

1. **Store-level currency:** Each store record has a `currency_code` column (e.g., `PKR`, `GBP`).
2. **Original price preserved:** Every listing stores `original_price` and `currency_code` exactly as scraped.
3. **Normalized price computed:** A `price_pkr` column stores the PKR-equivalent, computed at scrape time using a configurable exchange rate.
4. **Sorting uses `price_pkr`:** All low-to-high / high-to-low sorting operates on the normalized PKR column.
5. **Display shows both:** The UI displays the original price with its currency symbol (e.g., "£89.99") alongside the PKR equivalent (e.g., "≈ Rs. 31,500").

### 4.2 Exchange Rate Configuration

Exchange rates are stored in a Laravel configuration file (`config/currency.php`):

```php
// config/currency.php
return [
    'base_currency' => 'PKR',
    'rates' => [
        'PKR' => 1.0,
        'GBP' => 350.0, // 1 GBP = ~350 PKR (updated periodically)
    ],
];
```

> [!NOTE]
> Exchange rates are **manually configured**, not fetched from a live API. This keeps the system simple and avoids external API dependencies. Rates should be reviewed and updated periodically (e.g., monthly) to stay reasonably accurate.

### 4.3 Normalization Logic

```
price_pkr = original_price × exchange_rate[currency_code]
```

- For PKR stores: `price_pkr = original_price` (rate = 1.0).
- For GBP stores: `price_pkr = original_price × 350.0`.
- Normalization is applied during the scraping pipeline, before writing to the database.
- If the exchange rate changes, a re-normalization command can update all existing listings.

---

## 5. Scraper Design Pattern

### 5.1 Principles
- **One class per store:** Each store gets a dedicated scraper class (e.g., `CzoneScraper`, `ZahComputersScraper`).
- **Common interface:** All scrapers implement a shared `StoreScraper` interface/contract with a `scrape(): Collection` method.
- **Fault isolation:** Each scraper runs independently. If Store A's scraper throws an exception, Store B's scraper continues unaffected.
- **Error logging:** Every run is recorded in `scrape_logs` with status, item counts, and error details.
- **Currency-aware:** Each scraper knows its store's currency and returns prices with the correct currency code.

### 5.2 Rate Limiting & Politeness
- Scrapes run **once daily** during off-peak hours (e.g., 3:00 AM PKT).
- Requests include standard browser `User-Agent` headers.
- A **polite delay** (1–3 seconds) is inserted between consecutive page requests to the same store.
- If a store returns HTTP 429 (Too Many Requests), the scraper backs off and logs the event.

### 5.3 Store-Specific Scraping Strategies

| Store | Strategy | Data Source |
|-------|----------|-------------|
| **Czone** | Parse WebX HTML | `.product-card-2` cards across components, laptops, monitors, and peripherals |
| **ZAH Computers** | Parse JSON-LD `ItemList` | Structured data across components, laptops, monitors, and peripherals |
| **JunaidTech** | Parse WebX HTML | `.product-card-2` cards across components, monitors, laptop accessories, and peripherals |
| **RB Tech & Games** | Parse WooCommerce HTML | `.product-small.box` cards across components, laptops, monitors, and peripherals |
| **Overclockers UK** | Parse JSON-LD structured data | Rich JSON-LD with `priceCurrency: GBP` across components, laptops, monitors, and peripherals |
| **TechArc** | Parse WoodMart HTML | `.wd-product` cards across components, monitors, and peripherals |
| **EezePC** | Parse WoodMart HTML | `.wd-product` cards across components, laptops, tablets, mobile accessories, and peripherals |
| **XcessoriesHub** | Parse WooCommerce HTML | `li.product` cards across peripherals, mobile accessories, and laptop stands |
| **PriceOye** | Parse SSR HTML | `.productBox` cards across mobiles, tablets, laptops, audio, and mobile accessories |
| **Mega.pk** | Parse SSR HTML | `.lap_thu_box` cards across mobiles, tablets, laptops, monitors, components, and accessories |
| **Paklap** | Parse Magento 2 HTML | `.product-item` cards across laptops, tablets, GPUs, motherboards, SSDs, RAM, and accessories |
| **Shophive** | Parse Magento 2 HTML | `.product-item` cards across iPhones, mobiles, tablets, MacBooks, laptops, and accessories |

### 5.4 Class Structure (Implemented)

```
app/
├── Contracts/
│   └── StoreScraperInterface.php     # Interface: getStoreSlug(), scrape()
├── Http/
│   └── Controllers/
│       ├── DepartmentController.php  # GET /department/{department} landing & filters
│       ├── OutboundClickController.php # GET /out/{listing} click tracking & 302 redirect
│       ├── ProductController.php     # GET /product/{slug} SEO comparison page & JSON-LD
│       ├── SearchController.php      # GET / & GET /search multi-filter comparison UI (30-min home cache)
│       ├── SearchSuggestController.php # GET /api/suggest?q=... live autocomplete JSON
│       └── SitemapController.php     # GET /sitemap.xml, /sitemaps/pages.xml, /sitemaps/products-{page}.xml
├── Scrapers/
│   ├── BaseStoreScraper.php          # Abstract class: Guzzle HTTP, polite delay, out-of-stock filter, WebX/Woo/Magento/JSON-LD helpers
│   ├── CzoneScraper.php              # WebX HTML parsing
│   ├── ZahComputersScraper.php       # JSON-LD ItemList parsing
│   ├── JunaidTechScraper.php         # WebX HTML parsing
│   ├── RbTechScraper.php             # Flatsome WooCommerce parsing
│   ├── OverclockersUkScraper.php     # JSON-LD ItemList parsing (GBP currency)
│   ├── TechArcScraper.php            # WoodMart WooCommerce parsing
│   ├── EezePcScraper.php             # WoodMart WooCommerce parsing
│   ├── XcessoriesHubScraper.php      # WooCommerce parsing
│   ├── PriceOyeScraper.php           # PriceOye SSR parsing
│   ├── MegaPkScraper.php             # Mega.pk SSR parsing
│   ├── PaklapScraper.php             # Magento 2 card parsing
│   └── ShophiveScraper.php           # Magento 2 card parsing
├── Services/
│   ├── CatalogNavigationService.php  # Builds 5-department header & showcase counts
│   ├── CurrencyNormalizer.php        # Converts original_price → normalized_price_pkr
│   ├── ProductMatcherService.php     # Brand/model/variant_key/pta_status extraction, unique slug & grouping
│   ├── ProductSearchService.php      # Shared filtering, showcase, suggestion & offer annotation queries
│   ├── ScrapeOrchestrator.php        # Runs all active scrapers, handles fault isolation & department sync
│   └── SearchQueryParser.php         # Natural-language budget & singular/plural category query parsing
└── Console/
    └── Commands/
        ├── MatchProductsCommand.php  # Artisan command: pricescout:match (flushes nav/home cache)
        ├── ScrapeStoresCommand.php   # Artisan command: pricescout:scrape
        └── ShowStatsCommand.php      # Artisan command: pricescout:stats (CLI referral & catalog metrics)
```

### 5.5 Scraping Workflow

```mermaid
sequenceDiagram
    participant Scheduler as Laravel Scheduler
    participant Orchestrator as ScraperOrchestrator
    participant Scraper as StoreScraper (per store)
    participant Currency as CurrencyNormalizer
    participant DB as MySQL Database

    Scheduler->>Orchestrator: Trigger daily scrape
    loop For each active store
        Orchestrator->>Scraper: scrape()
        Scraper->>Scraper: Fetch pages via Guzzle
        Scraper->>Scraper: Parse HTML or JSON-LD
        alt Success
            Scraper->>Currency: Normalize prices to PKR
            Currency-->>Scraper: price_pkr values
            Scraper->>DB: Upsert store_listings (original_price + price_pkr)
            Scraper->>DB: Log success in scrape_logs
        else Failure
            Scraper->>DB: Log error in scrape_logs
        end
        Orchestrator->>Orchestrator: Continue to next store
    end
```

---

## 6. Enterprise OOP Architecture (Phase 12A)

To eliminate procedural role checks (`if ($user->role === ...)`), hardcoded dashboard views, and monolithic click redirects, the internal operations & monetization layer is structured around pure Object-Oriented Domain Modules under `app/Domain/`:

### 6.1 Multi-Level Inheritance & Polymorphic RBAC (`app/Domain/Roles/`)

```mermaid
classDiagram
    class StaffRoleInterface {
        <<interface>>
        +key() string
        +label() string
        +badgeClasses() string
        +permissions() array
        +can(permission) bool
        +canAny(permissions) bool
        +navigation() array
        +defaultWidgetKeys() array
    }
    class AbstractStaffRole {
        <<abstract>>
        +can(permission) bool
        +canAny(permissions) bool
        #navItem(...) array
    }
    class EditorRole
    class MarketerRole
    class SuperAdminRole
    class StaffRoleFactory {
        +make(role) StaffRoleInterface
        +previewableRoles() array
    }

    StaffRoleInterface <|.. AbstractStaffRole
    AbstractStaffRole <|-- EditorRole
    EditorRole <|-- MarketerRole
    MarketerRole <|-- SuperAdminRole
    StaffRoleFactory ..> StaffRoleInterface : creates
```

- **Inheritance & Polymorphism:** `SuperAdminRole extends MarketerRole extends EditorRole extends AbstractStaffRole`. Each subclass accumulates permissions via `parent::permissions()` while overriding `navigation()`, `label()`, and `defaultWidgetKeys()`.
- **Factory + User Integration:** [`StaffRoleFactory`](app/Domain/Roles/StaffRoleFactory.php) resolves persisted role strings into role instances; `User::roleProfile()` honors Super Admin `admin_impersonated_role` preview sessions while `User::baseRoleProfile()` keeps underlying Super Admin identity intact so exiting preview mode is always reachable.
- **Permission Middleware:** [`EnsureUserHasPermission`](app/Http/Middleware/EnsureUserHasPermission.php) (`permission:...`) replaces role string checks across `routes/web.php`, and `layouts/admin.blade.php` renders sidebar links purely from `$activeRole->navigation()`.

### 6.2 Registry + Polymorphic Dashboard Widgets (`app/Domain/Widgets/`)

- `DashboardWidgetInterface` and `AbstractDashboardWidget` encapsulate `isAuthorizedFor(StaffRoleInterface $role)` via `requiredPermission()`.
- [`DashboardWidgetRegistry`](app/Domain/Widgets/DashboardWidgetRegistry.php) (registered as a singleton in `AppServiceProvider`) filters and priority-sorts 5 concrete widget classes:
  - [`CatalogHealthWidget`](app/Domain/Widgets/CatalogHealthWidget.php) (`overview.view`)
  - [`ClickVelocityWidget`](app/Domain/Widgets/ClickVelocityWidget.php) (`analytics.view`)
  - [`ScraperFleetSlaWidget`](app/Domain/Widgets/ScraperFleetSlaWidget.php) (`stores.view`)
  - [`OpenReportsQueueWidget`](app/Domain/Widgets/OpenReportsQueueWidget.php) (`reports.view`)
  - [`RecentAuditActivityWidget`](app/Domain/Widgets/RecentAuditActivityWidget.php) (`audit.view`)
- `AdminDashboardController` and `admin/dashboard.blade.php` iterate polymorphically over `DashboardWidgetRegistry::forRole($user->roleProfile())`.

### 6.3 Strategy + Decorator Monetization Pipeline (`app/Domain/Monetization/`)

- **Strategy Pattern (`OutboundUrlStrategyInterface`):** [`OutboundClickResolver`](app/Domain/Monetization/OutboundClickResolver.php) picks the highest-priority supported strategy:
  1. [`PerListingAffiliateStrategy`](app/Domain/Monetization/PerListingAffiliateStrategy.php) (`custom_affiliate`)
  2. [`StoreTemplateAffiliateStrategy`](app/Domain/Monetization/StoreTemplateAffiliateStrategy.php) (`store_affiliate`)
  3. [`DefaultUtmReferralStrategy`](app/Domain/Monetization/DefaultUtmReferralStrategy.php) (`utm_referral`)
  *(Template strategies inherit shared URL interpolation from [`AbstractTemplateAffiliateStrategy`](app/Domain/Monetization/AbstractTemplateAffiliateStrategy.php).)*
- **Decorator / Quality Filter ([`BotClickFilter`](app/Domain/Monetization/BotClickFilter.php)):** Evaluates User-Agent crawler signatures and a 10-minute deduplication window keyed by `(store_listing_id, salted SHA-256 ip_hash)`. Redirects remain 100% frictionless (`302`), while only `is_valid_billable = true` clicks increment `store_listings.outbound_clicks` and billable analytics.

### 6.4 Immutable Governance Audit Trail

- [`AuditLog`](app/Models/AuditLog.php) (no `updated_at`, Eloquent `updating`/`deleting` guards throwing `LogicException`) and [`AuditLogger`](app/Services/AuditLogger.php) record before/after JSON diffs, actor identity, target model morph info, and request metadata for every mutation across stores, listings, products, site settings, cache clears, price reports, team users, and role impersonation events (exposed via `GET /admin/audit-logs`, `permission:audit.view`).

---

## 7. Data Intelligence, Catalog MDM & Search Demand (Phase 12B)

Phase 12B extends the OOP domain architecture with three bounded modules keeping all DB mutations chunked/batched for remote Aiven cloud MySQL performance:

### 7.1 Time-Series Price History & Deal Intelligence (`app/Domain/Pricing/`)

- **`price_histories` Ledger:** Append-only snapshots (`store_listing_id`, `product_id`, `price_pkr`, `in_stock`, `recorded_at`) indexed on `(product_id, recorded_at)` and `(store_listing_id, recorded_at)`. Backfilled via chunked `INSERT INTO ... SELECT ...` batches during migration.
- **[`PriceHistoryRecorder`](app/Domain/Pricing/PriceHistoryRecorder.php):** Integrated inside `ScrapeOrchestrator::runStore()` transaction using chunked `MAX(id)` lookups (`BATCH_CHUNK_SIZE = 300`); inserts a row only when a listing is new, its normalized PKR price changes, stock flips (`in_stock`), or 24 hours have elapsed. `ProductMatcherService::matchAll()` bulk-syncs `price_histories.product_id` for changed `store_listings` via chunked SQL updates (0 queries when unchanged).
- **[`PriceIntelligenceService`](app/Domain/Pricing/PriceIntelligenceService.php):** Computes 30d/90d daily lowest-price series, All-Time Low detection (`data_point_count >= 2`), 30-day statistical median, inflated-discount detection (flags drops after pre-sale hikes above the 30d median), and a composite 0–100 Deal Quality Score shown on `/deals` (`attachDealScores`) and `/product/{slug}` alongside a pure SVG + Vite interactive chart (`resources/js/app.js`).

### 7.2 Catalog Master Data Management (`app/Domain/Catalog/`)

- **Match Locks & 301 Redirects:** `store_listings.match_locked` prevents `ProductMatcherService::matchAll()` and `matchListing()` from regrouping curated listings while keeping their active PKR price counted toward `current_min_price_pkr`. `product_redirects` (`old_slug` -> `target_product_id`) powers automatic HTTP `301` redirects in `ProductController::show()`.
- **[`CatalogMdmService`](app/Domain/Catalog/CatalogMdmService.php):** Transactional `mergeProducts()`, `splitListing()`, and `unlockListing()` operations managed by `EditorRole`, `MarketerRole`, and `SuperAdminRole` (`permission:catalog.moderate`) from `/admin/products`, clearing catalog caches and writing `catalog.merge`, `catalog.split`, and `catalog.unlock` audit entries.

### 7.3 Search Intelligence & Synonym Dictionary (`app/Domain/Search/`)

- **Demand Telemetry & Synonyms:** `search_logs` tracks non-empty, non-bot page-1 public queries (`BotClickFilter::isBotUserAgent()`), while [`SearchSynonymService`](app/Domain/Search/SearchSynonymService.php) caches `search_synonyms` (`pricescout:search_synonyms`, 30m TTL) and expands `/search` and `/api/suggest` queries prior to `SearchQueryParser`.
- **Open/Closed Verification:** [`ZeroResultSearchWidget`](app/Domain/Widgets/ZeroResultSearchWidget.php) (`permission:search.view`) plugs into `DashboardWidgetRegistry` in `AppServiceProvider` alongside `AdminSearchIntelligenceController` (`/admin/search-intelligence`) without modifying `AdminDashboardController` or `admin/dashboard.blade.php`.

---

## 8. Self-Healing Scrapers, B2B Billing & Partner State Machine (Phase 12C)

### 8.1 Strategy Pattern HTTP Transport & Partial-Failure Scraper Fleet (`app/Domain/Scraping/`)

- **Strategy Contract & Factory:** [`HttpClientStrategyInterface`](app/Domain/Scraping/HttpClientStrategyInterface.php) (`get()`, `strategyKey()`) returns an immutable [`HttpResponseDto`](app/Domain/Scraping/HttpResponseDto.php). [`HttpClientStrategyFactory::forStore()`](app/Domain/Scraping/HttpClientStrategyFactory.php) selects between:
  1. [`StandardBrowserHttpStrategy`](app/Domain/Scraping/StandardBrowserHttpStrategy.php): rotating desktop browser headers (`User-Agent`, `Accept`, `Accept-Language`, `Sec-Fetch-*`), configurable timeouts, and exponential-backoff retries on HTTP `429`/`5xx` and transport exceptions.
  2. [`ProxyHttpStrategy`](app/Domain/Scraping/ProxyHttpStrategy.php): routes requests through `SCRAPER_PROXY_URL` when `stores.use_proxy` is enabled (allowing Cloudflare-challenged stores such as Czone, ZAH Computers, or Overclockers UK to bypass US cloud runner IP blocks without code edits).
- **Partial-Failure Resilience & Ops Tools:** [`BaseStoreScraper::scrapePaginatedCategories()`](app/Scrapers/BaseStoreScraper.php) isolates category-level failures so valid categories continue and save rather than aborting the store run, recording structured diagnostics on `scrape_logs` (`status = 'partial'` alongside `'success'` and `'failed'`). [`AdminStoreController`](app/Http/Controllers/Admin/AdminStoreController.php) adds **Dry-Run URL Testing** (`POST /admin/stores/{store}/test-url`) and optional GitHub Actions `workflow_dispatch` triggers (`POST /admin/stores/trigger-scrape`).

### 8.2 Polymorphic B2B Billing Statements & Revenue Widget (`app/Domain/Billing/`)

- **Store Commercial Rate Cards:** `stores` adds `cpc_rate_pkr`, `is_verified_partner`, `use_proxy`, `shipping_summary`, `warranty_summary`, and `partner_contact_email` (rendered subtly on `/product/{slug}` offer rows when set).
- **Statement Exporter Hierarchy:** [`PartnerStatementBuilder`](app/Domain/Billing/PartnerStatementBuilder.php) aggregates valid vs. filtered bot/duplicate clicks into a [`PartnerStatementDto`](app/Domain/Billing/PartnerStatementDto.php), exported polymorphically via [`StatementExporterFactory`](app/Domain/Billing/StatementExporterFactory.php) and [`StatementExporterInterface`](app/Domain/Billing/StatementExporterInterface.php):
  - [`CsvPartnerStatementExporter`](app/Domain/Billing/CsvPartnerStatementExporter.php) (`format=csv`)
  - [`PrintableHtmlStatementExporter`](app/Domain/Billing/PrintableHtmlStatementExporter.php) (`format=html` print/PDF invoice view)
- **7th Dashboard Widget:** [`RevenueEstimateWidget`](app/Domain/Widgets/RevenueEstimateWidget.php) (`analytics.view`, priority `25`) registers in [`AppServiceProvider`](app/Providers/AppServiceProvider.php) without touching `AdminDashboardController` or `dashboard.blade.php`.

### 8.3 B2B Merchant Lead Pipeline State Machine (`app/Domain/Partners/`)

- **Public Lead Capture:** Login-free `GET/POST /partner-with-us` ([`PartnerController`](app/Http/Controllers/PartnerController.php)) captures inquiries into `partner_leads` (`status = 'new'`).
- **State Pattern Enforcement (`app/Domain/Partners/States/`):** [`LeadStateFactory`](app/Domain/Partners/States/LeadStateFactory.php) resolves [`LeadStateInterface`](app/Domain/Partners/States/LeadStateInterface.php) implementations ([`NewLeadState`](app/Domain/Partners/States/NewLeadState.php), [`ContactedLeadState`](app/Domain/Partners/States/ContactedLeadState.php), [`OnboardingLeadState`](app/Domain/Partners/States/OnboardingLeadState.php), [`ActivePartnerState`](app/Domain/Partners/States/ActivePartnerState.php), [`DeclinedLeadState`](app/Domain/Partners/States/DeclinedLeadState.php)). [`PartnerLeadService::transition()`](app/Domain/Partners/PartnerLeadService.php) throws [`InvalidLeadTransitionException`](app/Domain/Partners/States/InvalidLeadTransitionException.php) (returning HTTP `422` in [`AdminPartnerController`](app/Http/Controllers/Admin/AdminPartnerController.php)) for illegal jumps and records every transition via [`AuditLogger`](app/Services/AuditLogger.php).

---

## 9. Multi-Tenant Merchant Portal, Competitor Matrix & Scheduled Sponsorships (Phase 13)

### 9.1 Multi-Branch Role Inheritance & Tenant Isolation (`app/Domain/Roles/`)

```mermaid
classDiagram
    StaffRoleInterface <|.. AbstractStaffRole
    AbstractStaffRole <|-- EditorRole
    EditorRole <|-- MarketerRole
    MarketerRole <|-- SuperAdminRole
    AbstractStaffRole <|-- MerchantRole
```

- **Branching OOP Hierarchy:** [`MerchantRole`](app/Domain/Roles/MerchantRole.php) extends [`AbstractStaffRole`](app/Domain/Roles/AbstractStaffRole.php) as a peer branch orthogonal to `EditorRole → MarketerRole → SuperAdminRole`. It holds only partner permissions (`partner.overview`, `partner.analytics`, `partner.statement`, `partner.profile`, `partner.reports`) and never inherits internal `/admin` permissions.
- **Strict Tenant Isolation (`EnsureMerchantScoped`):** `users.store_id` binds each merchant account to a single `Store`. [`EnsureUserHasPermission`](app/Http/Middleware/EnsureUserHasPermission.php) blocks `merchant` accounts (`403`) on `/admin/*`, while [`EnsureMerchantScoped`](app/Http/Middleware/EnsureMerchantScoped.php) resolves `User::scopedStore()` (supporting Super Admin merchant preview via `/admin/impersonate`) and blocks cross-store actions (`403`).

### 9.2 Dedicated B2B Merchant Portal (`/partner/*`)

- [`PartnerOverviewController`](app/Http/Controllers/PartnerPortal/PartnerOverviewController.php), [`PartnerAnalyticsController`](app/Http/Controllers/PartnerPortal/PartnerAnalyticsController.php) (reusing [`PartnerStatementBuilder`](app/Domain/Billing/PartnerStatementBuilder.php) & [`StatementExporterFactory`](app/Domain/Billing/StatementExporterFactory.php) polymorphically), [`PartnerProfileController`](app/Http/Controllers/PartnerPortal/PartnerProfileController.php) (strictly whitelisting fulfillment/contact fields), and [`PartnerReportController`](app/Http/Controllers/PartnerPortal/PartnerReportController.php) (merchant dispute responses shown in `/admin/reports`) render inside [layouts/partner.blade.php](resources/views/layouts/partner.blade.php) driven by `MerchantRole::navigation()`.

### 9.3 Competitor Price-Gap Matrix & 8th Polymorphic Widget

- [`CompetitorMatrixService`](app/Domain/Pricing/CompetitorMatrixService.php) aggregates win counts, win rate %, average price delta (PKR & %), and department leaders across active multi-store matched SKUs using a single batched SQL join cached as scalar arrays for 30 minutes (`pricescout:competitor_matrix_v2`, safe under `cache.serializable_classes => false`).
- Powers both `/admin/analytics` and the 8th dashboard widget [`CompetitorLeaderWidget`](app/Domain/Widgets/CompetitorLeaderWidget.php) registered cleanly in [`AppServiceProvider`](app/Providers/AppServiceProvider.php).

### 9.4 Scheduled Sponsored Deal Placements

- `products` adds `sponsored_starts_at`, `sponsored_ends_at`, and `sponsored_priority` (indexed via `idx_products_sponsored_window`). `Product::scopeCurrentlySponsored()` / `isCurrentlySponsored()` governs top `Sponsored` placements across `/deals`, `/department/{department}`, `/search`, and `/product/{slug}`, automatically expiring without cron intervention.

---

## 10. Shopper Compare Engine, Target-Price Alerts, Trust Scoring, Guides CMS & Report State Machine (Phase 14)

### 10.1 Zero-Login Side-by-Side Compare Engine (`app/Domain/Compare/`)

- **LocalStorage Sticky Tray (`resources/js/app.js`):** Tracks up to 4 selected product slugs under `pricescout_compare_tray` with reactive `+ Compare` / `✓ Comparing` toggles across `product-card`, `showcase-card`, and `product.blade.php` (using valid non-nested HTML controls).
- **Server Hydration & Telemetry ([`ProductComparisonService`](app/Domain/Compare/ProductComparisonService.php), [`CompareController`](app/Http/Controllers/CompareController.php)):** Serves both multi-product `GET /compare?products=...` and canonical SEO `GET /compare/{slugA}-vs-{slugB}` pages. Orders pairs lexically (`slug_a < slug_b`), excludes bot user agents, and writes unique pairs into `comparison_logs` surfaced inside `/admin/search-intelligence`.

### 10.2 Zero-Account Price Drop Alerts (`app/Domain/Alerts/`)

- **Tokenized Subscription ([`PriceAlertController`](app/Http/Controllers/PriceAlertController.php)):** Public `POST /product/{slug}/alert` (`throttle:5,1`) stores `(product_id, email, target_price_pkr, unsubscribe_token)` with zero user registration or login UI, paired with `GET /alerts/unsubscribe/{token}`.
- **Batched Evaluator (`pricescout:evaluate-alerts` / [`PriceAlertEvaluatorService`](app/Domain/Alerts/PriceAlertEvaluatorService.php)):** Invoked gracefully inside [`ProductMatcherService::matchAll()`](app/Services/ProductMatcherService.php) and daily GitHub Actions cron; dispatches [`PriceDropAlertMail`](app/Domain/Alerts/PriceDropAlertMail.php) only once per trigger (`last_notified_at`) while wrapping mail transport errors safely. Emails remain masked (`sa***@domain.com`) inside `/admin/reports`.

### 10.3 Algorithmic Store Reliability Scores (`app/Domain/Trust/`)

- [`StoreReliabilityScorer`](app/Domain/Trust/StoreReliabilityScorer.php) computes a `0.0–5.0★` store trust score cached for 30 minutes (`pricescout:store_reliability_scores`) using 4 weighted batched signals (no per-store N+1 queries): **Scraper Uptime (35%)**, **Price Accuracy (30%)**, **Catalog Freshness (20%)**, and **Partner Trust (15%)**. Exposed on public offer rows (`product.blade.php`), `/admin/stores`, and `/partner`.

### 10.4 Editorial Buying Guides CMS (`app/Domain/Content/`)

- `buying_guides` table (`title`, `slug`, `department`, `excerpt`, `body_markdown`, `is_published`, `published_at`, `author_id` FK) with XSS-safe Markdown + single-batch `[product:slug]` shortcode hydration in [`GuideContentRenderer`](app/Domain/Content/GuideContentRenderer.php) (rendering embedded live-price product cards).
- Public `/guides` & `/guides/{slug}` ([`GuideController`](app/Http/Controllers/GuideController.php)) emit `Article` JSON-LD and register inside `/sitemaps/pages.xml`. Managed via `/admin/guides` ([`AdminGuideController`](app/Http/Controllers/Admin/AdminGuideController.php)) under `guides.view` / `guides.manage` (`EditorRole`, `MarketerRole`, `SuperAdminRole`; `403` for `MerchantRole`).

### 10.5 Price Report Ticket State Machine (`app/Domain/Reports/`)

- **Formal State Pattern (`app/Domain/Reports/States/`):** [`ReportStateFactory`](app/Domain/Reports/States/ReportStateFactory.php) resolves [`OpenReportState`](app/Domain/Reports/States/OpenReportState.php) (`open` → `in_review`, `resolved`, `dismissed`), [`InReviewReportState`](app/Domain/Reports/States/InReviewReportState.php) (`in_review` → `resolved`, `dismissed`), [`ResolvedReportState`](app/Domain/Reports/States/ResolvedReportState.php) (`resolved` → `open`), and [`DismissedReportState`](app/Domain/Reports/States/DismissedReportState.php) (`dismissed` → `open`).
- [`PriceReportService::transition()`](app/Domain/Reports/PriceReportService.php) validates every move against the state graph, throws [`InvalidReportTransitionException`](app/Domain/Reports/States/InvalidReportTransitionException.php) (HTTP `422` in [`AdminReportController`](app/Http/Controllers/Admin/AdminReportController.php)), persists `resolution_notes`, and writes immutable entries via [`AuditLogger`](app/Services/AuditLogger.php).

---

## 11. DevOps Control Plane, Webhooks Bus, Live FX, Catalog Guardrails & Session Security (Phase 15)

### 11.1 DevOps Control Plane & 9th Polymorphic Widget (`app/Domain/System/`)

- **Super-Admin Governance (`/admin/system`, `permission:system.view` / `system.manage`):** Strictly gated to `SuperAdminRole` (`403` for Marketers, Editors, Merchants). [`SystemDiagnosticsService`](app/Domain/System/SystemDiagnosticsService.php) aggregates PHP/Laravel versions, OPcache status, DB driver/TLS encryption, Git SHA, table counts, and live warm/cold cache presence with selective per-scope cache flushing (`navigation`, `homepage`, `settings`, `competitor_matrix`, `store_reliability`, `search_synonyms`, `currency_rates`, `catalog_guardrails`, or `all`).
- **Batched Telemetry Pruning ([`TelemetryPrunerService`](app/Domain/System/TelemetryPrunerService.php), `pricescout:prune-telemetry`):** Safely chunks deletes in 1,000-row batches for aged `search_logs`, `comparison_logs`, non-billable `outbound_click_events`, and closed `price_reports` while strictly preserving immutable `audit_logs`, active catalog entities, and billable click events.
- **9th Polymorphic Dashboard Widget ([`SystemHealthWidget`](app/Domain/Widgets/SystemHealthWidget.php)):** Completes the 9-widget Open/Closed `DashboardWidgetRegistry` (`CatalogHealthWidget`, `ClickVelocityWidget`, `RevenueEstimateWidget`, `ScraperFleetSlaWidget`, `CompetitorLeaderWidget`, `OpenReportsQueueWidget`, `ZeroResultSearchWidget`, `RecentAuditActivityWidget`, `SystemHealthWidget`) without modifying `AdminDashboardController`.

### 11.2 Outbound Webhook Event Bus (`app/Domain/Webhooks/`)

- **Strategy + Factory Formatters:** [`WebhookFormatterFactory`](app/Domain/Webhooks/WebhookFormatterFactory.php) resolves [`WebhookPayloadFormatterInterface`](app/Domain/Webhooks/WebhookPayloadFormatterInterface.php) across [`GenericJsonWebhookFormatter`](app/Domain/Webhooks/GenericJsonWebhookFormatter.php), [`DiscordWebhookFormatter`](app/Domain/Webhooks/DiscordWebhookFormatter.php), [`SlackWebhookFormatter`](app/Domain/Webhooks/SlackWebhookFormatter.php), and [`TelegramWebhookFormatter`](app/Domain/Webhooks/TelegramWebhookFormatter.php).
- **Fault-Isolated Delivery ([`WebhookDispatcherService`](app/Domain/Webhooks/WebhookDispatcherService.php)):** Fires HMAC-SHA256 signed (`X-PriceScout-Signature`) 5-second timeout POST notifications for `scraper.failed`, `scraper.partial`, `report.created`, `partner_lead.created`, and `price.alert_triggered` inside strict `try/catch` boundaries so external delivery failures never break scrapers or storefront requests.

### 11.3 Live Multi-Currency FX Manager (`app/Domain/Currency/`)

- [`CurrencyRateService`](app/Domain/Currency/CurrencyRateService.php) caches `currency_rates` (`pricescout:currency_rates`, 30m TTL) with configurable buffer spreads (`rate_to_pkr * (1 + spread_percent / 100)`) read transparently by [`CurrencyNormalizer`](app/Services/CurrencyNormalizer.php), plus 1-click admin live FX sync against `https://open.er-api.com/v6/latest/PKR` via `/admin/settings`.

### 11.4 Dynamic Brand Aliases & Spam Quarantine Guardrails (`app/Domain/Catalog/`)

- [`CatalogGuardrailService`](app/Domain/Catalog/CatalogGuardrailService.php) caches active `brand_aliases` and `catalog_quarantine_rules` into 2 DB queries per 30 minutes (`pricescout:catalog_guardrails`, zero per-row queries inside scrapers/matchers). [`ProductMatcherService`](app/Services/ProductMatcherService.php) resolves dynamic brand aliases, while [`ScrapeOrchestrator`](app/Services/ScrapeOrchestrator.php) quarantines mis-scraped accessories/junk pricing into `scrape_logs.items_skipped`. Managed under `/admin/catalog-rules` (`permission:catalog.moderate`).

### 11.5 Brute-Force Lockout & Session Security (`app/Domain/Security/`)

- [`AdminAuthController`](app/Http/Controllers/Admin/AdminAuthController.php) applies a 5-attempt / 15-minute `RateLimiter` keyed by `strtolower(email)|ip`, auditing lockouts as `auth.lockout`. [`SessionManagerService`](app/Domain/Security/SessionManagerService.php) lists active database sessions on `/admin/profile`, supports self-service **Sign Out Other Sessions**, and gives Super Admins **Force Logout** per team member on `/admin/users`.

---

## 12. First-Party Direct Commerce & Wholesale Cables Channel (Phase 16A)

### 12.1 Isolated Inventory & Order Schema

- Separate tables (`direct_products`, `direct_price_tiers`, `direct_orders`, `direct_order_items`) ensure nightly `pricescout:scrape` and `pricescout:match` jobs never modify first-party stock or B2B orders.
- [`DirectProduct`](app/Models/DirectProduct.php) hides `cost_price_pkr` from public arrays/JSON (`$hidden`) and restricts `internalGrossMarginPercent()` solely to `MarketerRole` / `SuperAdminRole` (`permission:commerce.manage`) on `/admin/direct-products` (`DirectFulfillmentRole` receives inventory stock updates only via `permission:commerce.stock.manage` with zero cost/margin visibility; `403` for `EditorRole` & `MerchantRole`).
- [`DirectProductSeeder`](database/seeders/DirectProductSeeder.php) idempotently seeds 4 manufactured charging/data cable SKUs (`PS-AB-18W`, `PS-AC-33W`, `PS-CC-65W`, `PS-CL-27W`) with `100 / 200 / 500+` bulk tiers and sample packs.

### 12.2 Polymorphic Pricing Strategy & Transactional Checkout (`app/Domain/Commerce/`)

- **Strategy & Factory Engine (`app/Domain/Commerce/Pricing/`):** [`PricingStrategyFactory`](app/Domain/Commerce/Pricing/PricingStrategyFactory.php) resolves [`PricingStrategyInterface`](app/Domain/Commerce/Pricing/PricingStrategyInterface.php) implementations extending [`AbstractPricingStrategy`](app/Domain/Commerce/Pricing/AbstractPricingStrategy.php) into immutable [`PriceQuoteDto`](app/Domain/Commerce/Pricing/PriceQuoteDto.php) quotes:
  - [`WholesaleTierPricingStrategy`](app/Domain/Commerce/Pricing/WholesaleTierPricingStrategy.php) (`wholesale_only`: enforces `min_order_qty`, matches highest `min_qty <= quantity` bracket, supports fixed-price B2B sample packs).
  - [`SingleUnitRetailPricingStrategy`](app/Domain/Commerce/Pricing/SingleUnitRetailPricingStrategy.php) (`retail_only`: prices `1+` single units at `retail_price_pkr`).
  - [`HybridPricingStrategy`](app/Domain/Commerce/Pricing/HybridPricingStrategy.php) (`hybrid`: retail pricing for `1..(MOQ-1)` units, automatically switching to wholesale bulk carton tiers at `MOQ+`).
- **Transactional Service ([`DirectOrderService`](app/Domain/Commerce/DirectOrderService.php)):** Runs `placeOrder()` inside `DB::transaction()` with `lockForUpdate()` row locking, atomic stock deduction, Pakistan B2B payment enforcement (`cod` rejected on wholesale orders; allowed on retail and sample packs), unique `PS-YYYY-XXXX` order numbering, post-commit [`DirectCatalogSyncService`](app/Domain/Commerce/DirectCatalogSyncService.php) resync, `order.placed` / `stock.low_threshold` outbound webhooks, and zero-login phone-normalized order tracking (`+92` / `0300` parity) via `/track-order`.

### 12.3 Order Fulfillment Lifecycle, 3rd Role Branch, Exporters & Catalog Sync (Phase 16B)

- **Order State Machine (`app/Domain/Commerce/States/`):** [`OrderStateFactory`](app/Domain/Commerce/States/OrderStateFactory.php) resolves [`OrderStateInterface`](app/Domain/Commerce/States/OrderStateInterface.php) states ([`PendingOrderState`](app/Domain/Commerce/States/PendingOrderState.php) → [`ConfirmedOrderState`](app/Domain/Commerce/States/ConfirmedOrderState.php) → [`PackingOrderState`](app/Domain/Commerce/States/PackingOrderState.php) → [`DispatchedOrderState`](app/Domain/Commerce/States/DispatchedOrderState.php) → [`DeliveredOrderState`](app/Domain/Commerce/States/DeliveredOrderState.php) / [`CancelledOrderState`](app/Domain/Commerce/States/CancelledOrderState.php)). Illegal jumps throw [`InvalidOrderTransitionException`](app/Domain/Commerce/States/InvalidOrderTransitionException.php) (HTTP `422`), while [`DirectOrderFulfillmentService`](app/Domain/Commerce/DirectOrderFulfillmentService.php) atomically restores product `stock_qty` on cancellation, logs immutable `AuditLog` trails, and triggers `DirectCatalogSyncService`.
- **3rd Orthogonal Role Branch ([`DirectFulfillmentRole`](app/Domain/Roles/DirectFulfillmentRole.php)):** Extends [`AbstractStaffRole`](app/Domain/Roles/AbstractStaffRole.php) independently of both `EditorRole → MarketerRole → SuperAdminRole` and `MerchantRole` (`overview.view`, `commerce.orders.view`, `commerce.orders.manage`, `commerce.stock.manage`, `commerce.invoices.export`), registered cleanly in [`StaffRoleFactory`](app/Domain/Roles/StaffRoleFactory.php) and Super Admin role-preview impersonation.
- **Polymorphic Document Exporters (`app/Domain/Commerce/Export/`):** [`OrderDocumentExporterFactory`](app/Domain/Commerce/Export/OrderDocumentExporterFactory.php) instantiates [`OrderDocumentExporterInterface`](app/Domain/Commerce/Export/OrderDocumentExporterInterface.php) drivers: [`PrintableWholesaleInvoiceExporter`](app/Domain/Commerce/Export/PrintableWholesaleInvoiceExporter.php) (`GET /admin/orders/{order}/invoice` print/PDF view) and [`CourierDispatchCsvExporter`](app/Domain/Commerce/Export/CourierDispatchCsvExporter.php) (`GET /admin/orders/export-dispatch` formula-safe courier CSV manifest).
- **10th Open/Closed Widget & Comparison Auto-Sync:** [`DirectCommerceWidget`](app/Domain/Widgets/DirectCommerceWidget.php) (`commerce.orders.view`, priority `15`) registers in [`AppServiceProvider`](app/Providers/AppServiceProvider.php) without touching `AdminDashboardController`, bringing `DashboardWidgetRegistry` to 10 scalar-query widgets. [`DirectCatalogSyncService`](app/Domain/Commerce/DirectCatalogSyncService.php) publishes active in-stock `hybrid`/`retail_only` SKUs under verified store `PriceScout Direct` (`slug = 'pricescout-direct'`, category `cables-hubs` under `accessories`, `match_locked = true`) and hides them on `wholesale_only`, pause, or zero stock while [`ScrapeOrchestrator`](app/Services/ScrapeOrchestrator.php) and [`StoreSeeder`](database/seeders/StoreSeeder.php) skip third-party scraping for `pricescout-direct`.

### 12.4 Checkout Security, Cable Visuals, Recoverable Cancellations & Workspace Separation (Phase 17)

- **Anti-Tampering & Anti-Abuse Checkout ([`DirectStorefrontController`](app/Http/Controllers/DirectStorefrontController.php) & [`DirectOrderService`](app/Domain/Commerce/DirectOrderService.php)):** Strict server-side field whitelisting ignores client-submitted prices, totals, or status parameters, bounds order quantities to `1..50,000`, validates `allow_sample_pack` and forces `sample_pack_qty` on sample orders, silently blocks hidden honeypot submissions (`website_url` / `hp_field`), enforces session-backed single-use `checkout_token` idempotency against double-clicks/replays, and caps normalized `phone_whatsapp` numbers to at most 3 pending unpaid orders within 24 hours ([`OrderRateLimitException`](app/Domain/Commerce/Exceptions/OrderRateLimitException.php)).
- **Dedicated Connector SVG Assets (`public/images/cables/`):** 4 permanent connector-specific SVG graphics (`usb-a-to-type-b.svg`, `usb-a-to-type-c.svg`, `type-c-to-type-c.svg`, `type-c-to-lightning.svg`) backfilled via idempotent migration and resolved cleanly through [`DirectProduct::resolvedImageUrl()`](app/Models/DirectProduct.php) across `/wholesale`, `/wholesale/{slug}`, `PriceScout Direct` search listings, and the Admin preset picker (`[data-cable-image-picker]`).
- **Recoverable Cancelled Orders:** [`CancelledOrderState`](app/Domain/Commerce/States/CancelledOrderState.php) allows controlled restoration (`cancelled → pending`), where [`DirectOrderFulfillmentService`](app/Domain/Commerce/DirectOrderFulfillmentService.php) row-locks every line item, verifies warehouse `stock_qty`, atomically re-deducts stock (returning HTTP `422` [`InsufficientStockException`](app/Domain/Commerce/Exceptions/InsufficientStockException.php) if depleted), logs `direct_order.restored` audit events, and re-syncs comparison listings.
- **In-Store vs. Out-Store Admin Separation:** [`AbstractStaffRole::groupedNavigation()`](app/Domain/Roles/AbstractStaffRole.php) organizes sidebar links into 4 non-empty groups (`Command Center`, `In-Store (Our Cables)`, `Out-Store (External Stores)`, `Growth & Platform`), while [`DashboardWidgetInterface::domain()`](app/Domain/Widgets/DashboardWidgetInterface.php) (`in_store`, `out_store`, `platform`) drives `/admin?scope=...` workspace filtering and labeled overview sections.

### 12.5 Multi-SKU Wholesale Bag, Historical Cost Snapshots & Launch Polish (Phase 18)

- **Dynamic Team Role Resolution:** [`StaffRoleFactory::roleOptions()`](app/Domain/Roles/StaffRoleFactory.php) drives [`AdminUserController`](app/Http/Controllers/Admin/AdminUserController.php) validation, role sorting, and [users.blade.php](resources/views/admin/users.blade.php) dropdowns/badges cleanly so `Fulfillment Ops` (`fulfillment`) and all other roles are managed uniformly (`store_id` strictly required only for `merchant` and coerced to `null` for staff/fulfillment).
- **Historical Cost Snapshots & Privacy-Gated Profit Analytics:** Migration [`2026_12_04_000003_add_unit_cost_snapshot_to_direct_order_items_table.php`](database/migrations/2026_12_04_000003_add_unit_cost_snapshot_to_direct_order_items_table.php) backfills `unit_cost_snapshot_pkr` (hidden on [`DirectOrderItem`](app/Models/DirectOrderItem.php)), snapshotted at checkout inside [`DirectOrderService`](app/Domain/Commerce/DirectOrderService.php). [`DirectCommerceWidget::computeProfitSummary30d()`](app/Domain/Widgets/DirectCommerceWidget.php) computes 30-day Direct Gross Profit & Net Margin % via MySQL-safe scalar sums and strictly restricts display to `commerce.manage` (`MarketerRole` / `SuperAdminRole`; hidden from `DirectFulfillmentRole`).
- **Zero-Login Multi-SKU Wholesale Bag (`/wholesale/bag`):** [`DirectOrderService::placeMultiItemOrder()`](app/Domain/Commerce/DirectOrderService.php) consolidates 1–10 SKUs (`localStorage` key `pricescout_wholesale_bag`), locks all product rows in **ascending `id` order** inside `DB::transaction()` (also mirrored inside [`DirectOrderFulfillmentService::transition()`](app/Domain/Commerce/DirectOrderFulfillmentService.php) for multi-SKU cancellation & restoration), evaluates combined wholesale/retail payment rules, snapshots costs, emits post-commit webhooks (`order.placed` + per-SKU `stock.low_threshold`), and syncs comparison listings cleanly.
- **Public Trust & Branded Errors:** [`TrustPageController`](app/Http/Controllers/TrustPageController.php) serves `/about`, `/privacy`, and `/warranty-and-returns` (linked in footer and `SitemapController::pages()`), alongside standalone PriceScout-branded [`403.blade.php`](resources/views/errors/403.blade.php) and [`500.blade.php`](resources/views/errors/500.blade.php) views.
