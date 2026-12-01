# PriceScout

**PriceScout** is a minimalist, search-first price comparison engine for computer accessories across Pakistani and international online stores. Visitors type a product name and immediately compare prices sorted lowest-to-highest, with a direct **Visit Store / Buy** button for each offer—no accounts, no login, no clutter.

---

## Supported Stores (8 Active)

| Store | Region | Native Currency | Scraping Source |
|---|---|---|---|
| **Czone** (`czone`) | Pakistan | PKR | Server-rendered HTML |
| **ZAH Computers** (`zah-computers`) | Pakistan | PKR | JSON-LD `ItemList` |
| **JunaidTech** (`junaidtech`) | Pakistan | PKR | Server-rendered HTML |
| **RB Tech & Games** (`rb-tech-games`) | Pakistan | PKR | WooCommerce HTML cards |
| **TechArc** (`techarc`) | Pakistan | PKR | WoodMart WooCommerce HTML |
| **EezePC** (`eezepc`) | Pakistan | PKR | WoodMart WooCommerce HTML |
| **XcessoriesHub** (`xcessorieshub`) | Pakistan | PKR | WooCommerce HTML cards |
| **Overclockers UK** (`overclockers-uk`) | UK | GBP | JSON-LD `ItemList` |

> **Multi-Currency Normalization:** Native prices (`original_price` + `currency`) are converted into `normalized_price_pkr` using manually configured rates in `config/currency.php` (`GBP => 350.0`, `PKR => 1.0`). Search results display both the normalized PKR price and the native price for international stores.

---

## Quick Start (Docker)

```bash
# 1. Start PHP 8.4 and MySQL 8.0 containers
docker compose up -d

# 2. Run database migrations and seed the 5 stores
docker exec pricescout-app php artisan migrate --seed

# 3. Scrape live product listings (automatically runs matching afterward)
docker exec pricescout-app php artisan pricescout:scrape

# (Optional) Scrape a single store by slug or run matching standalone
docker exec pricescout-app php artisan pricescout:scrape --store=czone
docker exec pricescout-app php artisan pricescout:match

# 4. Run the PHPUnit test suite
docker exec -e HOME=/tmp pricescout-app php artisan test
```

Open **http://localhost:8000** in your browser once containers are running.

To rebuild Tailwind CSS assets after frontend changes:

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

- Each store scraper runs inside an isolated `try/catch` boundary (`ScrapeOrchestrator`), logging status and counts to `scrape_logs` so one failing store never interrupts the others.
- After scraping finishes, `ProductMatcherService` automatically normalizes titles and groups identical brand + model products (pass `--no-match` to skip).
- Verify the registered schedule anytime with:

```bash
docker exec pricescout-app php artisan schedule:list
```

In production, run Laravel's scheduler via cron (`* * * * * php artisan schedule:run >> /dev/null 2>&1`) or `php artisan schedule:work`.

---

## Sample Demo Queries

Try these queries at **http://localhost:8000** to showcase multi-store grouping and cross-currency comparisons:

| Query | What It Demonstrates |
|---|---|
| `Razer DeathAdder` | Cross-currency comparison (**Overclockers UK** `£14.99 GBP` / `Rs. 5,247` vs **RB Tech & Games** `Rs. 5,999`) |
| `headset under 5000` | Natural-language budget + category extraction (`Category: Headsets`, `Budget: Under Rs. 5,000`) |
| `Logitech H111` | 5-store headset comparison (**EezePC**, **Czone**, **RB Tech & Games**, **JunaidTech**, **XcessoriesHub**) |
| `8BitDo Ultimate 2C` | 5-store controller comparison across Pakistani stores |
| `Corsair VOID` | Cross-currency headset comparison (**ZAH Computers** vs **Overclockers UK**) + variant separation (`VOID V2` vs `VOID V2 MAX`) |
| `A4Tech OP-750S` | 4-store mouse comparison with tied lowest prices |

---

## Project Documentation

- [`AGENTS.md`](AGENTS.md) — Scope guardrails and operating rules
- [`docs/REQUIREMENTS.md`](docs/REQUIREMENTS.md) — Functional/non-functional requirements & store list
- [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) — System architecture, DB schema, and multi-currency design
- [`docs/UI_UX.md`](docs/UI_UX.md) — Search-first UI specification and responsiveness rules
- [`docs/PLAN.md`](docs/PLAN.md) — Phase-by-phase development roadmap
