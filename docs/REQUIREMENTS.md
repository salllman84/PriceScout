# Requirements — PriceScout

## 1. Functional Requirements

### FR-1: Product Search
- Visitors can type a product name (keyword) into a prominent search bar on the home page.
- Search works immediately—no login, registration, or account required.
- The system queries the local database (not live store websites) for matching products.
- Partial and fuzzy keyword matches should return relevant results.

### FR-2: Daily Automated Scraping
- A background scheduler runs once daily to collect product data from each target store.
- Collected fields per listing: **product name, price, currency code, product image URL, direct product page URL, store identifier**.
- Each scraping run is logged with timestamp, status (success/failed), items processed, and error details.
- Scraping runs independently per store—one store failing does not block the others.

### FR-3: Product Grouping (Brand + Model Matching)
- The system normalizes product titles and extracts **brand** and **model number**.
- Listings from different stores that share the same brand + model are grouped under a single canonical product.
- Listings that cannot be confidently matched are displayed individually (never hidden).

### FR-4: Price Sorting & Multi-Currency Normalization
- Each store listing stores the **original price** in its native currency (PKR or GBP).
- A **normalized price in PKR** (the base currency) is computed using a configurable exchange rate so that cross-currency sorting is accurate.
- Search results are sorted **lowest normalized price to highest** by default.
- A toggle allows sorting **highest to lowest**.
- Both the original price (with currency symbol) and the PKR-equivalent are shown to the visitor.

### FR-5: Lowest-Price Highlight
- The store listing with the lowest **normalized price** within a product group is visually highlighted (e.g., badge, color accent).

### FR-6: Visit Store / Buy Button
- Every store listing displays a clear **Visit Store / Buy** button.
- Clicking the button opens the store's original product page in a **new browser tab**.
- PriceScout never handles checkout or payments—purchases happen entirely on the store's website.

---

## 2. Non-Functional Requirements

### NFR-1: Performance
- Search queries and comparison results must load within **2 seconds**.
- Database columns used for search and sorting must be properly **indexed**.

### NFR-2: Scraper Fault Isolation
- Each store has its own isolated scraper class.
- If a store's website is down or changes layout, that scraper logs the error and fails gracefully.
- Remaining stores continue scraping unaffected.

### NFR-3: Responsive Layout
- The UI must be fully responsive and usable on **desktop, tablet, and mobile** browsers.
- Mobile-first design approach using Tailwind CSS breakpoints.

### NFR-4: Maintainability
- One scraper class per store—adding a new store or updating selectors requires minimal code changes.
- Clean separation of concerns: scraping logic, matching logic, search/display logic, and scheduling are in distinct modules.

### NFR-5: Usability
- Zero-friction experience: search and compare without signing up.
- Clean, uncluttered interface focused solely on price comparison.

---

## 3. Target Category

**Computer Accessories** — keyboards, mice, headsets, monitors, webcams, USB hubs, cables, laptop stands, and similar peripherals.

> [!NOTE]
> The proposal explicitly limits scope to computer accessories. No other product categories will be supported.

---

## 4. Target Stores (Finalized)

A mix of **Pakistani** and **international** stores, selected based on scrapeability testing (HTTP accessibility, `robots.txt` compliance, and product data availability in raw HTML or structured data without JavaScript rendering).

### Confirmed Stores

| # | Store | URL | Country | Currency | Platform | Scraping Notes |
|---|-------|-----|---------|----------|----------|----------------|
| 1 | **Czone** | https://www.czone.com.pk | 🇵🇰 Pakistan | PKR | Custom ASP.NET | ✅ SSR HTML. Prices (`Rs. X,XXX`) and product links in raw HTML. Clean category URL structure (`/keyboard-pakistan-ppt.162.aspx`). `robots.txt` allows product pages. |
| 2 | **ZAH Computers** | https://zahcomputers.pk | 🇵🇰 Pakistan | PKR | Custom (non-WP) | ✅ SSR HTML. Prices (`Rs X,XXX`), product names, and brand info in raw HTML + JSON-LD structured data. Category URLs like `/category/keyboards`. |
| 3 | **JunaidTech** | https://junaidtech.pk | 🇵🇰 Pakistan | PKR | Custom | ✅ SSR HTML. Prices (`Rs. X,XXX`) and product names in raw HTML + JSON-LD. Clean product URLs (`/product/...`). Rich structured data with names. |
| 4 | **RB Tech & Games** | https://rbtechngames.com | 🇵🇰 Pakistan | PKR | WooCommerce (Flatsome) | ✅ `.product-small.box` cards with product names, URLs, images, and `<bdi>` PKR prices in SSR HTML. |
| 5 | **Overclockers UK** | https://www.overclockers.co.uk | 🇬🇧 UK | GBP | Demandware/Next.js | ✅ Rich JSON-LD `ItemList` structured data with name, price, image, URL, and `priceCurrency: GBP`. |
| 6 | **TechArc** | https://techarc.pk | 🇵🇰 Pakistan | PKR | WooCommerce (WoodMart) | ✅ `.wd-product` cards with titles, prices, and lazy-loaded images (`data-src`) in SSR HTML. `robots.txt` allows crawling (`Allow: /`). |
| 7 | **EezePC** | https://eezepc.com | 🇵🇰 Pakistan | PKR | WooCommerce (WoodMart) | ✅ `.wd-product` cards (40 items/page) across all computer peripheral categories. |
| 8 | **XcessoriesHub** | https://xcessorieshub.com | 🇵🇰 Pakistan | PKR | WooCommerce | ✅ `li.product` cards (up to 50 items/page) across keyboards, mice, headsets, speakers, and adapters. |

### Rejected Stores

| Store | URL | Reason for Rejection |
|-------|-----|---------------------|
| TechGlobe.pk | https://www.techglobe.pk | No prices found in raw HTML or structured data on category pages—likely fully JS-rendered. |
| B&H Photo Video | https://www.bhphotovideo.com | HTTP 403 on homepage—actively blocks non-browser requests. |
| Scan.co.uk | https://www.scan.co.uk | React SPA. Category URLs return 404. Minimal product data in SSR HTML. |
| Micro Center | https://www.microcenter.com | Cloudflare WAF block—returns HTTP 403 with "Sorry, you have been blocked" page. |
| PakByte | https://pakbyte.pk | HTTP 429 rate-limit blocks on Shopify collection and `products.json` endpoints. |
| XtremeHardware | https://xtremehardware.pk | JS-rendered catalog—raw HTML category pages contain no product listings. |

> [!IMPORTANT]
> **Multi-currency support required:** Stores 1–4 and 6–8 use PKR. Store 5 (Overclockers UK) uses GBP. The system stores original prices with currency codes and normalizes to PKR for accurate cross-currency sorting. See `docs/ARCHITECTURE.md` for schema details.
