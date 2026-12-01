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

### FR-3: Product Grouping (Brand + Model + Variant + PTA Matching)
- The system normalizes product titles and extracts **brand**, **model number**, **variant key** (e.g., `8GB-256GB`, `16GB-512GB`, GPU VRAM `8GB`/`16GB`, PSU wattage `650W`/`750W`, SSD/RAM capacity), and **PTA status** (`pta_approved`, `non_pta`, `jv`, or `null`).
- Listings from different stores that share the same `(brand, model_number, variant_key, pta_status)` are grouped under a single canonical product with a unique URL `slug`.
- Differing variants or PTA approval tiers are strictly kept separate; listings that cannot be confidently matched are displayed individually (never hidden).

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

## 3. Target Departments & Categories (2-Level Taxonomy)

- **PC Components (`pc-components`):** `cpus`, `gpus`, `ram`, `ssds`, `motherboards`, `psus`, `cases`, `coolers`, `monitors`
- **Laptops (`laptops`):** `laptops`
- **Mobile Phones (`mobiles`):** `mobiles`
- **Tablets (`tablets`):** `tablets`
- **Accessories (`accessories`):** `keyboards`, `mice`, `headsets`, `mousepads`, `controllers`, `webcams`, `microphones`, `speakers`, `laptop-accessories`, `mobile-accessories`, `cables-hubs`

> [!NOTE]
> Expanded in Phase 7A (with explicit user approval) from accessories-only MVP into a 5-department consumer tech catalog (`23` canonical categories). Non-tech categories remain out of scope.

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
| 7 | **EezePC** | https://eezepc.com | 🇵🇰 Pakistan | PKR | WooCommerce (WoodMart) | ✅ `.wd-product` cards (up to 40 items/page) across components, laptops, tablets, mobile accessories, and peripherals. |
| 8 | **XcessoriesHub** | https://xcessorieshub.com | 🇵🇰 Pakistan | PKR | WooCommerce | ✅ `li.product` cards across keyboards, mice, headsets, speakers, adapters, mobile & laptop accessories. |
| 9 | **PriceOye** | https://priceoye.pk | 🇵🇰 Pakistan | PKR | Custom SSR | ✅ `.productBox` cards across mobiles, tablets, laptops, earbuds, speakers, power banks, and chargers (`?page=N`). |
| 10 | **Mega.pk** | https://www.mega.pk | 🇵🇰 Pakistan | PKR | Custom SSR | ✅ `.lap_thu_box` cards across mobiles, tablets, laptops, monitors, components, and accessories (`?page=N`, strips struck-through `.was` prices). |
| 11 | **Paklap** | https://www.paklap.pk | 🇵🇰 Pakistan | PKR | Magento 2 | ✅ `.product-item` cards across laptops, tablets, components, SSDs, RAM, and accessories (`?p=N`). |
| 12 | **Shophive** | https://www.shophive.com | 🇵🇰 Pakistan | PKR | Magento 2 | ✅ `.product-item` cards across iPhones, mobile phones, tablets, MacBooks, laptops, and accessories (`?p=N`). |

### Rejected Stores

| Store | URL | Reason for Rejection |
|-------|-----|---------------------|
| TechGlobe.pk | https://www.techglobe.pk | No prices found in raw HTML or structured data on category pages—likely fully JS-rendered. |
| B&H Photo Video | https://www.bhphotovideo.com | HTTP 403 on homepage—actively blocks non-browser requests. |
| Scan.co.uk | https://www.scan.co.uk | React SPA. Category URLs return 404. Minimal product data in SSR HTML. |
| Micro Center | https://www.microcenter.com | Cloudflare WAF block—returns HTTP 403 with "Sorry, you have been blocked" page. |
| PakByte | https://pakbyte.pk | HTTP 429 rate-limit blocks on Shopify collection and `products.json` endpoints. |
| XtremeHardware | https://xtremehardware.pk | JS-rendered catalog—raw HTML category pages contain no product listings. |
| Tejar.pk | https://www.tejar.pk | Tested laptop category URL (`/computers-tablets/laptops`) returned HTTP 404. |

> [!IMPORTANT]
> **Multi-currency support required:** Stores 1–4 and 6–12 use PKR. Store 5 (Overclockers UK) uses GBP. The system stores original prices with currency codes and normalizes to PKR for accurate cross-currency sorting. See `docs/ARCHITECTURE.md` for schema details.
