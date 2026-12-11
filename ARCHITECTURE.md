# Gifts of Loves: Online Gift Shop, Architecture & Plan

> Version 2 (2026-12-11), updated with the final tech stack
> Inputs: `idea.png` (page and category notes), `reference_link.txt` (beegiftshouse.com, leegifts.in)

**How to read this document**
- Sections 1–4 explain **the whole system in simple words**. Everyone should read these.
- Sections 5–9 explain **how each part works**, for developers.
- Sections 10–13 cover **database, code structure, security and launch**, for the developers who build it.

---

## 1. What are we building? (1-minute summary)

An online shop for **personalized and handmade gifts** (photo frames, name keychains, mini albums, calendars, hampers…).

- **Customers** can browse everything **without login** (like Amazon / Flipkart). They can type a name or upload photos for a gift, add to cart, **sign up when they want to buy**, pay online, and **track their delivery**.
- **Admin** (shop owner) logs into a separate **admin panel** to add products, images, prices, discounts and coupons, and to manage orders and delivery.

**Main advantage over the reference sites:** on those sites, customers must send photos on WhatsApp after ordering. In our shop, customers **enter the name and upload photos directly on the product page**, and can **track the order inside their account**.

**Technology in one line:** a **Laravel (PHP)** website with a **Filament** admin panel and a **MySQL** database on our own Linux server. Payments go through **Razorpay**, emails through **Resend**, and errors and visitor statistics through **Sentry** and **PostHog**.

---

## 2. The big picture

### 2.1 The system in 4 layers

```
┌─────────────────────────────────────────────────────────────────────┐
│  LAYER 1 ─ PEOPLE                                                   │
│                                                                     │
│     👤 Customer (phone / laptop)          🛠️ Admin (shop owner)      │
└───────────────┬──────────────────────────────────┬──────────────────┘
                │  https://giftsofloves.in         │  https://giftsofloves.in/admin
                ▼                                  ▼
┌─────────────────────────────────────────────────────────────────────┐
│  LAYER 2 ─ SCREENS  (what people see)                               │
│                                                                     │
│   🛍️ Storefront website              🖥️ Admin panel                  │
│   (Blade + Tailwind CSS)             (Filament)                     │
│   home, categories, product,         products, discounts, orders,   │
│   cart, checkout, my account         customers, banners, reports    │
└───────────────┬──────────────────────────────────┬──────────────────┘
                └──────────────┬───────────────────┘
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│  LAYER 3 ─ BRAIN  (Laravel application, business rules)             │
│                                                                     │
│  Login │ Products │ Cart │ Price & Coupons │ Checkout │ Orders │    │
│  Delivery │ Notifications │ Reports                                 │
│                                                                     │
│  + Background worker: sends emails, resizes images, cleans old data │
└──────┬──────────────────┬──────────────────┬────────────────────────┘
       ▼                  ▼                  ▼
┌─────────────────────────────────────────────────────────────────────┐
│  LAYER 4 ─ STORAGE  (where data is kept)                            │
│                                                                     │
│  🗄️ MySQL             ⚡ Redis                📁 Files               │
│  customers,           fast cache,           product images (public) │
│  products, orders     job queue,            customer photos (private)│
│                       sessions              → Cloudflare R2 later   │
└─────────────────────────────────────────────────────────────────────┘

           OUTSIDE SERVICES (connected over the internet)
  💳 Razorpay ─ payments      ✉️ Resend ─ emails & OTP     🚚 Shiprocket ─ delivery
  📊 PostHog ─ visitor stats  🐞 Sentry ─ error alerts     📱 MSG91 ─ SMS (Phase 2)
```

### 2.2 Simple explanation of each layer

| Layer | Simple meaning | Tools |
|---|---|---|
| **1. People** | Who uses the system | Customers, Admin/Staff |
| **2. Screens** | The pages they see and click | Blade + Tailwind CSS (shop), Filament (admin) |
| **3. Brain** | The rules: price calculation, who can see what, order steps | Laravel 11 (PHP 8.3) |
| **4. Storage** | Where everything is saved | MySQL (data), Redis (speed + jobs), file storage (images) |
| **Outside services** | Specialist companies we connect to instead of building it ourselves | Razorpay, Resend, Shiprocket, PostHog, Sentry |

---

## 3. Who can do what

### 3.1 Three types of users

| User | How they enter | What they can do |
|---|---|---|
| **Guest** (not logged in) | Just opens the website | See all products, prices, offers, images; search and filter; personalize; add to cart; track an order with order number + phone |
| **Customer** (logged in) | Sign up with email/phone + password + OTP | Everything a guest can, plus: checkout and pay, wishlist, my orders, track delivery, addresses, profile, reviews |
| **Admin / Staff** | Separate login at `/admin` | Manage products, images, prices, discounts, coupons, orders, delivery, customers, banners, reports |

### 3.2 Guest vs logged-in (like Amazon / Flipkart)

| Action | Guest | Customer |
|---|---|---|
| View home, categories, search, filter, sort | ✅ | ✅ |
| View full product details (images, price, MRP, discount %, options, reviews, delivery estimate) | ✅ | ✅ |
| Check delivery by pincode | ✅ | ✅ |
| Type name / upload photos for a gift | ✅ | ✅ |
| Add to cart | ✅ (saved 30 days in the browser) | ✅ (saved in the account) |
| Track order with order no. + phone | ✅ | ✅ |
| **Checkout / Buy Now** | 🔒 asks to login | ✅ |
| Apply coupon at checkout | 🔒 | ✅ |
| Wishlist ♡ | 🔒 asks to login | ✅ |
| Write a review | 🔒 | ✅ (only for products they bought) |
| My Orders, Addresses, Profile | 🔒 | ✅ |

**Login never loses the cart:** when a guest logs in at checkout, their cart (including uploaded photos) **moves into their account automatically** and they go straight back to checkout.

### 3.3 Admin roles

| Role | Access |
|---|---|
| **Super Admin** | Everything, including settings, staff and payment keys |
| **Manager** | Products, prices, discounts, orders, customers, content, reports |
| **Order Staff** | Orders and delivery only (view personalization, update status, add tracking) |

---

## 4. Final tech stack

### 4.1 What we use

| Part | Tool | Cost | Why this one |
|---|---|---|---|
| **Main framework** | Laravel 11 (PHP 8.3) | Free | Login, queues, emails, validation and file upload built in; fits our Linux server |
| **Admin panel** | Filament 3 | Free | Ready-made admin screens (tables, forms, image upload), which saves weeks of work |
| **Shop pages** | Blade + Tailwind CSS + Alpine.js / Livewire | Free | Fast on mobile, good for Google search and WhatsApp/Instagram link previews |
| **Login / Sign-up** | Laravel built-in auth (Breeze / Fortify) | Free | Customer data stays in **our** database; no outside dependency |
| **OTP** | Email OTP via Resend (MVP) → SMS OTP via MSG91 (Phase 2) | Free → about ₹0.2 per SMS | Indian customers expect mobile OTP; start with email to keep it free |
| **Database** | MySQL 8 | Free | Reliable for orders and money |
| **Cache & job queue** | Redis (installed on our own server) | Free | Faster and unlimited, unlike a hosted Redis |
| **Payments** | **Razorpay** | About 2% per transaction | UPI, cards, netbanking, wallets; made for India |
| **Emails** | **Resend** | Free up to about 3,000/month (100/day) → $20/month | Order confirmations, OTP, invoices |
| **Visitor analytics** | **PostHog** | Free up to about 1M events/month | See where customers drop off (product → cart → checkout → paid) |
| **Error tracking** | **Sentry** | Free (about 5k errors/month) | Alerts us when something breaks on the live site |
| **Image storage** | Server disk (MVP) → **Cloudflare R2** | Free up to 10 GB | Product images + private customer photos |
| **Delivery** | Manual tracking number (MVP) → **Shiprocket** | Pay per shipment | Courier booking, labels, live tracking |
| **PDF invoices** | laravel-dompdf | Free | GST invoice download |
| **Search** | MySQL full-text (MVP) → Meilisearch (later) | Free | Product search |
| **Server** | Linux server (Ubuntu + Nginx + PHP-FPM + Supervisor) | About ₹400–1,000/month | Hosts everything |
| **HTTPS** | Let's Encrypt | Free | Secure padlock 🔒 |
| **Domain** | .in / .com | About ₹800–1,200/year | Shop address |

> Free-tier limits and prices change. Confirm them on each provider's pricing page before signing up.

### 4.2 Tools we considered and did NOT choose

| Tool | Decision | Reason |
|---|---|---|
| Stripe | ❌ Use Razorpay | Stripe is invite-only for new Indian businesses and has weak UPI support |
| Clerk | ❌ Use Laravel auth | Built for JavaScript apps; no official Laravel package; customer data would live outside our database |
| Upstash Redis | ❌ Use local Redis | Made for serverless hosting; our queue worker would use up the free limit quickly; local Redis is free and faster |
| Pinecone | ❌ Not needed | A vector database is for AI search or chatbots; not needed for a gift shop. Revisit only if we add an AI gift-finder |

### 4.3 Estimated running cost at launch
```
Server           ₹400 – 1,000 / month
Domain           ~₹100 / month (paid yearly)
Razorpay         ~2% of each payment (only when we earn)
Shiprocket       per shipment (can be added to the shipping charge)
Everything else  ₹0 on free tiers
──────────────────────────────────────────
Fixed cost       ≈ ₹500 – 1,100 / month
```

---

## 5. How the main flows work (step by step)

### 5.1 Customer buys a gift

```
 Browse ──► Product page ──► Personalize ──► Add to cart ──► Checkout
 (no login)  (no login)      (name/photo)    (no login)         │
                                                                ▼
                                                    Logged in? ──No──► Login / Sign-up + OTP
                                                        │                    │
                                                       Yes ◄── cart merged ──┘
                                                        ▼
                         Choose address ──► Apply coupon ──► See final total
                                                        ▼
                                          Pay with Razorpay (UPI / card)
                                                        ▼
                                 Server verifies payment ──► Order CONFIRMED
                                                        ▼
                           Email to customer ✉️  +  Alert to admin 🔔
```

### 5.2 Admin adds a product

```
Admin login ──► Products ──► New product
   1. Name, description, category, collections (e.g. "Valentine's Day Edition")
   2. Price + MRP (strike-through) + GST %
   3. Upload images (drag to reorder) → system auto-creates small/medium/large sizes
   4. Variants (optional): Size 4×6 / 6×8, Gift box yes/no, each with its own price and stock
   5. Personalization fields (optional): "Name" (text, max 12 letters), "Photos" (upload 1–10)
   6. Stock or "Made to order (ready in 3 days)"
   7. Save as Draft or Publish ──► visible on the shop immediately
```

### 5.3 Admin creates a discount

```
Option A ─ Sale price:     set MRP ₹499, price ₹349 → shop shows ₹̶4̶9̶9̶ ₹349 (30% off)
Option B ─ Auto discount:  "10% off all Keychains, 1–14 Feb" → applied automatically
Option C ─ Coupon code:    "LOVE20" = 20% off, max ₹200, min order ₹999,
                           valid till 14 Feb, 1 use per customer
```

### 5.4 Order journey (status) and delivery tracking

```
 ✅ Confirmed ─► 📸 Waiting for photos* ─► 🎨 Being made ─► 📦 Ready to ship
                                                                │
       🏠 Delivered ◄── 🛵 Out for delivery ◄── 🚚 Shipped ◄────┘
                                               (courier + tracking no.)

 * only if the customer has not uploaded the required photos yet
 ❌ Cancel allowed until "Being made"  ·  💸 Refund via Razorpay
```

- Every status change is **saved with date and time** and the customer gets an **email** (SMS/WhatsApp in Phase 2).
- **Customer tracking page** (`My Orders → Track`) shows a timeline like this:
  ```
  ● Order confirmed       10 Feb, 11:20 AM
  ● Being made            10 Feb, 4:00 PM
  ● Shipped (DTDC AWB 123456789)   12 Feb, 10:15 AM   [Track on courier site]
  ○ Out for delivery
  ○ Delivered             Expected: 15 Feb
  ```
- **MVP:** the admin types the courier name and tracking number.
  **Phase 2:** Shiprocket books the courier and updates the status automatically.

### 5.5 Customer profile

```
My Account
├── My Orders ──► order details · track · download invoice · cancel · upload missing photos
├── Addresses ──► add / edit / delete / set default
├── Wishlist
├── Profile   ──► name, email, phone (re-verify with OTP if changed), photo
└── Change password · Logout
```

---

## 6. Website pages (sitemap)

### 6.1 Customer website (from the notes in `idea.png`)

```
🏠 Home (Gifts of Loves)
│   banner slider · shop by category · best sellers · new arrivals
│   Valentine's Day Edition · Under ₹299 · reviews · FAQ · newsletter
│
📂 Categories
│   ├── Calendars (2027)
│   ├── Photo Frames ── Mini Photo Frames
│   ├── Mini Albums
│   ├── Keychains ── Photo Keychains ── Wooden Name Keychains
│   ├── Name Bracelets
│   ├── Leather Name-Customized
│   ├── Hampers
│   ├── Vintage Gifts
│   └── 2027 Planners
│   Seasonal collection: Valentine's Day Edition
│
🎁 Product page ─ 🔍 Search ─ 🛒 Cart ─ 💳 Checkout ─ ✅ Thank-you page
📞 Contact ─ 📄 About · FAQ · Shipping · Refund · Privacy · Terms
🔐 Sign up · Login · OTP · Forgot password
👤 My Account (orders, tracking, addresses, wishlist, profile)
🚚 Track order (order no. + phone, no login needed)
```

### 6.2 Admin panel (`/admin`)

```
📊 Dashboard ─ today's sales, new orders, orders by status, low stock
🎁 Catalog ─ Products · Categories · Collections · Attributes (size, colour…)
🏷️ Promotions ─ Coupons · Automatic discounts · Shipping charges
📦 Orders ─ list & filters · details + customer photos (download ZIP) ·
            change status · add tracking · invoice / packing slip · refund
👥 Customers ─ list · order history · block / unblock
⭐ Reviews ─ approve / hide (Phase 2)
🖼️ Content ─ Home banners · Announcement bar · Pages · FAQ
📈 Reports ─ sales, top products, coupon usage (CSV export)
⚙️ Settings ─ store info, GST, Razorpay keys, shipping, email templates
🔑 Staff & Roles
```

---

## 7. Feature details (for developers)

### 7.1 Login & sign-up
- **Sign-up:** name, email, mobile, password → **OTP** to email (MVP) or SMS (Phase 2) → account active.
- **Login:** email or mobile + password. Locked for a few minutes after 5 wrong tries.
- **Forgot password:** reset link or OTP.
- **Guest cart:** identified by a secure `cart_token` cookie. On login, `CartService::mergeGuestCart()` moves items and photos into the user's cart (same item → quantities added).
- **Admin login:** separate table (`admins`) and guard; optional 2-step verification; every admin action is logged.
- **Route protection:** shop pages have **no login check**. Only `/checkout*`, `/account/*` and wishlist actions use the `auth` middleware.

### 7.2 Products
- Fields: name, slug, SKU, descriptions, category + extra categories, collections, tags, price, MRP, cost price, GST %, weight/size (for shipping), stock, status (draft/active/archived), featured, SEO title/description.
- **Images:** many per product, reorder, primary image, alt text. Auto-converted to **WebP** in 300 / 800 / 1600 px.
- **Variants:** size, material, gift box… each with its own SKU, price, stock, image.
- **Made to order:** no stock limit, shows "Ready in X days".

### 7.3 Personalization (our key feature)

| Field type | Example | Settings |
|---|---|---|
| Text | "Name on bracelet" | max letters, required |
| Long text | "Message for the card" | max letters |
| Photo upload | "Photos for the album" | min/max files, max 10 MB, jpg/png/heic |
| Choice | "Font style" | options, each with optional extra price |
| Date | "Anniversary date" | – |

- Photos are saved in **private storage** (no public link). Only the customer and the admin can open them.
- Admin order page: all names and texts + a **"Download all photos (ZIP)"** button.
- Photos missing → order status **"Waiting for photos"** → customer uploads from My Orders.
- Guest photos not used in an order within 7 days are deleted automatically.
- Phase 2: **design approval**. The admin uploads a preview, and the customer approves it or asks for changes.

### 7.4 Price calculation (always on the server, never in the browser)

```
Item price      = variant price (or product price) + extra option prices
Line total      = item price × quantity
Subtotal        = sum of line totals − automatic discounts
Coupon          = coupon discount on eligible items (respects max cap)
Shipping        = shipping rule (e.g. free above ₹999)
GST             = included in price (default) or added (setting)
─────────────────────────────────────────────
Grand total     = Subtotal − Coupon + Shipping (+ GST if not included)
```
- **One coupon per order.** It combines with a sale price only if the coupon allows it.
- Coupon settings: code, % / fixed / free shipping, value, max discount, minimum order, start/end date, total uses, uses per customer, first order only, specific products/categories, exclude sale items, on/off.
- Prices are **copied into the order** when it is placed, so later price changes don't affect old orders.

### 7.5 Checkout & payment (Razorpay)
1. Customer clicks **Place order** → order saved as **Pending payment**, stock reserved.
2. Razorpay payment window opens (UPI / card / netbanking / wallet).
3. Payment success → **server checks Razorpay's signature** (and the webhook confirms it) → order **Confirmed** → emails sent.
4. Payment failed or abandoned → after 30 minutes, stock is released and the order is marked **Payment failed**.
5. COD is off by default. It can be enabled per product (never for personalized items).

### 7.6 Notifications (sent in the background through the queue)

| Event | Email (Resend) | SMS / WhatsApp (Phase 2) |
|---|---|---|
| Sign-up OTP / Welcome | ✅ | ✅ |
| Order confirmed + invoice | ✅ | ✅ |
| Photos needed | ✅ | ✅ |
| Shipped + tracking link | ✅ | ✅ |
| Delivered + review request | ✅ | – |
| Cancelled / refunded | ✅ | ✅ |
| Admin: new order, low stock | ✅ | – |

### 7.7 Analytics & monitoring
- **PostHog** tracks key events: `product_viewed`, `added_to_cart`, `checkout_started`, `payment_completed`. A funnel shows where customers leave. Mention it in the privacy policy.
- **Sentry** catches errors on the live site (PHP + browser) and emails the developers.

---

## 8. Reference site comparison

| Feature | beegiftshouse.com | leegifts.in | Gifts of Loves |
|---|---|---|---|
| Platform | Shopify | Shopify | Custom Laravel |
| Name/photo on product page | ❌ (WhatsApp after order) | ❌ (WhatsApp/email after order) | ✅ |
| Order tracking | Email only | Email/SMS only | ✅ Tracking page in account |
| COD | ❌ | ❌ for custom items | Optional per product |
| Sale price + strike-through | ✅ | ✅ | ✅ |
| "Under ₹299" / occasion collections | ✅ | ✅ (by relationship) | ✅ |
| Gift box option | ✅ | Hamper variants | ✅ Variants |
| Reviews | – | ✅ | ✅ Phase 2 |
| FAQ, policies, WhatsApp button | ✅ | ✅ | ✅ |

---

## 9. Main web addresses (routes)

```
PUBLIC (no login)
/                         Home
/category/{slug}          Category list (filter, sort)
/collection/{slug}        Collection (e.g. valentines-day-edition)
/product/{slug}           Product page
/search?q=                Search
/cart                     Cart
/track                    Track order with order no. + phone
/page/{slug}  /contact    Info pages
/register /login /verify-otp /forgot-password

CUSTOMER (login needed)
/checkout                 Checkout + Razorpay
/order/{number}/thank-you
/account                  Dashboard
/account/orders/{number}  Details · track · invoice · cancel · upload photos
/account/addresses   /account/profile   /account/wishlist

ADMIN
/admin/...                Filament screens (products, orders, coupons…)

SYSTEM (called by outside services)
/webhooks/razorpay        Payment confirmed / failed / refunded
/webhooks/shiprocket      Delivery status updates (Phase 2)
```

---

## 10. Database design

### 10.1 Simple view: the main tables and how they connect

```
                         ┌────────────┐
                         │ categories │ (tree: Keychains → Photo Keychains)
                         └─────┬──────┘
                               │ many-to-many
┌─────────────┐        ┌──────▼──────┐        ┌──────────────────────────┐
│ collections ├────────┤  products   ├────────┤ product_images           │
└─────────────┘        └──┬───────┬──┘        │ product_variants         │
                          │       │           │ personalization_fields   │
                          │       │           └──────────────────────────┘
   ┌──────────┐     ┌─────▼────┐  │
   │  users   ├─────┤  carts   │  │
   └─┬──┬──┬──┘     └──────────┘  │
     │  │  │                      │
     │  │  └── addresses          │
     │  │                         │
     │  └───────┐                 │
     │     ┌────▼─────┐    ┌──────▼──────┐    ┌────────────────────────────┐
     │     │  orders  ├────┤ order_items ├────┤ order_item_personalizations│
     │     └─┬──┬──┬──┘    └─────────────┘    │ (names, texts, photo paths)│
     │       │  │  │                          └────────────────────────────┘
     │       │  │  └── order_status_history (timeline)
     │       │  └───── payments, refunds (Razorpay)
     │       └──────── shipments ── shipment_events (tracking)
     │
     └── wishlists, reviews

 coupons ── coupon_redemptions ── orders
 admins (separate from users) · banners · pages · faqs · settings
```

### 10.2 Table list with columns

All tables have `id`, `created_at` and `updated_at`. Money is `DECIMAL(10,2)` in INR.

**Users & login**
```
users            name, email, phone, password, email_verified_at, phone_verified_at,
                 avatar, status(active|blocked), deleted_at
admins           name, email, password, role, two_factor_secret, last_login_at
otp_codes        identifier, code_hash, purpose(signup|login|reset), expires_at, attempts, used_at
addresses        user_id, name, phone, line1, line2, landmark, city, state, pincode,
                 type(home|work|other), is_default
```

**Products**
```
categories       parent_id, name, slug, image, description, sort_order, is_active, seo fields
collections      name, slug, type(manual|rule), rules(JSON e.g. {"price_lte":299}),
                 banner_image, starts_at, ends_at, is_active
products         name, slug, sku, short_description, description, primary_category_id,
                 price, compare_at_price, cost_price, gst_rate, weight_grams, dimensions,
                 is_made_to_order, production_days, track_stock, stock_qty, allow_cod,
                 is_featured, status(draft|active|archived), seo fields, avg_rating, review_count
category_product / collection_product / tags / product_tag
product_images   product_id, variant_id, path, alt, sort_order, is_primary
attributes       name                       (Size, Material, Gift Box)
attribute_values attribute_id, value        (4×6, Wood, With box)
product_variants product_id, sku, price, compare_at_price, stock_qty, is_active
variant_attribute_value   variant_id, attribute_value_id
personalization_fields    product_id, label, type(text|textarea|photo|select|date),
                 is_required, max_length, min_files, max_files, options(JSON), sort_order
```

**Cart & wishlist**
```
carts            user_id (empty for guests), cart_token, coupon_id, expires_at
cart_items       cart_id, product_id, variant_id, qty
cart_item_personalizations   cart_item_id, field_id, value_text, file_paths(JSON)
wishlists        user_id, product_id
```

**Discounts**
```
coupons          code, type(percent|fixed|free_shipping), value, max_discount, min_order_value,
                 starts_at, ends_at, usage_limit, per_user_limit, first_order_only,
                 applies_to(all|products|categories), exclude_sale_items,
                 stackable_with_auto, is_active, times_used
coupon_product / coupon_category
coupon_redemptions   coupon_id, user_id, order_id, discount_amount
auto_discounts   name, type(percent|fixed), value, scope(all|category|product), scope_ids(JSON),
                 starts_at, ends_at, priority, is_active
```

**Orders, payments, delivery**
```
orders           order_number (GOL-2026-000123), user_id, status, subtotal, discount_total,
                 coupon_code, coupon_discount, shipping_total, tax_total, grand_total,
                 payment_method(razorpay|cod), payment_status, shipping_address(JSON copy),
                 billing_address(JSON copy), customer_note, admin_note,
                 placed_at, delivered_at, cancelled_at
order_items      order_id, product_id, variant_id, product_name, variant_label, sku, image,
                 unit_price, qty, discount, tax_rate, tax_amount, line_total
order_item_personalizations   order_item_id, field_label, type, value_text, file_paths(JSON)
order_status_history          order_id, from_status, to_status, note, changed_by, notify_customer
payments         order_id, razorpay_order_id, razorpay_payment_id, amount, status, method, raw_response
refunds          order_id, payment_id, amount, reason, razorpay_refund_id, status
invoices         order_id, invoice_number, pdf_path, issued_at
shipping_rules   name, type(flat|free_above|zone), amount, threshold, pincode_prefixes, is_active
shipments        order_id, courier_name, awb_number, tracking_url, provider(manual|shiprocket),
                 provider_shipment_id, label_url, status, shipped_at, expected_delivery_at, delivered_at
shipment_events  shipment_id, status, location, description, event_time
```

**Content & system**
```
banners          title, image, mobile_image, link, position, sort_order, starts_at, ends_at, is_active
pages            title, slug, content, is_active
faqs             question, answer, sort_order
reviews          product_id, user_id, order_item_id, rating, title, body, images, status
settings         key, value   (store name, GST no., WhatsApp no., COD on/off…)
newsletter_subscribers   email, phone
activity_log     who changed what in the admin panel
```

---

## 11. Code folder structure (Laravel)

```
giftshop/
├── app/
│   ├── Enums/                 OrderStatus, PaymentStatus, CouponType, FieldType
│   ├── Models/                User, Admin, Product, Category, Order, Coupon …
│   ├── Services/              ← the "brain"; each file does one job
│   │   ├── CartService.php            add / update / merge guest cart
│   │   ├── PriceCalculator.php        ONLY place where totals are calculated
│   │   ├── CouponValidator.php        is this coupon allowed?
│   │   ├── CheckoutService.php        create order, reserve stock
│   │   ├── OrderStatusService.php     allowed status changes + history + notify
│   │   ├── RazorpayGateway.php        create payment, verify, refund
│   │   ├── ShippingService.php        manual / Shiprocket
│   │   └── OtpService.php             create & check OTP
│   ├── Http/Controllers/
│   │   ├── Shop/              Home, Category, Product, Search, Cart, Checkout, Track
│   │   ├── Account/           Orders, Addresses, Profile, Wishlist
│   │   ├── Auth/              Register, Login, Otp, Password
│   │   └── Webhooks/          RazorpayWebhook, ShiprocketWebhook
│   ├── Filament/Resources/    admin screens (ProductResource, OrderResource …)
│   ├── Jobs/                  ResizeImage, ReleaseUnpaidStock, CleanGuestUploads
│   ├── Notifications/         OrderConfirmed, OrderShipped, PhotosNeeded …
│   └── Policies/              customers can see only their own orders
├── database/migrations/       table definitions
├── resources/views/
│   ├── layouts/   components/ (product-card, price, status-timeline)
│   ├── shop/      account/    auth/    emails/    pdf/invoice
├── routes/web.php             all web addresses
├── storage/app/private/       customer photos (not public)
├── tests/                     price, coupon, checkout, order status tests
└── .env                       secret keys (never upload to git)
```

---

## 12. Security checklist

| Risk | Protection |
|---|---|
| Stolen passwords | Passwords hashed (bcrypt); OTP hashed, expires in 5 min, max 5 tries |
| Password guessing | Rate-limit login, OTP and coupon attempts |
| Fake prices from the browser | All prices and totals calculated **on the server only** |
| Fake payment success | Verify the Razorpay **signature** + **webhook secret**; ignore duplicate webhooks |
| Customer photos leaking | **Private storage**, opened only by owner/admin with expiring links; remove GPS (EXIF) data |
| Malicious uploads | Check file type and size; re-save images |
| Seeing someone else's order | Laravel policies: customers see **only their own** orders and addresses |
| Form attacks | CSRF protection + validation on every form (Laravel built-in) |
| Admin misuse | Separate login, roles, activity log, optional 2-step login |
| Data loss | Daily database + file backups to another location |
| Secret keys exposed | Keys only in `.env`; HTTPS everywhere |

---

## 13. Server setup & launch

```
Server:     Ubuntu + Nginx + PHP 8.3-FPM + MySQL 8 + Redis
Workers:    Supervisor keeps "php artisan queue:work" running (emails, images)
Scheduler:  cron → "php artisan schedule:run" every minute (release stock, cleanup)
HTTPS:      Let's Encrypt (Certbot)
Setup:      local (developer laptop) → staging (test site) → production (live)
Deploy:     git pull → composer install → migrate → npm run build → optimize → restart workers
Backups:    nightly database + files, keep 14 days, stored off the server
Monitoring: Sentry (errors) + PostHog (visitors) + uptime check
```

**Performance & SEO:** WebP images with lazy loading; Redis cache for home page and menus; database indexes on slug, status, order_number, user_id; SEO-friendly URLs, meta tags, `sitemap.xml`, Open Graph images for WhatsApp/Instagram sharing, Google Product schema; mobile-first design (most visitors will come from Instagram on phones).

---

## 14. Roadmap

### Phase 1: MVP (launch) ✅ needed to open the shop
1. Project setup, customer + admin login, roles
2. Categories, products, images, variants, personalization fields
3. Shop pages: home, category, product (with personalization), search
4. Cart (guest + merge on login), sale prices, coupons, auto discounts, shipping charges
5. Checkout + Razorpay + stock reservation
6. Admin orders: status updates, photo ZIP download, manual tracking number, invoice PDF
7. My Account: orders, tracking timeline, addresses, profile, password
8. Emails (Resend), CMS pages, banners, FAQ, contact, WhatsApp button
9. PostHog + Sentry, security checks, tests, go live

### Phase 2: Growth
- Shiprocket (auto courier booking + live tracking + pincode check)
- SMS OTP (MSG91) and SMS/WhatsApp order updates
- Reviews with photos, design-approval flow, related products
- Reports dashboard, Google login

### Phase 3: Scale
- Live preview of name/photo on the product
- Meilisearch, Cloudflare R2 + CDN
- Abandoned-cart reminders, referral coupons, loyalty points
- Gift message + scheduled delivery date
- Mobile app using the same backend (add an API)

---

## 15. Open questions for the team

1. **"2027 plans"** in the notes: are these **2027 planners** (diaries), or a 2027 product range?
2. **"Gifts of Loves"**: is this the **store name/brand** or a homepage section?
3. **COD**: allow for non-personalized items, or prepaid only?
4. **Delivery area**: India only, or international too?
5. **GST**: are we registered? Show prices including GST?
6. **Returns**: policy for personalized items (usually only damaged or wrong items)?
7. **Domain name**: which one should we buy?
