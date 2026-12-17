# Gifts of Loves

An online shop for personalized and handmade gifts. See [ARCHITECTURE.md](ARCHITECTURE.md) for the full plan.

**Stack:** Laravel 12 · Filament 3 (admin panel) · MySQL 8 · Redis · Tailwind CSS.

> The architecture document says Laravel 11. We use Laravel 12 because Laravel 11 stopped receiving security fixes in 2026. The code and folder layout are the same.

## What is built so far: the admin panel (`/admin`)

| Area | Screens |
|---|---|
| **Dashboard** | Greeting hero with today's numbers, live order-journey pipeline, 30-day KPIs with sparklines, sales chart, category mix, fresh orders, low-stock list |
| **Sales** | Orders (tabs by stage, one-click "next step", bulk status update, photo indicator) · order page with journey stepper, items with customer texts and private photo thumbnails, timeline, payment and delivery cards · actions: update status, ship with tracking, photos ZIP, invoice and packing-slip PDFs, refund, team note, cancel · Customers (lifetime spend, block/unblock, order history, date of birth, "send birthday wish") · **Delivery team**: rider profiles, pincodes they cover (orders are assigned automatically by pincode unless the team picks a rider), delivery log, customer ratings · **open-box delivery** is set per product (Product → Open-box delivery: can it be opened at the door, optional own fee); an order can be open-box only when every gift in it allows it, and the fee is the highest among its gifts or the store fee from Settings |
| **Catalog** | Products (photos with drag-to-reorder, pricing with live discount and margin, personalization builder, live shop preview card, variants, duplicate) · Categories (tree, drag to reorder, products tab) · Collections (hand-picked with product cards, or rule-based with a live preview, e.g. "Under ₹299") · Attributes · Reviews (approve / hide) |
| **Rider app** (`/rider`) | Separate, phone-first sign-in for delivery partners (mobile number + password the team sets; turn on per rider under Delivery team → Rider app login). Each rider sees only their own orders: to deliver, coming up, done · one big button for the next step: Picked up → Start delivery → Delivered · couldn't deliver (reason), customer rejected it (open-box), brought back to studio, notes · call / WhatsApp / map buttons · cash-on-delivery amount to collect, confirmed before marking delivered · problems ping the team's bell in the admin |
| **Promotions** | Coupons (live ticket preview, all rules from §7.4, limit to products, categories or collections) · Automatic discounts · Shipping charges |
| **Content** | Home banners · Announcement bar (live preview) · Pages · FAQ |
| **Insights** | Reports: KPIs, best sellers, categories, coupon performance, CSV export |
| **Look & feel** | Every save, create, update and delete shows the shop's own toast (animated seal, timer ribbon, top centre); every "are you sure?" uses the same branded dialog (`AppServiceProvider::configureFeedback`, toast view in `resources/views/vendor/filament-notifications`). Side columns on edit and record pages stay in view and scroll on their own (`gol-aside`). |
| **System** | Settings (store and logo, GST and invoices, orders and stock, delivery and open-box, birthday wishes, emails, payment-key status) · Staff & roles · Activity log |

The **roles** from §3.3 are enforced: *Order Staff* see only orders, *Managers* see everything except settings, staff and the activity log, and the *Super Admin* sees everything.

## Run it locally

Requirements: PHP 8.3 (extensions `intl`, `zip`, `gd`, `pdo_mysql` or `pdo_sqlite`, `mbstring`, `fileinfo`), Composer, Node 20+.

```bash
composer install
cp .env.example .env          # for a quick try, set DB_CONNECTION=sqlite
php artisan key:generate
php artisan migrate --seed    # in APP_ENV=local this also adds demo products and orders
php artisan storage:link
npm install && npm run build
php artisan serve
```

Open http://localhost:8000/admin and sign in with `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env` (default `admin@giftsofloves.in` / `ChangeMe@123`, so **change it**).
Demo staff accounts (local only): `manager@giftsofloves.in` and `orders@giftsofloves.in`, both with password `password`.

Demo riders (local only) sign in at `/rider` with their mobile number and password `password`, e.g. `9842012345` (Karthik, Coimbatore).

Other useful commands:

```bash
php artisan admin:create             # add an admin interactively
php artisan queue:work               # sends emails, resizes images
php artisan schedule:work            # releases unpaid orders after 30 minutes, sends birthday wishes at 9 AM
php artisan test                     # opens every admin page as each role
php artisan db:seed --class=DemoSeeder   # demo data on a fresh database
```

## Where things live

```
app/Enums/                  OrderStatus (journey + allowed changes), roles, coupon types…
app/Models/                 Every table from ARCHITECTURE.md §10
app/Services/               OrderStatusService, ShippingService, RazorpayGateway,
                            InvoiceService, PhotoArchiveService
app/Filament/Resources/     Admin screens
app/Filament/Pages/         Dashboard, Reports, Settings, Announcement bar, Login
app/Filament/Widgets/       Dashboard widgets
resources/css/filament/admin/theme.css   The admin look (plum, rose & gold)
resources/views/filament/   Custom admin views (hero, journey, order items…)
resources/views/pdf/        Invoice and packing slip
```

## Next

Storefront (home, category, product with personalization, cart, checkout with Razorpay, My Account, tracking), following ARCHITECTURE.md §6.1 and §9.
