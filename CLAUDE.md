# Gifts of Loves: project rules

Laravel 12 + Filament 3 (admin at `/admin`, rider app at `/rider`) + Livewire 3 / Alpine + Tailwind. How to run it: [START.md](START.md). Plan: [ARCHITECTURE.md](ARCHITECTURE.md).

Follow these performance rules in every change. When you edit code, apply them to the code you touch, and mention any violations you see nearby, even if you don't fix them.

## 1. Find and fix every N+1 query

- Eager-load every relation a loop, Blade view, API response or Livewire component reads: use `->with([...])`, `->withCount()`, `->withSum()` or `->loadMissing()`.
- **Filament tables:** eager-load in `modifyQueryUsing(fn ($query) => $query->with([...]))`, or use `->counts()` / `->sum()` on columns. Never call a relation inside `formatStateUsing`, `getStateUsing` or `description` without eager-loading it.
- **Livewire:** load relations in `mount()` or a `#[Computed]` property, not in the view.
- Never run a query inside `@foreach`, `map()` or `each()`. Load the data once beforehand, then key it with `keyBy()`.
- To check a page, count queries with `DB::listen` or `DB::enableQueryLog()` in a test (see `tests/Feature/PerformanceRulesTest.php`).
- `Model::preventLazyLoading()` is on outside production ([AppServiceProvider](app/Providers/AppServiceProvider.php)). A lazy-loaded relation fails the tests, and is logged as an `N+1 query` warning in `storage/logs/laravel.log` while developing.
- Values asked for several times per request (Filament navigation badges, lookups in form closures) are wrapped in `once()` or a per-request array.

## 2. Index the columns you search and sort by

- Every column used in `where`, `orderBy`, `join`, a unique lookup (slug, order_number, phone, email) or a Filament `->searchable()` / `->sortable()` column needs an index.
- Use a composite index when queries filter and sort together, for example `['is_active', 'sort_order']` or `['status', 'created_at']`. Put the equality column first.
- Foreign keys: MySQL/MariaDB index them automatically; SQLite and PostgreSQL don't. Index a foreign key yourself only on those drivers, or with a composite index that starts with it (see `database/migrations/2026_12_18_000100_add_performance_indexes.php`).
- `LIKE '%word%'` search can't use an ordinary index; don't add one for search-only columns.
- Add indexes in a **new** migration. Never edit a migration that has already run.

## 3. Cache the data that rarely changes

- Cache settings, the category menu, collections, pages, banners, the announcement bar, FAQs and the home page's category tiles and reviews.
- Shipping rules, automatic discounts and collection prices feed checkout totals, so they are only kept for one request (`PriceCalculator`'s memo), never across requests.
- Use [app/Support/ShopCache.php](app/Support/ShopCache.php): add a key constant, list its source models in `SOURCES` (cleared on `saved`/`deleted`), and read it with `ShopCache::remember()`. Settings use the same idea in [app/Models/Setting.php](app/Models/Setting.php).
- Read caches through `Cache::memo()` (as `ShopCache::remember()` does) so a page reads each key once, not once per call.
- Drag-to-reorder and other bulk `update()` queries skip model events. Admin list pages for cached data use the `ClearsShopCacheOnReorder` trait.
- Cache whole rows and apply date windows (`starts_at` / `ends_at`) in PHP on each request, so scheduled banners and collections switch on time.
- Every cache needs a constant key and must be cleared when the source data changes. A timeout alone is not enough.
- Never cache per-customer data (cart, orders, account) under a shared key, and never cache stock levels or prices used at checkout.

## 4. Lazy-load every image below the fold

- Below-the-fold `<img>` tags (product grids, listings, reviews, footer, cart thumbnails) get `loading="lazy" decoding="async"`.
- The first visible image (home hero banner, main product photo, logo) gets `fetchpriority="high"` and **not** `loading="lazy"`.
- Always set `width` and `height` (or a fixed `aspect-*` class) so the page doesn't shift as images load.
- Leave PDF views (`resources/views/pdf/`) alone: dompdf ignores lazy loading.

## 5. Optimistic UI: update the screen before the server answers

- For quick actions (cart quantity +/−, remove item, wishlist, option chips, address choice), update the screen immediately with Alpine, then call the server with `$wire.method()`.
- Reuse the components in [resources/js/app.js](resources/js/app.js): `cartLine`, `buyQty` and `pickOne`. The server renders its saved value in a `data-*` attribute; when the call finishes, the screen takes that value, which also undoes a refused change. For selected states, bind `aria-pressed` / `aria-checked` and style them with Tailwind `aria-*` variants, not server-side `@class`, so the first render is already correct.
- If the server refuses, put the screen back the way it was and show a message (the existing toasts).
- Server methods must still check every value the page sends (e.g. `ProductBuyBox::updatedQty()` keeps quantity within stock).
- The server stays the source of truth for prices, totals, discounts and stock. Show the optimistic value, then replace it with the server's numbers when the response arrives.
- **Don't** use optimistic UI for payment, placing an order, applying a coupon, or order status changes. Show a loading state (`wire:loading`) instead.
