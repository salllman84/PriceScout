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
        boolean is_active
        timestamps created_at
        timestamps updated_at
    }

    products {
        bigint id PK
        varchar normalized_title
        varchar brand
        varchar model_number
        varchar category "keyboards, mice, headsets, etc."
        varchar image_url
        timestamps created_at
        timestamps updated_at
    }

    store_listings {
        bigint id PK
        bigint store_id FK
        bigint product_id FK "nullable until matched"
        varchar raw_title
        varchar category "keyboards, mice, headsets, etc."
        decimal original_price "10,2 — price in store's native currency"
        char currency "PKR, GBP, etc."
        decimal normalized_price_pkr "12,2 — normalized to PKR for sorting"
        varchar product_url
        varchar image_url
        boolean is_active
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
| `is_active` | BOOLEAN, DEFAULT true | Soft toggle to disable a store |
| `created_at` | TIMESTAMP | Laravel managed |
| `updated_at` | TIMESTAMP | Laravel managed |

#### `products`
| Column | Type | Notes |
|--------|------|-------|
| `id` | BIGINT UNSIGNED, PK, AUTO_INCREMENT | |
| `normalized_title` | VARCHAR(500) | Cleaned, lowercase canonical title |
| `brand` | VARCHAR(255), INDEX | Extracted brand name |
| `model_number` | VARCHAR(255), INDEX | Extracted model identifier |
| `category` | VARCHAR(50), NULLABLE, INDEX | Canonical accessory category (`keyboards`, `mice`, `headsets`, etc.) |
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
| `category` | VARCHAR(50), NULLABLE, INDEX | Canonical accessory category scraped from store |
| `original_price` | DECIMAL(10,2) | Price in the store's native currency |
| `currency` | CHAR(3) | ISO 4217 currency code (redundant with store for query convenience) |
| `normalized_price_pkr` | DECIMAL(12,2) | Normalized price in PKR for cross-currency sorting |
| `product_url` | VARCHAR(1000) | Direct link to the product on the store |
| `image_url` | VARCHAR(1000), NULLABLE | Product image from this store |
| `is_active` | BOOLEAN, DEFAULT true | False if the listing was not found in the latest scrape |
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
| **Czone** | Parse raw HTML | Product name, price (`Rs. X,XXX`), image, URL from server-rendered HTML |
| **ZAH Computers** | Parse raw HTML + JSON-LD | Prices and product names from both HTML and structured data |
| **JunaidTech** | Parse raw HTML + JSON-LD | Prices (`Rs. X,XXX`) and product names from HTML + structured data |
| **RB Tech & Games** | Parse WooCommerce HTML | `.product-small.box` cards with titles, `<bdi>` PKR prices, and images |
| **Overclockers UK** | Parse JSON-LD structured data | Rich JSON-LD with name, price, image, URL, and `priceCurrency: GBP` |
| **TechArc** | Parse WoodMart HTML | `.wd-product` cards with titles, `<bdi>` PKR prices, and lazy-loaded images |
| **EezePC** | Parse WoodMart HTML | `.wd-product` cards (up to 40/page) across all computer peripheral categories |
| **XcessoriesHub** | Parse WooCommerce HTML | `li.product` cards across keyboards, mice, headsets, speakers, and adapters |

### 5.4 Class Structure (Planned)

```
app/
├── Contracts/
│   └── StoreScraperInterface.php     # Interface: getStoreSlug(), scrape()
├── Scrapers/
│   ├── BaseStoreScraper.php          # Abstract class: Guzzle HTTP, delay, pagination, JSON-LD & WooCommerce helpers
│   ├── CzoneScraper.php              # HTML parsing with DomCrawler
│   ├── ZahComputersScraper.php       # JSON-LD ItemList parsing
│   ├── JunaidTechScraper.php         # HTML parsing with DomCrawler
│   ├── RbTechScraper.php             # WooCommerce card HTML parsing
│   ├── OverclockersUkScraper.php     # JSON-LD ItemList parsing (GBP currency)
│   ├── TechArcScraper.php            # WoodMart WooCommerce card parsing
│   ├── EezePcScraper.php             # WoodMart WooCommerce card parsing
│   └── XcessoriesHubScraper.php      # WooCommerce card HTML parsing
├── Services/
│   ├── ScrapeOrchestrator.php        # Runs all active scrapers, handles fault isolation
│   ├── ProductMatcherService.php     # Title normalization, brand/model extraction & grouping
│   └── CurrencyNormalizer.php        # Converts original_price → normalized_price_pkr
└── Console/
    └── Commands/
        ├── ScrapeStoresCommand.php   # Artisan command: pricescout:scrape
        └── MatchProductsCommand.php  # Artisan command: pricescout:match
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
