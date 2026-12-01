# UI/UX Design — PriceScout

## 1. Design Philosophy

> **Fast. Clean. Search-first.**

PriceScout is not a marketplace, not a blog, not a social platform. It is a **price comparison search engine**—think Google, but for product prices across Pakistani stores.

**Core principles:**

| Principle | What It Means |
|-----------|---------------|
| **Search-first** | The search bar is the hero element. The entire home page exists to get the visitor to type a query. |
| **Zero clutter** | No ads, no banners, no carousels, no promotions. Every pixel serves the goal of finding the cheapest price. |
| **Zero friction** | No login, no sign-up, no pop-ups. Land on the page → search → compare → buy. |
| **Instant clarity** | Results are sorted by price. The cheapest option is visually obvious within 1 second of seeing the results. |
| **Trust through simplicity** | Direct links to real store pages. No checkout on PriceScout. The visitor always knows where their money goes. |

---

## 2. Core Pages / Views

### 2.1 Production Sticky Header & Navigation (`layouts/app.blade.php`)
- **Left:** PriceScout logo + wordmark linking to `/`.
- **Center (Desktop & Mobile Accordion):** Strictly the **5 parent departments** (`PC Components`, `Laptops`, `Mobile Phones`, `Tablets`, `Accessories`), each linking to `/department/{slug}`. Hover/focus (desktop) or expandable drawer (mobile) reveals:
  - Subcategories with icons & live counts for `PC Components` and `Accessories`.
  - Top brands from the DB with live counts for `Laptops`, `Mobile Phones`, and `Tablets`.
- **Right:** Compact live-autocomplete search bar on inner pages (hidden on `/` where the hero search bar is centered) + responsive mobile menu button.

### 2.2 Home Page (`/` — Search & Multi-Department Discovery)

The landing page keeps the search bar front-and-center while showcasing all 5 tech departments cleanly—with zero login or promotional clutter.

**Elements:**
- **Hero Section:** Heading (*"Compare Tech Prices Across 12 Stores"*), multi-department tagline, prominent search bar with **live autocomplete** (`/api/suggest`), multi-department quick-search chips (`headset under 5000`, `RTX 4060`, `iPhone 16`, `MacBook Air`, `Logitech H111`), and live catalog stats (`listings · products · stores · multi-store comparisons`).
- **Shop by Budget Strip:** Compact 1-row quick budget cards spanning departments (`Mobiles under Rs. 50,000`, `Laptops under Rs. 150,000`, `GPUs under Rs. 100,000`, `Headsets under Rs. 5,000`, `Mice under Rs. 3,000`).
- **5 Parent Category Showcase Sections:** Ordered `PC Components`, `Laptops`, `Mobile Phones`, `Tablets`, `Accessories`. Each section displays its live product count, inline clickable subcategory/brand pills, `"View all [Department] →"` link, and up to **8 compact product cards** (`<x-showcase-card>`) prioritizing multi-store comparisons & valid images, showing variant/PTA badges, store count, lowest PKR price, savings badge, and linking to `/product/{slug}`.
- **12 Active Stores Footer Strip & Minimal Footer:** Clickable store links with native currency tags (`PKR` / `GBP → PKR`).

**What is NOT on this page:** Login/signup buttons, user profiles, watchlists, ads, reviews, or checkout/cart controls.

---

### 2.3 Dedicated Department Pages (`/department/{department}`)

Clean landing pages for each parent department (`pc-components`, `laptops`, `mobiles`, `tablets`, `accessories`; 404 on invalid slugs).

- **Header & Sub-Navigation:** Breadcrumb (`Home / Department`), live product count, and horizontal Subcategory Bar (for `PC Components` & `Accessories`) or Top Brands Bar (for `Laptops`, `Mobile Phones`, `Tablets`).
- **Filter & Sort Bar:** Max Budget (PKR) + department-tuned quick budget presets, Brand select, Store select, **PTA Status filter** (shown on `mobiles` & `tablets`: All / PTA Approved / Non-PTA / JV Locked), `Compare 2+ stores only` toggle, and Sort (`Price: Low to High`, `Price: High to Low`, `Most Compared`).
- **Comparison Cards:** Paginated (`15` per page) using `<x-product-card>` with variant/PTA pills, `"Updated X ago"` freshness, and `/out/{listing}` Buy buttons.

---

### 2.4 Search Results (`/search`) & Live Autocomplete (`/api/suggest`)

Displayed after submitting a search query, clicking a category/budget shortcut, or applying filters.

**Layout:**
- **Global sticky header search** with **vanilla-JS live autocomplete** (`GET /api/suggest?q=...`, returning up to 6 matching products with keyboard navigation + `"Search all results"` link).
- **Responsive Filter Bar:** Department select, Category select, Max Budget (PKR) + quick presets, Brand select, Store select, PTA Status select, Sort selector, and `Compare 2+ stores only` toggle.
- **Removable Active Filter Chips** (`Department:`, `Category:`, `Budget:`, `Brand:`, `Store:`, `PTA:`) + one-click `Reset Filters`.
- **Product Comparison Cards** & **Context-Aware Empty State**.

---

### 2.5 Dedicated SEO Product Page (`/product/{slug}`) & Outbound Redirect (`/out/{listing}`)

- **SEO Product Page:** Breadcrumb (`Home / Department / Category / Product`), large product image, brand/model/variant/PTA badges, savings callout, full store-by-store comparison list ordered lowest-to-highest with `"Updated X ago"` freshness, related category products, and schema.org `Product` + `AggregateOffer` JSON-LD in `<head>`.
- **Outbound Tracking (`/out/{listing}`):** All **Visit Store / Buy** buttons route through `GET /out/{listing}`, atomically incrementing `outbound_clicks` and issuing a `302` redirect to `store_listings.product_url`.

---

### 2.6 Empty & Error States

| State | What the Visitor Sees |
|-------|----------------------|
| **No results** | Clean SVG empty state, *"No products found for '[query]'"*, one-click recovery buttons (`Remove Rs. X budget limit`, `Clear all filters`), and popular search chips. |
| **404 Page Not Found** | Custom branded `404` page (`errors/404.blade.php`) with the global sticky header, autocomplete search bar, links to the **5 parent departments**, and a "Back to Home" button. |
| **Store temporarily unavailable** | The store's listings are simply absent from results. Data from other stores displays normally. |
| **All stores down / empty DB** | Graceful fallback: *"We're updating our price data. Please try again shortly."* |

---

## 3. Key UI Components

### 3.1 Search Bar
- **Size:** Large and prominent—the most visually dominant element on the home page.
- **Behavior:** Auto-focus on page load. Submit on Enter key or button click.
- **Placeholder:** *"Search for a product… e.g., Logitech G502"*
- **Position:** Centered on home page; sticky/fixed at the top of the results page.

### 3.2 Sort Toggle
- **Default state:** "Price: Low → High" (active/highlighted).
- **Toggle option:** "Price: High → Low".
- **Style:** Simple pill buttons or segmented control. No dropdowns needed—there are only two options.
- **Behavior:** Clicking the toggle re-sorts the listings within each product card instantly.

### 3.3 Product Comparison Card

Each card represents one canonical product (brand + model) with listings from multiple stores.

```
┌─────────────────────────────────────────────────────────┐
│  [Product Image]                                         │
│                                                          │
│  Product Title (Brand + Model)                          │
│  Brand: Logitech  |  Model: G502 HERO                  │
│                                                          │
│  ┌─────────────────────────────────────────────────┐    │
│  │ 🏷️ LOWEST PRICE                                │    │
│  │ Store: Czone          Price: Rs. 8,500          │    │
│  │                        [ Visit Store / Buy → ]  │    │
│  └─────────────────────────────────────────────────┘    │
│  ┌─────────────────────────────────────────────────┐    │
│  │ Store: Daraz           Price: Rs. 9,200         │    │
│  │                        [ Visit Store / Buy → ]  │    │
│  └─────────────────────────────────────────────────┘    │
│  ┌─────────────────────────────────────────────────┐    │
│  │ Store: Mega.pk         Price: Rs. 9,800         │    │
│  │                        [ Visit Store / Buy → ]  │    │
│  └─────────────────────────────────────────────────┘    │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

**Card elements:**
| Element | Description |
|---------|-------------|
| Product image | Display image for the grouped product |
| Product title | Normalized brand + model name |
| Brand & model | Shown as metadata under the title |
| Store listing rows | One row per store, sorted by price |
| Lowest-price badge | Visual badge/highlight on the cheapest store row (e.g., green accent, "Lowest Price" label) |
| Price | Displayed in PKR with thousands separator (e.g., "Rs. 8,500") |
| Visit Store / Buy button | Primary action button on each row; opens the store's product page in a new tab |

### 3.4 Lowest-Price Badge
- Appears only on the store listing with the lowest price in a product group.
- **Style:** Green background accent or a small badge/label reading "Lowest Price" or "Best Price".
- Must be noticeable at a glance without being overwhelming.

### 3.5 Visit Store / Buy Button
- Present on **every** store listing row.
- **Label:** "Visit Store" or "Buy" (or "Visit Store →").
- **Behavior:** Opens the store's product page URL in a **new tab** (`target="_blank"`).
- **Style:** Clear, tappable (minimum 44×44px touch target on mobile), contrasting color.

---

## 4. Mobile-First Responsiveness Rules

### Design Approach
- **Mobile-first:** Design for small screens first, then enhance for larger screens.
- Use **Tailwind CSS responsive prefixes** (`sm:`, `md:`, `lg:`, `xl:`) for breakpoint-specific styles.

### Breakpoint Behavior

| Breakpoint | Layout Behavior |
|------------|----------------|
| **Mobile** (< 640px) | Single-column card layout. Full-width search bar. Store listing rows stack vertically. Touch-friendly button sizes. |
| **Tablet** (640px – 1024px) | Cards may display in a 2-column grid. Slightly more horizontal spacing. |
| **Desktop** (> 1024px) | Cards in 2–3 column grid or a comfortable single-column centered layout (max-width container). Search bar and sort controls on the same row. |

### Key Mobile Rules
1. **Search bar:** Full width, large touch target, no tiny input fields.
2. **Cards:** Single column, no horizontal scrolling.
3. **Buttons:** Minimum 44px height for tap targets (Apple HIG / WCAG guideline).
4. **Text:** Minimum 16px base font size to prevent mobile browser zoom.
5. **Prices:** Large and legible—the most important number on the card.
6. **No hover-dependent interactions:** Everything must work with tap.

---

## 5. Visual Style Guide (Preliminary)

| Aspect | Direction |
|--------|-----------|
| **Color palette** | Clean whites/light grays for background. A single accent color (e.g., green or blue) for the lowest-price badge and primary buttons. |
| **Typography** | System font stack or a clean sans-serif (Inter, Plus Jakarta Sans). Two weights: regular for body, semibold for prices and headings. |
| **Spacing** | Generous whitespace. Cards should breathe—no cramped layouts. |
| **Icons** | Minimal. Only where they add clarity (e.g., external link icon on the Visit Store button). |
| **Shadows/borders** | Subtle card shadows for depth. No heavy borders or gradients. |
