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

### 2.1 Home Page (Search Page)

The landing page. Minimal, centered layout—similar to a search engine home page.

**Elements:**
- **Logo / Brand name** — "PriceScout" centered at the top.
- **Tagline** — One line: e.g., *"Compare prices across Pakistani online stores"*.
- **Search bar** — Large, prominent, centered. Auto-focus on page load. Placeholder text: *"Search for a product…"*.
- **Search button** — Clear call-to-action next to or below the search bar.
- **Footer** — Minimal: project credit, nothing more.

**What is NOT on this page:** Navigation menus, featured products, category browsing, login buttons, promotional banners.

---

### 2.2 Search Results / Comparison View

Displayed after the visitor submits a search query.

**Layout:**
- **Search bar** — Persists at the top so the visitor can refine or start a new search.
- **Result count** — e.g., *"12 products found for 'mechanical keyboard'"*.
- **Sort toggle** — Default: "Lowest to Highest". One-click toggle to "Highest to Lowest".
- **Product comparison cards** — The main content area (see Section 3 for card details).
- **Empty state** — Friendly message if no results match the query (see Section 2.3).

**Grouped product display:** Each canonical product (matched by brand + model) is a card. Inside the card, individual store listings are shown in price-sorted order.

---

### 2.3 Empty & Error States

| State | What the Visitor Sees |
|-------|----------------------|
| **No results** | Friendly message: *"No products found for '[query]'. Try a different search term."* |
| **Store temporarily unavailable** | The store's listings are simply absent from results (no scary error messages). Data from other stores still displays normally. |
| **All stores down** | Graceful fallback: *"We're updating our price data. Please try again shortly."* |
| **Server error** | Generic friendly error page with a "Try again" button. |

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
