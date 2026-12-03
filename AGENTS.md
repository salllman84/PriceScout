# AGENTS.md — PriceScout Persistent Operating Rules

## Project Summary

**PriceScout** is a web-based price comparison search engine for consumer tech and computing products (PC Components, Laptops, Mobile Phones, Tablets, and Accessories) sold across 12 active online stores (11 Pakistani + Overclockers UK). A visitor types a product name, and the system returns that product's price from every available store—sorted lowest to highest—with a direct **Visit Store / Buy** button for each listing. No sign-up, no login, no clutter. Just search → compare → buy at the cheapest store.

**Core Mission:** Give shoppers a single, fast, zero-friction place to compare one product's price across multiple local online stores.

---

## Strict Scope Guardrails

The following features are **permanently OUT OF SCOPE**. Do not implement, scaffold, or suggest any of them:

| # | Excluded Feature |
|---|------------------|
| 1 | Public shopper accounts, registration, login, or user profiles |
| 2 | Watchlists or saved/favourite products |
| 3 | Email alerts, push notifications, or in-app notifications |
| 4 | Price history charts or historical price tracking |
| 5 | Product reviews, star ratings, or quality comparisons |
| 6 | Delivery charges, shipping times, or location-based pricing |
| 7 | Third-party store checkout/carts *(first-party zero-login direct wholesale/retail cable ordering under `/wholesale` and `/track-order` is permitted while public shopper accounts remain strictly out of scope)* |
| 8 | Public shopper auth or public admin UIs *(one internal `/admin` platform using Laravel session authentication with `super_admin`, `marketer`, and `editor` roles for internal team members only — never linked in public header/footer, and `Disallow: /admin` in `robots.txt` — is permitted)* |
| 9 | Product categories beyond consumer tech & computing (PC components, laptops, mobiles, tablets, accessories) |
| 10 | Native Android / iOS mobile applications |
| 11 | Automated real-time per-request exchange rate API calls on public traffic *(internal admin-triggered manual / 1-click FX sync stored in cached `currency_rates` is permitted)* |

If a future request touches any item above, **stop and confirm** with the user before proceeding.

---

## Workflow Rules

1. **Phase Discipline:** Never jump ahead of the current phase defined in `docs/PLAN.md`. Complete and verify the current phase before moving on.
2. **Plan Updates:** After completing every task or milestone, update the corresponding checkbox in `docs/PLAN.md` and the "Current Status" section at the top.
3. **Modular Scrapers:** Each store gets its own isolated scraper class. One scraper failing must never crash or block the others.
4. **Ask Before Changing:** Do not change the architecture, add new dependencies, or alter the database schema without explicit user approval.
5. **Code Quality:** Keep code clean, well-commented, and follow Laravel conventions. Every file should have a single, clear responsibility.
6. **Documentation Sync:** If any requirement, architecture, or UI decision changes, update the corresponding `docs/` file immediately.
7. **Testing at Every Phase:** Each phase must include verification steps before it is marked complete.

---

## Tech Stack (Locked)

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.x, Laravel |
| Frontend | Blade templates, Tailwind CSS |
| Scraping | Guzzle HTTP, Symfony DomCrawler |
| Database | MySQL |
| Version Control | Git, GitHub |

Do not introduce additional frameworks or languages without user approval.

---

## Key File Locations

| File | Purpose |
|------|---------|
| `AGENTS.md` | This file — persistent rules and guardrails |
| `docs/REQUIREMENTS.md` | Functional & non-functional requirements |
| `docs/ARCHITECTURE.md` | System architecture, tech stack, DB schema, scraper design |
| `docs/UI_UX.md` | Design philosophy, pages, components, responsiveness |
| `docs/PLAN.md` | Phase-by-phase roadmap with checkboxes and current status |
