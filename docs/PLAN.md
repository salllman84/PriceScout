# Development Plan — PriceScout

## Current Status

| Field | Value |
|-------|-------|
| **Active Phase** | Phase 5 — Testing & Polish |
| **Status** | ✅ Complete (Project Ready for Demo & Commit) |
| **Last Updated** | 2026-12-01 |
| **Next Step** | Commit project and present live FYP demo |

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

## Notes

- **Store selection** will be finalized at the start of Phase 2 (or end of Phase 1) after inspecting candidate store websites.
- Each phase must be **reviewed and verified** before moving to the next.
- This plan will be updated with checkmarks and notes as work progresses.
