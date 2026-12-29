# AGENTS.md — TechStore E-commerce (Laravel + Next.js)

> Source of truth for every AI agent and developer working in this repository.
> Read it fully before writing code. If a task conflicts with this file, stop and ask; if you change an architectural decision, update this file in the same change.

---

## 0. Project overview

**TechStore** is a Vietnamese e-commerce website selling **technology products** (laptops, mice, keyboards, graphics cards, CPUs, RAM, SSDs, monitors, accessories...).
It has two areas:

1. **Storefront** for Guests (not logged in) and Members (logged in): browse, search, cart, checkout, order history, wishlist, reviews, articles, static pages, contact.
2. **Admin back-office** for Administrators: catalog, content, orders, members, promotions, reviews, contacts, inventory, settings, dashboard.

Original course scope: *Web Programming Practice (229221)* — every `FUNC-*` code in §18 maps to a concrete endpoint and screen. Extension features (wishlist, product reviews, Google login, CSV export, dashboard, guest order lookup, SEO, recently viewed, email verification by OTP) are marked **(ext)**.

**Language rules**

| Thing | Language |
| --- | --- |
| UI text, API messages, validation messages, emails, seed data | **Vietnamese** |
| Code, identifiers, comments, commit messages, docs, DB columns | **English** |

Keep all UI strings in `frontend/src/messages/vi.js` and Laravel `lang/vi/*` so i18n can be added later.

---

## 1. Agent working rules

1. **Plan small, ship vertical slices.** Implement one feature end-to-end (migration → model → service → request → resource → controller → route → test → API hook → UI) before starting the next.
2. **Follow existing patterns.** Look at a sibling module first; copy its structure and naming. Never invent a parallel pattern.
3. **Business logic lives in Services, never in controllers, resources, or React components.**
4. **The server is the single source of truth** for prices, stock, discounts, shipping fees, totals, permissions. The client never sends prices or totals that the server trusts.
5. **Do not add dependencies** that are not listed in §3 without a one-line justification in the PR/commit body. Prefer platform/Laravel/React features.
6. **Never** commit secrets, `.env`, `vendor/`, `node_modules/`, `storage/` uploads, or generated build output.
7. **Never edit `components/ui/*` primitives by hand** except for small, documented theme tweaks; add components with `npx shadcn@latest add <name>`.
8. **No `any`-style shortcuts:** the frontend is JavaScript, so use **JSDoc** (`@typedef`, `@param`, `@returns`) on shared utilities, hooks, API functions and Zod schemas.
9. **Before declaring a task done**, run the quality gates in §17 and verify the UI in a browser at 375px, 768px, 1280px widths (light + dark).
10. **Consult official docs for the installed versions** (Laravel 13, Next.js 16, shadcn/ui, TanStack Query v5, Zod 4). If something here disagrees with the installed version's docs, follow the docs and update this file.
11. When requirements are ambiguous, make the smallest reasonable assumption, document it in the PR/commit message, and continue — don't block on trivia.

---

## 2. Confirmed decisions

| Area | Decision |
| --- | --- |
| Products | Simple products (no variants). One stock number per product. Domain: tech/hardware, with a flexible **specifications** key-value list. |
| Categories | 2 levels (`parent_id`). Product has a gallery (multiple images, one primary). |
| Cart | Server-side. Guest identified by HttpOnly cookie `cart_token`; member by `user_id`. Guest cart merges into member cart on login/email verification/Google login. |
| Checkout | Guest checkout allowed. Guests can look up an order by **order code + phone**. |
| Payment | **COD** and **bank transfer via VietQR** (QR image from `img.vietqr.io`, admin confirms manually). No payment gateway. |
| Shipping fee | Flat fee, free above a threshold. Both configurable in Settings. |
| Promotions | Product-level `sale_price` + order-level coupon codes (percent or fixed). Max 1 coupon per order. |
| Order states | Separate `order_status` and `payment_status`. Returns/refund flow out of scope (static policy page only). |
| Deletion | Check constraints, block if in use, require confirmation. `SoftDeletes` on users, products, categories, brands, posts. `is_active` flag hides records (public → 404). |
| Inventory | `stock_movements` ledger for every stock change. Stock documents (import/export) with lines. Supplier is a plain text field. |
| Contact reply | Admin writes a reply → queued email to the customer → status `resolved`. |
| Auth | **Access token + refresh token**, no login session and no CSRF cookie. Access token: Sanctum personal access token, 15 min, sent as `Authorization: Bearer`. Refresh token: 30 days, rotated on every use, HttpOnly cookie (§9.2). Next.js proxies `/api/*` to Laravel → single origin. |
| Roles | `admin`, `customer` in `users.role`. Middleware + Policies. |
| Email OTP | Email verification and password reset use a **6-digit OTP** sent by email, **never a link** (§7.15). Members must verify before they get any token. Guest checkout needs no verification. |
| Admin area | Same Next.js app, route group `/admin`, client-rendered, own layout, guarded. |
| Rendering | Public pages SSR/ISR for SEO; interactive parts use TanStack Query; admin is fully client-side. |
| Backend architecture | Thin controllers → FormRequest → **Service/Action** → Model → API Resource. **No Repository layer.** |
| Repo/env | Monorepo (`backend/`, `frontend/`), **npm**, **no Docker**, Ubuntu local (native MySQL, PHP, Node, Mailpit). |
| Address API | `provinces.open-api.vn` **v2** (2-level: Province → Ward). Called from the frontend, cached; order stores code + name snapshot. |
| Images | Laravel `public` disk via `FILESYSTEM_DISK`, re-encoded to WebP with Intervention Image. |
| Mail/queue/cache | Mailpit (dev), Brevo/Resend free tier (prod). Queue `database`, cache `database`. No Redis. |
| Rich text | TipTap on the frontend, HTML purified on the backend. |
| Quality | Pint, ESLint, Prettier, Husky + lint-staged, Pest tests for critical flows, Scramble for OpenAPI. |
| Design | Minimal modern, one accent colour, soft radius, dark mode, **Be Vietnam Pro**, Vietnamese-only UI. |
| Extensions | Dashboard, guest order lookup, SEO (metadata/sitemap/robots/JSON-LD), recently viewed + related products, **wishlist**, **product reviews**, **Google login**, **CSV export**. |

Not in scope (do not build): variants/SKUs, multiple warehouses, supplier CRUD, payment gateways, shipping-carrier integration, returns/refunds, staff roles, activity log, i18n, SMS OTP, two-factor login, multi-currency.

---

## 3. Tech stack

### 3.1 Backend (`backend/`)

| Item | Choice |
| --- | --- |
| Runtime | PHP **8.3+** (Laravel 13 requires 8.3), Composer 2 |
| Framework | **Laravel 13** (latest 13.x) |
| Database | **MySQL 8** (`utf8mb4`, `utf8mb4_unicode_ci` → accent-insensitive `LIKE` search for Vietnamese) |
| Auth | `laravel/sanctum` (Bearer tokens only, not SPA mode), `laravel/socialite` (Google) |
| Images | `intervention/image-laravel` (GD driver, WebP) |
| HTML sanitising | `mews/purifier` (if it does not install on Laravel 13, use `stevebauman/purify` instead — one of them, not both) |
| API docs | `dedoc/scramble` (dev/local only) |
| Tests | `pestphp/pest`, `pestphp/pest-plugin-laravel` |
| Style | `laravel/pint` |
| Vietnamese lang files | `laravel-lang/common` (dev) → `php artisan lang:add vi`; if unavailable, hand-write `lang/vi/{validation,auth,passwords}.php` |
| CSV | Native `fputcsv` + `response()->streamDownload()` with UTF-8 BOM (no package) |

### 3.2 Frontend (`frontend/`)

| Item | Choice |
| --- | --- |
| Runtime | Node.js **22 LTS** (Next.js 16 needs ≥ 20.9), **npm** |
| Framework | **Next.js 16** App Router, **JavaScript** (no TypeScript), React 19, `src/` dir, alias `@/*` |
| Styling | Tailwind CSS v4, `@tailwindcss/typography`, **shadcn/ui** (Radix), `lucide-react`, `class-variance-authority`, `clsx`, `tailwind-merge`, `tw-animate-css` |
| Server state | `@tanstack/react-query` v5 (+ devtools in dev) |
| Tables | `@tanstack/react-table` (admin data tables) |
| Client state | `zustand` (UI state only, see §11.4) |
| HTTP | `axios` |
| Forms/validation | `react-hook-form`, `zod` (v4), `@hookform/resolvers` |
| Feedback/theme | `sonner`, `next-themes` |
| Dates | `date-fns` (`vi` locale) |
| Charts | shadcn `chart` (Recharts), loaded dynamically |
| Rich text | `@tiptap/react`, `@tiptap/starter-kit`, `@tiptap/extension-image`, `@tiptap/extension-link`, `@tiptap/extension-placeholder` (dynamic import, admin only) |
| Carousel | `embla-carousel-react` (shadcn `carousel`) |
| OTP input | `input-otp` (shadcn `input-otp`: paste and autofill for 6-digit codes) |
| Font | `next/font/google` → **Be Vietnam Pro** (`subsets: ['vietnamese', 'latin']`) |
| Lint/format | ESLint (flat config from create-next-app), Prettier + `prettier-plugin-tailwindcss` |

### 3.3 Repo tooling (root)

`concurrently` (run API + web together), `husky`, `lint-staged`. Root `package.json` has no runtime dependencies.

---

## 4. Repository layout

```
techstore/
├── AGENTS.md
├── README.md                      # short quick-start (links here)
├── package.json                   # root scripts: dev, setup, lint, prepare (husky)
├── .husky/pre-commit              # npx lint-staged
├── .lintstagedrc.json
├── .gitignore
├── backend/                       # Laravel 13 API
│   ├── app/
│   │   ├── Console/Commands/      # CreateAdminUser, CleanupOrphanUploads, PruneStaleCarts
│   │   ├── Enums/                 # UserRole, UserStatus, OrderStatus, PaymentStatus, PaymentMethod,
│   │   │                          # PromotionType, OtpPurpose, ReviewStatus, ContactStatus, PostStatus,
│   │   │                          # MenuLocation, StockMovementType, StockDocumentType, StockExportReason
│   │   ├── Exceptions/            # BusinessException (+ named subclasses)
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   │   ├── Auth/          # Register, Login, Logout, Refresh, EmailVerification, Password, GoogleAuth, AdminAuth
│   │   │   │   ├── Storefront/    # Home, Category, Brand, Product, Review(list), Post, Page, Menu, Setting, Contact, Cart, Promotion, Order(checkout/lookup), Search, Sitemap
│   │   │   │   ├── Member/        # Profile, Password, Order, Wishlist, Review
│   │   │   │   └── Admin/         # Dashboard, Setting, Category, Brand, Product, PostCategory, Post, Page, MenuItem, Banner, Promotion, Order, Member, Review, Contact, StockDocument, StockMovement, Inventory, Upload, Export
│   │   │   ├── Middleware/        # EnsureAdmin, EnsureAccountActive
│   │   │   ├── Requests/          # grouped by domain: Auth/, Cart/, Order/, Admin/<Module>/...
│   │   │   └── Resources/         # grouped by domain, *Resource + *Collection where needed
│   │   ├── Mail/                  # OtpMail, OrderPlaced, OrderStatusChanged, ContactReplied (all ShouldQueue)
│   │   ├── Models/
│   │   ├── Policies/              # OrderPolicy, ReviewPolicy
│   │   ├── Services/              # CartService, CheckoutService, OrderService, StockService,
│   │   │                          # PromotionService, ReviewService, WishlistService, UploadService,
│   │   │                          # SettingService, DashboardService, PaymentInstructionService,
│   │   │                          # MemberService, ContactService, OtpService, TokenService
│   │   ├── Support/               # ApiResponse, Phone, OrderCodeGenerator, CsvExporter,
│   │   │                          # TokenPair, RefreshCookie, AuthResponse
│   │   └── Traits/                # HasSlug, Filterable
│   ├── bootstrap/app.php          # middleware aliases, exception rendering for /api/*
│   ├── config/
│   ├── database/{migrations,factories,seeders}/
│   ├── lang/vi/
│   ├── routes/
│   │   ├── api.php                # prefix v1, requires files below
│   │   ├── api/v1/{public,member,admin}.php
│   │   └── web.php                # no auth routes (the API is stateless)
│   └── tests/{Feature,Unit}/
└── frontend/                      # Next.js 16
    ├── components.json            # shadcn (tsx: false)
    ├── jsconfig.json              # "@/*": ["./src/*"]
    ├── next.config.mjs            # rewrites, images, headers
    ├── public/
    └── src/
        ├── app/
        │   ├── layout.js  not-found.js  error.js  loading.js  sitemap.js  robots.js  globals.css
        │   ├── (store)/           # storefront layout: header, footer, mini-cart
        │   ├── (auth)/            # login, register, verify-email, forgot-password, reset-password, auth/callback
        │   ├── (account)/         # guarded member area
        │   └── (admin)/admin/     # guarded admin area + admin/login (outside guard)
        ├── components/
        │   ├── ui/                # shadcn primitives (CLI-managed)
        │   ├── layout/            # StoreHeader, MegaMenu, MobileNav, StoreFooter, AdminSidebar, AdminTopbar
        │   └── shared/            # DataTable, DataTablePagination, ConfirmDialog, PageHeader, EmptyState,
        │                          # PriceTag, RatingStars, StatusBadge, ImageUploader, RichTextEditor,
        │                          # ProvinceWardSelect, QuantityInput, SearchInput, Money, FormField, Seo/JsonLd
        ├── features/              # feature-first modules (see §11.1)
        ├── hooks/                 # useDebounce, useQueryParams, useConfirm, useMediaQuery
        ├── lib/                   # axios.js, auth-token.js, api-error.js, query-client.js, server-fetch.js, format.js, utils.js, seo.js, csv.js
        ├── config/                # site.js, routes.js, query-keys.js, constants.js
        ├── stores/                # zustand stores
        └── messages/vi.js
```

---

## 5. Local setup (Ubuntu, no Docker)

### 5.1 Prerequisites

```bash
# PHP 8.3+ (Ubuntu 24.04 ships 8.3; on older releases add the ondrej/php PPA)
sudo apt update
sudo apt install -y php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath unzip git curl
# Composer 2 → https://getcomposer.org/download/
# MySQL 8
sudo apt install -y mysql-server
# Node 22 LTS (nvm or NodeSource) + npm
# Mailpit (local SMTP catcher: SMTP :1025, UI :8025)
curl -sL https://raw.githubusercontent.com/axllent/mailpit/develop/install.sh | sudo bash
```

Create the database:

```sql
CREATE DATABASE techstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'techstore'@'localhost' IDENTIFIED BY 'secret';
GRANT ALL PRIVILEGES ON techstore.* TO 'techstore'@'localhost';
FLUSH PRIVILEGES;
```

### 5.2 Scaffolding (first time only)

```bash
# Backend (no starter kit)
composer create-project laravel/laravel backend
cd backend
php artisan install:api                    # installs Sanctum, routes/api.php
composer require laravel/socialite intervention/image-laravel mews/purifier
composer require --dev dedoc/scramble pestphp/pest pestphp/pest-plugin-laravel laravel-lang/common
php artisan lang:add vi
php artisan storage:link
cd ..

# Frontend (answer: JavaScript, ESLint, Tailwind, src dir, App Router, alias @/*, npm)
npx create-next-app@latest frontend --js --tailwind --eslint --app --src-dir --import-alias "@/*" --use-npm
cd frontend
npx shadcn@latest init
npx shadcn@latest add button input textarea label select checkbox radio-group switch badge card \
  dialog alert-dialog sheet drawer dropdown-menu popover command tabs table pagination skeleton \
  separator avatar breadcrumb sidebar tooltip sonner form scroll-area accordion carousel \
  chart calendar toggle toggle-group collapsible navigation-menu progress alert input-otp
npm i @tanstack/react-query @tanstack/react-query-devtools @tanstack/react-table zustand axios \
  zod react-hook-form @hookform/resolvers next-themes date-fns
npm i @tiptap/react @tiptap/starter-kit @tiptap/extension-image @tiptap/extension-link @tiptap/extension-placeholder
npm i -D @tailwindcss/typography prettier prettier-plugin-tailwindcss
cd ..

# Root tooling
npm init -y && npm i -D concurrently husky lint-staged && npx husky init
```

### 5.3 Daily workflow

```bash
npm run setup     # root: composer install, npm install, .env copy, key:generate, migrate --seed, storage:link
npm run dev       # root: runs API (:8000), queue worker, scheduler, and Next.js (:3000) together
mailpit           # separate terminal → http://localhost:8025
```

Root `package.json` scripts (implement exactly):

```json
{
  "scripts": {
    "setup": "cd backend && composer install && cp -n .env.example .env && php artisan key:generate && php artisan migrate --seed && php artisan storage:link && cd ../frontend && npm install && cp -n .env.example .env.local",
    "dev": "concurrently -n api,queue,cron,web -c blue,magenta,yellow,green \"npm:dev:api\" \"npm:dev:queue\" \"npm:dev:cron\" \"npm:dev:web\"",
    "dev:api": "cd backend && php artisan serve --host=127.0.0.1 --port=8000",
    "dev:queue": "cd backend && php artisan queue:listen --tries=1 --timeout=60",
    "dev:cron": "cd backend && php artisan schedule:work",
    "dev:web": "cd frontend && npm run dev",
    "lint": "cd backend && composer lint && cd ../frontend && npm run lint",
    "test": "cd backend && composer test",
    "prepare": "husky"
  }
}
```

Backend `composer.json` scripts: `"lint": "pint --test"`, `"format": "pint"`, `"test": "pest"`.
Frontend scripts: `"lint": "eslint"` (Next.js 16 removed `next lint`), `"format": "prettier --write ."`.

Seeded dev accounts (dev only, never in production seeders): `admin@techstore.test / Admin@12345`, `customer@techstore.test / Customer@12345`. In production create admins with `php artisan app:create-admin`.

---

## 6. Environment variables

### 6.1 `backend/.env`

```dotenv
APP_NAME="TechStore"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Ho_Chi_Minh
APP_LOCALE=vi
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=vi_VN
FRONTEND_URL=http://localhost:3000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=techstore
DB_USERNAME=techstore
DB_PASSWORD=secret

SESSION_DRIVER=array                 # login does not use sessions
ACCESS_TOKEN_TTL_MINUTES=15
REFRESH_TOKEN_TTL_DAYS=30
REFRESH_COOKIE_SECURE=false          # true on HTTPS
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=public

MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS=no-reply@techstore.test
MAIL_FROM_NAME="${APP_NAME}"

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:3000/api/v1/auth/google/callback
```

Production notes: HTTPS only, `REFRESH_COOKIE_SECURE=true`, keep the same-origin proxy (the refresh cookie is host-only and `SameSite=Lax`), run the scheduler so expired tokens are pruned, `MAIL_MAILER` → Brevo/Resend SMTP.

### 6.2 `frontend/.env.local`

```dotenv
NEXT_PUBLIC_SITE_URL=http://localhost:3000
NEXT_PUBLIC_API_BASE_URL=/api/v1                 # browser → same origin via rewrite
API_INTERNAL_URL=http://127.0.0.1:8000           # server-side fetch + rewrite target (never NEXT_PUBLIC)
NEXT_PUBLIC_PROVINCES_API_URL=https://provinces.open-api.vn/api/v2
```

Google Cloud Console → OAuth client (Web). Authorized redirect URI: `http://localhost:3000/api/v1/auth/google/callback`.

### 6.3 `frontend/next.config.mjs` essentials

```js
const API = process.env.API_INTERNAL_URL ?? 'http://127.0.0.1:8000';

/** @type {import('next').NextConfig} */
export default {
  async rewrites() {
    return [
      { source: '/api/v1/:path*', destination: `${API}/api/v1/:path*` },
    ];
  },
  images: {
    remotePatterns: [
      { protocol: 'http', hostname: 'localhost', port: '8000', pathname: '/storage/**' },
      // add the production media host here
    ],
    // Next.js 16 blocks optimising images from local IPs by default. Dev only:
    dangerouslyAllowLocalIP: process.env.NODE_ENV !== 'production',
  },
};
```

Next.js 16 notes: `params` and `searchParams` are **Promises** (`await` them); `middleware.js` is now **`proxy.js`** (export `proxy`); Turbopack is the default bundler.

---

## 7. Domain & business rules

### 7.1 Visibility

A product is **publicly visible** iff `product.is_active` AND its category (and parent category) `is_active` AND its brand (if any) `is_active` AND not soft-deleted. Implement once as `Product::scopePublic()`. Hidden/missing records return **404** (`NOT_FOUND`) to the public API and the Next.js `notFound()` page. Same for posts (`status = published AND published_at <= now()`), pages, categories, banners (date window), menu items.

### 7.2 Prices & money

- All money is an **unsigned integer in VND** (no decimals). Format only in the UI with `Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' })`.
- `effective_price = sale_price ?? price` where `sale_price` is nullable and must be `< price`. Resources expose `price`, `sale_price`, `effective_price`, `discount_percent`.

### 7.3 Cart

- Table `carts` (one per user **or** per guest token) + `cart_items(cart_id, product_id, quantity)`. **No prices stored**; always computed live.
- Guest: cookie `cart_token` (UUID, HttpOnly, SameSite=Lax, 30 days) set lazily on first add. Member: `carts.user_id`.
- Quantity per line: `1 … min(stock, 20)`. Adding beyond stock → `STOCK_INSUFFICIENT` (409) with `details.available`.
- `GET /cart` returns lines + `issues[]` (product became inactive / out of stock / quantity > stock) + `subtotal`, `item_count`. Checkout is blocked while issues exist.
- **Merge on login / email verification / Google callback:** add guest quantities to the member cart, cap by stock, delete guest cart, clear cookie.
- Scheduled `PruneStaleCarts`: delete guest carts untouched for 30+ days.

### 7.4 Promotions (coupons)

Fields: `code` (unique, uppercase), `type` (`percent|fixed`), `value`, `min_order_amount`, `max_discount_amount` (percent only, nullable), `starts_at`, `ends_at`, `usage_limit` (total, nullable), `usage_limit_per_user` (nullable), `used_count`, `is_active`.

Validation (`PromotionService::validate(code, cartSubtotal, ?user, phone)`) returns the discount or throws `BusinessException`: `PROMO_NOT_FOUND`, `PROMO_INACTIVE`, `PROMO_EXPIRED`, `PROMO_NOT_STARTED`, `PROMO_MIN_ORDER`, `PROMO_USAGE_LIMIT`.

- `percent`: `floor(subtotal * value / 100)`, capped by `max_discount_amount`.
- `fixed`: `min(value, subtotal)`.
- Discount applies to the **subtotal**, never to shipping. One coupon per order.
- Per-user limit: by `user_id` for members, by normalised **phone** for guests.
- Re-validated **inside the checkout transaction** (lock the promotion row, check limits, `used_count++`, insert `promotion_usages`). Cancelling an order releases the usage (`used_count--`, delete usage row).

### 7.5 Shipping fee

`shipping_fee = (subtotal - discount) >= free_shipping_threshold ? 0 : flat_fee`. Both from Settings (defaults: 30 000 ₫ and 5 000 000 ₫).

### 7.6 Checkout algorithm (`CheckoutService::placeOrder`)

Single `DB::transaction` (retry on deadlock ×3):

1. Resolve cart (user or token); reject empty cart.
2. Load products **`lockForUpdate()` ordered by `id` ASC** (prevents deadlocks).
3. For each line: product must be `public` and `stock >= quantity`; else throw `STOCK_INSUFFICIENT` listing all offending lines (`details.items`).
4. Compute `subtotal` from server prices → apply promotion (§7.4) → shipping (§7.5) → `grand_total`.
5. Create `orders` (+ unique `code`, snapshot customer/address, `order_status = pending`, `payment_status = unpaid`) and `order_items` (snapshot `product_name`, `product_sku`, `product_image`, `unit_price`, `quantity`, `line_total`).
6. `StockService::decrease()` per line (writes `stock_movements` type `sale`).
7. Insert first row in `order_status_histories`; delete cart items.
8. After commit: dispatch `OrderPlaced` mail (queued). Return order summary (+ bank-transfer instructions when applicable).

**Order code:** `ORD-YYMMDD-XXXXX` (5 random chars from `A-Z0-9`, collision-checked). Never sequential.

### 7.7 Order state machine (`OrderService`)

```
order_status:  pending → confirmed → shipping → completed
               pending | confirmed | shipping → cancelled   (terminal)
payment_status: unpaid → paid → refunded
```

| Actor | Allowed |
| --- | --- |
| Member | Cancel only while `pending` and only own orders (`OrderPolicy`). |
| Admin | Move **forward exactly one step**; cancel any order not `completed`/`cancelled` (reason required); set `payment_status` manually. |
| System | On `completed`: if `payment_method = cod` → `payment_status = paid`; increment `products.sold_count`. |

- Every transition: lock the order, validate, write `order_status_histories(from, to, note, changed_by)`, set timestamps (`confirmed_at`, `shipped_at`, `completed_at`, `cancelled_at`), queue `OrderStatusChanged` mail.
- **Cancel:** restore stock via `StockService::increase()` (movement `order_cancel`) and release the coupon. Cancelling is **idempotent-safe**: if already cancelled, return a conflict, never restore twice.
- Transitions must be rejected with `ORDER_INVALID_TRANSITION` (409) / `ORDER_NOT_CANCELLABLE` (409).

### 7.8 Inventory invariant

> `products.stock` is changed **only** by `StockService` inside a transaction with a row lock, and **every** change writes a `stock_movements` row (`quantity_change` signed, `stock_after`, reference to order/stock document, `created_by`).

- Create product with initial stock → movement `import` with note "Initial stock". On product **edit**, `stock` is read-only (UI disabled, ignored by API).
- **Import document** (`FUNC-ADM-STOCK-01`): supplier name, note, lines `(product_id, quantity, unit_cost)` → increase stock.
- **Export document** (`FUNC-ADM-STOCK-02`): reason `supplier_return | damaged | other`, note, lines `(product_id, quantity)` → decrease stock; reject if it would go negative (`STOCK_INSUFFICIENT`).
- Documents are **immutable** (no edit/delete); mistakes are corrected with a counter-document.
- Document code: `PN-YYMMDD-XXXX` (import), `PX-YYMMDD-XXXX` (export).
- Low stock = `stock <= COALESCE(products.low_stock_threshold, settings.low_stock_threshold)` (default 5).

### 7.9 Reviews (ext)

- Eligibility: authenticated member who has a **`completed`** order containing the product and has not reviewed it yet (unique `user_id + product_id`). Checked in `ReviewService`.
- Fields: `rating` 1–5, optional `title`, `comment` (10–1000 chars). New/edited reviews start as `pending`; only `approved` reviews are public and counted.
- `products.rating_avg` / `rating_count` are denormalised and recalculated on approve/reject/delete.
- Admin: approve / reject (optional note) / delete. Member can edit or delete own review (editing resets to `pending`).
- Product detail shows rating summary (average + 1–5 distribution), paginated approved reviews, "Verified purchase" badge, and the form only when eligible. Order detail items expose `can_review`.

### 7.10 Wishlist (ext)

Members only. `wishlist_items(user_id, product_id)` unique. Heart button on cards/detail with optimistic toggle; guests clicking it are sent to `/login?redirect=<current path>`. Page `/account/wishlist`. `GET /me/wishlist/ids` feeds the heart state cheaply.

### 7.11 Delete rules (all admin deletes require a confirm dialog)

| Resource | Block when | On success |
| --- | --- | --- |
| Category | has children or products | soft delete |
| Brand | has products | soft delete |
| Product | appears in any `order_items` | soft delete (also removes from carts/wishlists). If blocked, the message suggests **hiding** (`is_active = false`). |
| Post category | has posts | hard delete |
| Post / Page / Banner / Menu item | — | soft delete (post) / hard delete (others) |
| Promotion | already used (`used_count > 0` or has usages) | hard delete; if used, suggest deactivating |
| Member | has orders in `pending/confirmed/shipping`; or is an admin; or is yourself | soft delete + **anonymise** (email → `deleted+{id}@deleted.invalid`, clear phone/google_id/address) so the email can be reused. Orders keep their own snapshot. |
| Contact | status is not `resolved` | hard delete |
| Review | — | hard delete + recalc rating |

Blocked deletes return **409** with code `RESOURCE_IN_USE` and a Vietnamese reason (e.g. "Danh mục còn 12 sản phẩm, không thể xóa.").

### 7.12 Member accounts

- Locked members (`status = locked`) cannot log in; locking calls `TokenService::revokeAll()` (all access and refresh tokens). `EnsureAccountActive` middleware and `/auth/refresh` do the same for a locked user on the next request.
- Google login: match `google_id` → else match the email (only if Google reports it verified) and **link** → else create a `customer` with `password = null`. Google accounts get `email_verified_at = now()`. When linking to an **unverified** account, also set `password = null` and delete its OTPs (someone else may have registered that email). A Google-only user can set a password via "forgot password".
- Changing a password revokes every token of the user and returns a new pair to the current device. Resetting a password revokes every token.

### 7.13 Contact form

Public form (name, email, phone optional, subject, message). Admin list filtered by status `new | processing | resolved`. Replying saves `reply_content`, `replied_by`, `replied_at`, sets `resolved`, and queues `ContactReplied` mail.

### 7.14 Settings (key/value, `SettingService` with cache)

`site_name, logo, favicon, contact_email, contact_phone, contact_address, social_facebook, social_youtube, social_tiktok, seo_default_title, seo_default_description, seo_default_image, shipping_fee, free_shipping_threshold, low_stock_threshold, bank_code, bank_account_number, bank_account_name, bank_transfer_note_prefix`. Public endpoint exposes everything **except** `bank_*`; bank info is returned only inside the order response for `bank_transfer` orders.

### 7.15 Email OTP (`OtpService`)

Purposes (`OtpPurpose`): `verify_email`, `reset_password`. Constants live in `config/otp.php`.

- Code: 6 digits from `random_int`, kept as a string (leading zeros allowed). Store only `Hash::make(code)`.
- Valid for **10 minutes**, single use, max **5 wrong attempts**. One row per `(email, purpose)`: a new code replaces the old one and resets attempts.
- Sending: at least **60 s** apart and at most **5 per hour** per `(email, purpose)`.
- Verify under a row lock. A wrong attempt must stay counted: commit the increment **before** throwing.
- Errors: `OTP_INVALID` (422), `OTP_EXPIRED` (422), `OTP_TOO_MANY_ATTEMPTS` (429; a new code is required).
- Mail: `OtpMail` is queued and `ShouldBeEncrypted`, Vietnamese, shows the code and its lifetime, contains **no link**. Never log the code or return it in an API response.

**Email verification**

1. Register creates the user with `email_verified_at = null`, sends an OTP and does **not** log in.
2. `POST /auth/email/verify` (`email`, `otp`) sets `email_verified_at`, logs in (returns the token pair, §9.2) and merges the guest cart.
3. Login with correct credentials on an unverified account → `EMAIL_NOT_VERIFIED` (403), no token; send a code if the limits allow. The frontend goes to `/verify-email`.
4. Seeders and `app:create-admin` set `email_verified_at`. A migration adding the column to existing data backfills existing users.

**Password reset**

1. `POST /auth/forgot-password` (`email`) always returns the same response. Store an OTP row and apply the same limits for any email; send mail only if the account exists.
2. `POST /auth/reset-password` (`email`, `otp`, `password`, `password_confirmation`) sets the password, sets `email_verified_at` if null (ownership is proven) and revokes all of the user's tokens. It does not log in.

---

## 8. Database schema (MySQL, InnoDB, `utf8mb4_unicode_ci`)

Conventions: `snake_case` plural tables, `id` bigint unsigned PK, `created_at/updated_at` on all, money = `unsignedBigInteger`, booleans default explicit, FKs with explicit `onDelete`, index every FK + common filter/sort columns. Enums are string columns cast to PHP backed enums.

| Table | Columns & notes |
| --- | --- |
| `users` | name, email (unique), email_verified_at?, phone?, password?, role (`admin\|customer`), status (`active\|locked`), avatar?, google_id? (unique), address_line?, province_code?, province_name?, ward_code?, ward_name?, remember_token, deleted_at |
| `categories` | parent_id? (self FK, null on delete restrict), name, slug (unique), description?, image?, sort_order, is_featured, is_active, meta_title?, meta_description?, deleted_at |
| `brands` | name, slug (unique), logo?, description?, is_active, deleted_at |
| `products` | category_id FK, brand_id? FK, name, slug (unique), sku (unique), short_description?, description? (HTML), price, sale_price?, stock, low_stock_threshold?, warranty_months?, specifications (JSON: `[{label, value}]`), is_featured, is_active, sold_count, rating_avg decimal(3,2), rating_count, meta_title?, meta_description?, deleted_at. Indexes: (is_active, category_id), brand_id, price, created_at, sold_count |
| `product_images` | product_id FK cascade, path, alt?, sort_order, is_primary |
| `carts` | user_id? (unique, FK cascade), token? (unique, uuid), last_activity_at |
| `cart_items` | cart_id FK cascade, product_id FK cascade, quantity; unique (cart_id, product_id) |
| `promotions` | code (unique), name, description?, type, value, min_order_amount, max_discount_amount?, starts_at?, ends_at?, usage_limit?, usage_limit_per_user?, used_count, is_active |
| `promotion_usages` | promotion_id FK, order_id FK cascade, user_id?, phone |
| `orders` | code (unique), user_id? (FK null on delete), customer_name, customer_email, customer_phone, shipping_address_line, province_code, province_name, ward_code, ward_name, note?, payment_method, payment_status, order_status, subtotal, discount_total, shipping_fee, grand_total, promotion_id?, promotion_code?, cancel_reason?, cancelled_by?, confirmed_at?, shipped_at?, completed_at?, cancelled_at?. Indexes: user_id, order_status, payment_status, created_at, customer_phone |
| `order_items` | order_id FK cascade, product_id? (FK null on delete), product_name, product_sku, product_image?, unit_price, quantity, line_total |
| `order_status_histories` | order_id FK cascade, from_status?, to_status, note?, changed_by? (user), created_at |
| `stock_documents` | code (unique), type (`import\|export`), supplier_name?, reason? (export), note?, total_amount, created_by |
| `stock_document_items` | stock_document_id FK cascade, product_id FK, quantity, unit_cost? |
| `stock_movements` | product_id FK, type (`sale\|order_cancel\|import\|export`), quantity_change (signed int), stock_after, reference_type?, reference_id? (morph), note?, created_by?, created_at. Index (product_id, created_at) |
| `wishlist_items` | user_id FK cascade, product_id FK cascade; unique pair |
| `reviews` | product_id FK, user_id FK, order_id FK, rating tinyint, title?, comment, status, admin_note?; unique (user_id, product_id) |
| `post_categories` | name, slug (unique), description?, sort_order, is_active |
| `posts` | post_category_id? FK, author_id FK, title, slug (unique), excerpt?, content (HTML), thumbnail?, status (`draft\|published`), published_at?, meta_title?, meta_description?, deleted_at |
| `pages` | title, slug (unique), content (HTML), is_active, meta_title?, meta_description? |
| `menu_items` | parent_id? (self FK), location (`header\|footer`), label, url, open_in_new_tab, sort_order, is_active |
| `banners` | title, subtitle?, image, mobile_image?, link_url?, button_text?, sort_order, starts_at?, ends_at?, is_active |
| `contacts` | name, email, phone?, subject, message, status, reply_content?, replied_by?, replied_at? |
| `settings` | key (unique), value (text/JSON) |
| `email_otps` | email, purpose (`verify_email\|reset_password`), code_hash, expires_at, attempts, last_sent_at, send_count, send_window_started_at, consumed_at?; unique (email, purpose) |
| `personal_access_tokens` | Sanctum access tokens: tokenable, name (= login `family_id`), token (hash), abilities, expires_at |
| `refresh_tokens` | user_id FK cascade, family_id (uuid, one per login/device), token_hash (SHA-256, unique), expires_at, used_at? |
| framework | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions` (Laravel default, not used for login) (remove `password_reset_tokens`) |

Model rules: `$fillable` explicit (no `$guarded = []`), enum/array/datetime `casts()`, relations typed, `Model::preventLazyLoading(! app()->isProduction())`, `Model::shouldBeStrict()` in non-production. Slugs generated by `HasSlug` from `name`/`title` using `Str::slug` (handles Vietnamese `đ`) with numeric suffix on collision; slug uniqueness includes soft-deleted rows.

---

## 9. API design

### 9.1 Conventions

- Base path **`/api/v1`**. JSON in/out, `snake_case` keys, ISO-8601 timestamps with offset. The frontend uses the keys as-is (no casing transform).
- Pagination: `?page=1&per_page=12` (max 50 storefront / 100 admin). Sorting: `?sort=-created_at` (whitelisted). Search: `?q=`. Filters are explicit query params, whitelisted via `Filterable` scopes.
- **Success envelope**

```json
{ "success": true, "message": "Đã thêm vào giỏ hàng.", "data": { } }
```
```json
{ "success": true, "data": [ ], "meta": { "current_page": 1, "per_page": 12, "total": 87, "last_page": 8 } }
```

- **Error envelope** (rendered for every exception on `/api/*` in `bootstrap/app.php`)

```json
{ "success": false, "message": "Dữ liệu không hợp lệ.", "code": "VALIDATION_ERROR",
  "errors": { "email": ["Email đã tồn tại."] }, "details": null }
```

| HTTP | `code` examples |
| --- | --- |
| 401 | `UNAUTHENTICATED` |
| 403 | `FORBIDDEN`, `ACCOUNT_LOCKED`, `EMAIL_NOT_VERIFIED` |
| 404 | `NOT_FOUND` |
| 409 | `STOCK_INSUFFICIENT`, `RESOURCE_IN_USE`, `ORDER_NOT_CANCELLABLE`, `ORDER_INVALID_TRANSITION`, `REVIEW_NOT_ELIGIBLE`, `REVIEW_ALREADY_EXISTS` |
| 422 | `VALIDATION_ERROR`, `PROMO_NOT_FOUND`, `PROMO_EXPIRED`, `PROMO_MIN_ORDER`, `PROMO_USAGE_LIMIT`, `CART_EMPTY`, `CART_HAS_ISSUES`, `OTP_INVALID`, `OTP_EXPIRED` |
| 429 | `TOO_MANY_REQUESTS`, `OTP_TOO_MANY_ATTEMPTS` |
| 500 | `SERVER_ERROR` (no stack trace unless `APP_DEBUG`) |

- Deletes return **200** with a `message` (not 204) so the UI can show it as a toast.
- Use `JsonResource` classes for every response; never return Eloquent models or raw arrays. Eager-load relations; use `whenLoaded`/`whenCounted`.
- Rate limits (`RateLimiter::for`): login 5/min per email+IP, token refresh 30/min per IP, register 5/min, forgot-password 3/min, OTP verify/reset 10/min per IP, OTP resend 3/min (plus the per-email limits in §7.15), contact 5/hour, order lookup 10/min, checkout 10/min, general API 120/min.
- Scramble generates OpenAPI at `/docs/api` (local only). Keep FormRequests and Resources type-annotated so docs stay accurate.

### 9.2 Auth flow (access token + refresh token)

No login session, no `/sanctum/csrf-cookie`, no `statefulApi()`. `config/sanctum.php` sets `guard => []` and `stateful => []`, so `auth:sanctum` accepts **only** Bearer tokens. Lifetimes and cookie settings live in `config/auth_tokens.php`.

| Token | Format & lifetime | Where the client keeps it |
| --- | --- | --- |
| Access | Sanctum personal access token, 15 min | JavaScript memory only (never `localStorage`, `sessionStorage` or a readable cookie); sent as `Authorization: Bearer <token>` |
| Refresh | 64 random characters, 30 days, stored as SHA-256 hash | Cookie `techstore_refresh`: HttpOnly, `SameSite=Lax`, `Path=/api/v1/auth`, `Secure` in production. Never in a JSON body or URL |

**Backend (`TokenService`)**

1. `POST /auth/login` and `POST /auth/email/verify` return `data: { user, access_token, token_type: "Bearer", expires_in }` and set the refresh cookie. A refresh cookie already sent with the request is revoked first.
2. `POST /auth/refresh` (refresh cookie only, no Bearer needed) returns the same shape with a **new** pair. Each refresh token works once. A used token presented again means it was copied → revoke its whole family. Missing, unknown, expired, reused or deleted user → 401 `UNAUTHENTICATED`; locked user → 403 `ACCOUNT_LOCKED` and all tokens revoked.
3. `POST /auth/logout` (Bearer) revokes the access and refresh tokens of this device and clears the cookie. Other devices stay signed in.
4. Password change revokes everything and returns a new pair; password reset and account lock revoke everything.
5. Endpoints open to both guests and members (cart, checkout) resolve the member with `auth('sanctum')`. If a Bearer token is sent but is invalid or expired, answer **401**; never treat the request silently as a guest.

**Frontend (`lib/auth-token.js` holds the access token, `lib/axios.js` uses it)**

1. A request interceptor adds `Authorization` when a token exists.
2. On app load (the token is lost on reload) call `POST /auth/refresh` once, and wait for it before `me`, cart or guard decisions. 401 → guest.
3. On a 401 from any endpoint except `/auth/login`, `/auth/refresh`, `/auth/register`, `/auth/email/*`, `/auth/forgot-password` and `/auth/reset-password`: refresh, then retry the request **once**. If the refresh fails, clear the token and the `me` query, and redirect to login on a guarded route.
4. Only one refresh may run at a time, **including across tabs** (the tabs share the cookie, and two parallel refreshes look like token reuse): share one in-flight promise and wrap the call in `navigator.locks.request('auth-refresh', …)`.
5. After logout, clear the token and queries and tell other tabs (`BroadcastChannel`).

**Admin and Google**

- Admin login `POST /api/v1/admin/auth/login` rejects non-admin accounts with the same generic "invalid credentials" error and issues the same kind of pair. It shares the refresh cookie name with the storefront (logging into admin in the same browser replaces the customer login — acceptable).
- Google OAuth routes live in `routes/api/v1/public.php` and use Socialite `stateless()`. `GET /api/v1/auth/google/redirect?redirect=/path` creates a random `state`, stores it with the sanitised relative redirect (must start with a single `/`) in a 10-minute encrypted HttpOnly cookie, and sends `state` to Google. `GET /api/v1/auth/google/callback` compares `state` with the cookie (`hash_equals`), signs the user in, merges the guest cart, sets the refresh cookie and redirects to `FRONTEND_URL/auth/callback?redirect=…` (or `/login?error=account_locked|google_failed`). The callback page calls `/auth/refresh` to get the access token; **no token is ever put in the URL**. The Google console redirect URI must be the **Next.js origin** URL so the cookie is set on the right host.

### 9.3 Endpoints

**Public / storefront** (no auth unless noted)

| Method & path | Purpose |
| --- | --- |
| `GET /home` | Aggregated: banners, featured categories, new products, best sellers, latest posts |
| `GET /categories` · `GET /categories/{slug}` | Category tree (2 levels) · detail (+ breadcrumbs) |
| `GET /brands` | Active brands (optionally `?category=`) |
| `GET /products` | Filters: `category` (slug, includes children), `brand[]` (slugs), `price_min`, `price_max`, `q`, `in_stock`, `slugs[]` (recently viewed), `sort` (`newest\|price_asc\|price_desc\|best_selling\|rating`), pagination |
| `GET /products/{slug}` · `GET /products/{slug}/related` | Detail (gallery, specs, stock, rating) · up to 8 related |
| `GET /products/{slug}/reviews` | Approved reviews + rating distribution |
| `GET /search/suggestions?q=` | Autocomplete: ≤ 6 products + ≤ 3 categories |
| `GET /posts` · `GET /posts/{slug}` · `GET /post-categories` | Articles (filter `category`) |
| `GET /pages/{slug}` | Static page |
| `GET /menus` | Header + footer menu trees |
| `GET /settings/public` | Public settings |
| `GET /sitemap` | Slugs + `updated_at` for sitemap generation |
| `POST /contacts` | Send contact message |
| `GET /cart` · `POST /cart/items` · `PATCH /cart/items/{product_id}` · `DELETE /cart/items/{product_id}` · `DELETE /cart` | Cart |
| `POST /promotions/validate` | Preview coupon against current cart |
| `POST /orders` | Checkout (guest or member) |
| `POST /orders/lookup` | Guest/member lookup by `code` + `phone` |

**Auth**

| Method & path | Purpose |
| --- | --- |
| `POST /auth/register` · `POST /auth/login` · `POST /auth/logout` | Register · log in (token pair) · revoke this device's tokens |
| `POST /auth/refresh` | Rotate the refresh cookie and get a new access token |
| `POST /auth/email/verify` · `POST /auth/email/resend` | Verify email with OTP · send a new code (same response for any email) |
| `POST /auth/forgot-password` · `POST /auth/reset-password` | Reset flow with OTP (§7.15) |
| `GET /auth/google/redirect` · `GET /auth/google/callback` | Google OAuth (stateless) |
| `GET /me` | Current user |

**Member** (`auth:sanctum`, active account)

| Method & path | Purpose |
| --- | --- |
| `PUT /me` · `PUT /me/password` | Update profile (name, phone, address) · change password |
| `GET /me/orders` · `GET /me/orders/{code}` · `POST /me/orders/{code}/cancel` | Order history/detail/cancel |
| `GET /me/wishlist` · `GET /me/wishlist/ids` · `POST /me/wishlist/{product_id}` · `DELETE /me/wishlist/{product_id}` | Wishlist |
| `GET /me/reviews` · `POST /products/{slug}/reviews` · `PUT /me/reviews/{id}` · `DELETE /me/reviews/{id}` | Reviews |

**Admin** (`auth:sanctum` + `admin` middleware, prefix `/admin`)

| Method & path | Purpose |
| --- | --- |
| `POST /admin/auth/login` | Admin login (logout uses `POST /auth/logout`) |
| `GET /admin/dashboard?range=7\|30\|90` | KPIs, revenue series, status counts, top products, low stock, pending reviews/contacts |
| `GET/PUT /admin/settings` | Site settings |
| `apiResource` `categories`, `brands`, `products`, `post-categories`, `posts`, `pages`, `menu-items`, `banners`, `promotions` | CRUD (index with `q`, filters, `sort`, pagination) |
| `PATCH /admin/{resource}/{id}/status` | Toggle `is_active` / publish for the resources above |
| `POST /admin/uploads` | Upload image (`file`, `folder`) → `{ path, url }` |
| `GET /admin/orders` · `GET /admin/orders/{id}` | List (`status`, `payment_status`, `from`, `to`, `q` by code/name/phone/email) · detail with history |
| `PATCH /admin/orders/{id}/status` · `POST /admin/orders/{id}/cancel` · `PATCH /admin/orders/{id}/payment-status` | Transitions |
| `GET /admin/members` · `GET /admin/members/{id}` · `PATCH /admin/members/{id}/status` · `DELETE /admin/members/{id}` | Members (`q`, `status`) |
| `GET /admin/reviews` · `PATCH /admin/reviews/{id}/status` · `DELETE /admin/reviews/{id}` | Review moderation |
| `GET /admin/contacts` · `GET /admin/contacts/{id}` · `POST /admin/contacts/{id}/reply` · `DELETE /admin/contacts/{id}` | Contacts |
| `GET /admin/stock/inventory` | Current stock list (`q`, `category`, `low_stock`) |
| `GET /admin/stock/documents` · `GET /admin/stock/documents/{id}` | Import/export history (`type`) |
| `POST /admin/stock/imports` · `POST /admin/stock/exports` | Create documents |
| `GET /admin/stock/movements` | Ledger (`product_id`, `type`, `from`, `to`) |
| `GET /admin/exports/orders` · `/inventory` · `/stock-movements` | **CSV downloads** (honour the same filters as the list) |

Product write payload (admin): scalar fields + `images: [{ path, alt, is_primary, sort_order }]` (paths come from `/admin/uploads`) + `specifications: [{ label, value }]`. Exactly one image must be primary (default the first). Removed images are deleted from disk after the update commits.

Checkout payload: `customer_name, customer_email, customer_phone, province_code, province_name, ward_code, ward_name, shipping_address_line, note?, payment_method, promotion_code?`. The backend **does not trust** any price/total sent. Response: `order` summary + `payment_instructions` (for `bank_transfer`: bank, account no./name, amount, transfer content = order code, `qr_url`).

---

## 10. Backend architecture & conventions

- **Flow:** `Route → Controller (thin) → FormRequest (validate + authorize) → Service (business rules, transactions) → Model → Resource`. Controllers are ≤ ~15 lines per action: call a service, wrap in `ApiResponse::ok()/created()/paginated()`.
- **Exceptions:** throw `BusinessException(code, message, status, details)` (and named subclasses like `InsufficientStockException`) from services; the global handler turns them into the error envelope. Never `return response()->json(['error' => ...])` ad hoc.
- **Transactions:** wrap multi-table writes in `DB::transaction`; use `lockForUpdate()` for stock, orders, promotions. Dispatch mail/jobs **after commit** (`->afterCommit()` or dispatch after the transaction).
- **Validation:** one FormRequest per action; Vietnamese messages from `lang/vi`. Phone rule `^(0|\+84)(3|5|7|8|9)\d{8}$`, normalised to `0xxxxxxxxx` by `Support\Phone`. Passwords: min 8, letters + numbers.
- **Search:** `LIKE '%q%'` on `name`, `sku`, `short_description` (accent-insensitive thanks to the collation). Escape `%`/`_` in user input. Add `FULLTEXT` only if profiling proves it necessary.
- **Uploads (`UploadService`):** accept `jpg, jpeg, png, webp` ≤ 5 MB, verify with `image` rule, decode + re-encode to WebP (quality ~82, max width 1600 px, strips EXIF), store as `uploads/{folder}/{Y}/{m}/{uuid}.webp` on `config('filesystems.default')`. Resources return absolute `url` built with `Storage::url()`. `CleanupOrphanUploads` (scheduled daily) removes files not referenced by any table and older than 24 h.
- **HTML content:** purify `description`, `content` fields with the configured purifier profile before saving (allow `p, h2–h4, ul, ol, li, strong, em, a[href|target|rel], img[src|alt], blockquote, table, code`).
- **Enums:** backed string enums with `label()` (Vietnamese); resources output both `status` and `status_label`.
- **Policies/middleware:** `admin` alias → `EnsureAdmin`; `EnsureAccountActive` on all authenticated routes; `OrderPolicy::view/cancel`, `ReviewPolicy::update/delete`.
- **Scheduler (`routes/console.php`):** `PruneStaleCarts` daily, `CleanupOrphanUploads` daily, delete `email_otps` older than 24 h daily, prune expired access and refresh tokens daily (`sanctum:prune-expired`, `model:prune`), `queue:prune-failed` weekly, `cache:prune-stale-tags` n/a.
- **Mail:** all `ShouldQueue`, Vietnamese Blade markdown templates with store branding; `OrderPlaced` includes lines, totals, address and (for transfer) bank details/QR link.
- **Code style:** Pint (Laravel preset), strict types not required, early returns, small methods, no business logic in Eloquent observers, no facades-in-views, no `DB::raw` with user input.
- **Naming:** controllers `ProductController` (singular, per namespace), services `{Domain}Service`, requests `StoreProductRequest/UpdateProductRequest`, resources `ProductResource/ProductListResource` (use a slim list resource for grids).

---

## 11. Frontend architecture & conventions

### 11.1 Feature-first modules

```
src/features/<feature>/
├── api.js          # axios calls only (pure functions, JSDoc typed)
├── hooks.js        # TanStack Query hooks (useProducts, useCreateProduct, ...)
├── schemas.js      # Zod schemas (+ inferred JSDoc typedefs)
├── components/     # feature-specific components
└── constants.js    # status meta, options (optional)
```

Features: `auth, products, categories, brands, cart, checkout, orders, wishlist, reviews, posts, pages, contact, search, address, home` (storefront) and `admin/{dashboard, settings, categories, brands, products, content (post-categories, posts, pages, menu-items, banners), orders, members, reviews, promotions, contacts, stock}`.

Rules: components never call Axios directly (go through feature `api.js` → `hooks.js`); pages in `app/` stay thin (fetch/prefetch, metadata, compose feature components).

Admin CRUD reuse: build `createCrudHooks(resource, keys)` in `features/admin/_shared/` that returns `useList/useDetail/useCreate/useUpdate/useDelete/useToggleStatus` with invalidation + toasts, and shared `DataTable`, `ResourceFormDialog`, `ConfirmDialog`, `useTableState` (URL-synced page/search/filters/sort).

### 11.2 Data fetching & rendering

| Page type | Strategy |
| --- | --- |
| Home, product detail, category, post, static page | **Server Component** fetch via `lib/server-fetch.js` → `API_INTERNAL_URL` with `next: { revalidate: 60 }` (+ tags). `generateMetadata` for SEO. 404 from API → `notFound()`. |
| Product/post listing, search | Server renders the first page from `searchParams` (SEO) and passes it as `initialData` to a client component using `useQuery` + `placeholderData: keepPreviousData`. **URL is the source of truth** for filters/sort/page (`useQueryParams`). |
| Volatile data (stock, price on product detail, cart, wishlist ids, auth) | Client `useQuery` (detail page hydrates with SSR `initialData`, `staleTime: 0` to refresh stock/price on mount). |
| Account area | Client components + guard. |
| Admin area | Client components only (`'use client'` layout), `staleTime` 30 s. |

TanStack Query defaults (`lib/query-client.js`): `staleTime` 60 s (catalog) / 5 min (static lookups, provinces = `Infinity`), `retry: 1` (never retry 4xx), `refetchOnWindowFocus: false` for storefront. Query keys come only from `config/query-keys.js` factories (e.g. `qk.products.list(filters)`). Mutations invalidate precise keys; use **optimistic updates** for wishlist toggle and cart quantity/remove with rollback on error.

### 11.3 Axios & errors (`lib/axios.js`, `lib/api-error.js`)

- One instance: `baseURL: process.env.NEXT_PUBLIC_API_BASE_URL`, `Accept: application/json`, 20 s timeout. Same origin, so the browser sends the refresh cookie without extra options.
- Response interceptor normalises failures into `ApiError { status, code, message, errors, details }`.
- `getErrorMessage(error)` for toasts; `applyServerErrors(form, error)` maps `errors` onto React Hook Form fields on 422.
- 401 → refresh the access token and retry once (§9.2); if that fails, invalidate `me`, redirect to `/login?redirect=…` (or `/admin/login`) if on a guarded route; 429 → friendly toast; network error → "Không thể kết nối máy chủ".
- File downloads (CSV): `responseType: 'blob'`, helper `downloadBlob(blob, filename)`.

### 11.4 State management

- **TanStack Query** = all server state (user, cart, products, orders...).
- **Zustand** = UI/client-only state: `useUiStore` (mini-cart drawer, mobile nav, admin sidebar collapsed), `useRecentlyViewedStore` (persist `localStorage`, max 12 slugs, then fetched fresh via `GET /products?slugs[]=`), `useLastOrderStore` (persist `sessionStorage` for the success page), `useCheckoutDraftStore` (persist `sessionStorage`, form draft without sensitive data).
- Never copy server data into Zustand. Never read `localStorage` during SSR render (guard with mounted state / `persist` `skipHydration`).

### 11.5 Forms

React Hook Form + Zod resolver. Schemas live in each feature's `schemas.js`; error messages in Vietnamese. Shared `FormField` wrapper (label, description, error, `aria-*`). Disable submit while pending, show inline spinner, toast on success/error, scroll/focus first error. Admin forms: dialog for simple entities (category, brand, post category, menu item, banner, promotion), dedicated pages for products, posts, pages.

**OTP screens** (`/verify-email`, `/reset-password`): 6-slot `InputOTP` with `inputMode="numeric"`, `autoComplete="one-time-code"` and paste support; "Gửi lại mã" button with a 60 s countdown. Pass the email in `sessionStorage`, not in the URL; show an email field if it is missing. Register and `EMAIL_NOT_VERIFIED` lead to `/verify-email`; forgot-password leads to `/reset-password`.

### 11.6 Route map

**Storefront** `(store)`: `/` · `/products` · `/categories/[slug]` · `/products/[slug]` · `/search?q=` · `/cart` · `/checkout` · `/checkout/success` · `/order-lookup` · `/posts` · `/posts/[slug]` · `/pages/[slug]` · `/contact`
**Auth** `(auth)`: `/login` · `/register` · `/verify-email` · `/forgot-password` · `/reset-password` · `/auth/callback`
**Account** `(account)` (guarded): `/account/profile` · `/account/orders` · `/account/orders/[code]` · `/account/wishlist` · `/account/reviews`
**Admin** `(admin)/admin`: `/admin/login` · `/admin` (dashboard) · `/admin/categories` · `/admin/brands` · `/admin/products` (+ `/new`, `/[id]/edit`) · `/admin/post-categories` · `/admin/posts` (+ `/new`, `/[id]/edit`) · `/admin/pages` · `/admin/menu-items` · `/admin/banners` · `/admin/orders` · `/admin/orders/[id]` · `/admin/members` · `/admin/members/[id]` · `/admin/reviews` · `/admin/promotions` · `/admin/contacts` · `/admin/stock` (inventory) · `/admin/stock/documents` · `/admin/stock/imports/new` · `/admin/stock/exports/new` · `/admin/stock/movements` · `/admin/settings`

Guarding: client-side guards in the `(account)` and `(admin)` layouts (wait for the startup refresh, then call `useMe()`, redirect if not logged in / not admin); the **real** checks are API 401/403. No `src/proxy.js` guard: the refresh cookie is scoped to `/api/v1/auth`, so page requests do not carry it. Server Components fetch public data only. Unknown/hidden resources → `not-found.js`.

---

## 12. UI/UX design system

**Direction:** minimal, modern, trustworthy tech-retail. Product imagery is the hero; lots of whitespace; one accent colour; soft shadows; subtle motion.

- **Tokens (shadcn CSS variables in `globals.css`, light + dark):** background white / zinc-950; foreground zinc-900 / zinc-50; muted zinc-100; border zinc-200; **primary/accent = blue-600 (`#2563EB`)**; destructive/sale = red-600; success = green-600; warning = amber-500; `--radius: 0.625rem`.
- **Typography:** Be Vietnam Pro 400/500/600/700; body 15–16 px, line-height 1.6; headings tight; tabular numbers for prices (`tabular-nums`).
- **Layout:** container max-width 1280 px, 4/8 px spacing scale, mobile-first, breakpoints sm 640 / md 768 / lg 1024 / xl 1280.
- **Motion:** 150–250 ms ease-out transitions, skeleton loaders (no layout shift), respect `prefers-reduced-motion`.
- **Feedback:** Sonner toasts, inline field errors, empty states with icon + CTA, error boundaries with retry.
- **Accessibility:** WCAG AA contrast, visible focus rings, labels on every input, `aria-live` for cart/toast updates, keyboard navigable menus/dialogs, touch targets ≥ 44 px, alt text on images.
- **Status badges** (single `StatusBadge` + `STATUS_META` map): Chờ xác nhận (amber) · Đã xác nhận (blue) · Đang giao (indigo) · Hoàn tất (green) · Đã hủy (red); payment: Chưa thanh toán / Đã thanh toán / Hoàn tiền; review: Chờ duyệt / Đã duyệt / Từ chối.

### 12.1 Storefront components

- **Header:** logo, prominent search with autocomplete (`Command` popover, debounced 300 ms, keyboard support), category **mega-menu** (2 levels) on desktop, hamburger `Sheet` on mobile, wishlist + account + cart badge icons, theme toggle. Sticky with blur on scroll.
- **Home:** hero carousel (banners, mobile images), featured categories grid with icons/images, "Sản phẩm mới", "Bán chạy", brand strip, latest posts, trust bar (warranty, shipping, support).
- **Product card:** square image (`object-contain`, lazy), brand, 2-line name, price + strikethrough + `-xx%` badge, rating stars, stock hint, wishlist heart, quick add-to-cart; whole card is one link target.
- **Listing:** left filter sidebar on desktop (category tree, brand checkboxes, price range slider + presets, in-stock toggle); filters in a bottom `Drawer` on mobile; active-filter chips; sort select; skeleton grid; pagination; result count; empty state.
- **Product detail:** breadcrumb; gallery (thumbnails, swipe, zoom/lightbox); title, SKU, brand, rating link; price block; stock status; quantity input; add-to-cart + buy-now; **sticky bottom buy bar on mobile**; warranty/shipping info; tabs **Mô tả · Thông số kỹ thuật · Đánh giá**; related products; recently viewed.
- **Cart:** line list with quantity stepper, remove, issue banners (out of stock/changed), order summary card, coupon input, CTA to checkout. Mini-cart drawer from header.
- **Checkout:** single page, 2 columns (form + sticky summary; stacked on mobile). Sections: contact → delivery address (Province → Ward cascading selects from provinces API, address line) → payment method (COD / Bank transfer with QR preview) → coupon → note. Prefill from member profile. Success page shows order code, summary, QR + transfer note for bank transfer, links to lookup/orders.
- **Account:** sidebar/tabs (Profile, Orders, Wishlist, Reviews); orders list with status badges and filters; order detail timeline (status history), cancel button when `pending`, "Đánh giá" button per item when `can_review`.
- **Content:** article list (cards, category filter), article page with typography prose, static pages, contact form with success state.

### 12.2 Admin UI

- Collapsible `Sidebar` (grouped: Tổng quan · Danh mục · Nội dung · Bán hàng · Kho · Hệ thống), breadcrumbs, user menu, theme toggle; mobile uses sheet sidebar.
- **DataTable** (TanStack Table, server-side): search box (debounced), filter bar (selects/date range), sortable columns, column visibility, row actions menu, page-size select, skeleton rows, empty state, responsive horizontal scroll; selection not required.
- Forms with sticky save bar, unsaved-changes warning on product/post forms, image uploader (drag & drop, preview, progress, primary marker, remove, reorder via move buttons), `RichTextEditor` (TipTap toolbar: headings, bold/italic, lists, link, image upload, blockquote), dynamic specifications rows (`useFieldArray`).
- Order detail: customer/address panel, items table, totals, status stepper with the single allowed next action button, cancel dialog (reason required), payment status control, history timeline.
- Dashboard: KPI cards (revenue, orders, new members, pending reviews/contacts), revenue line chart (7/30/90 days), orders by status donut/bars, top 5 products, low-stock table with link to create an import.
- CSV export buttons on Orders, Inventory, Stock movements (respect current filters).

---

## 13. Integrations

| Integration | How |
| --- | --- |
| **Vietnam address (provinces.open-api.vn v2)** | `features/address/api.js`: provinces list from `${NEXT_PUBLIC_PROVINCES_API_URL}/p/`; wards for a province from `/p/{code}?depth=2` (v2 is **Province → Ward**, no district level; the all-in-one `/?depth=2` response is large, avoid it). Cache with `staleTime: Infinity`, `gcTime: 24h`. **Verify the exact response shape in the browser before coding.** Persist `province_code/name`, `ward_code/name` on the order and user profile. If the API is unreachable, `ProvinceWardSelect` degrades to free-text inputs. |
| **VietQR** | `PaymentInstructionService` builds `https://img.vietqr.io/image/{bank_code}-{account_no}-compact2.png?amount={grand_total}&addInfo={order_code}&accountName={urlencoded}`. Render with a plain `<img>` (not `next/image`). Admin selects the bank in Settings (optionally populated from `https://api.vietqr.io/v2/banks`; fall back to a static list in `lib/constants/banks.js`). |
| **Google login** | Socialite `google` driver, `stateless()` with a `state` cookie, API routes (see §9.2). |
| **Email** | Laravel Mail → Mailpit in dev; Brevo/Resend SMTP in production; always queued. |
| **Images** | Local `public` disk, abstracted by `FILESYSTEM_DISK`; switchable to S3-compatible storage later with no code changes. |

---

## 14. Security, performance, SEO

**Security**
- Access token + refresh token (§9.2). Never store either token in JS-accessible storage: access token in memory, refresh token in an HttpOnly, `SameSite=Lax` cookie (`Secure` in production). Store only token hashes, rotate refresh tokens and revoke the family on reuse. Keep the access token lifetime short.
- Authorise everything server-side (policies, `admin` middleware). Never rely on hidden UI.
- Mass-assignment safe models, validated inputs, purified HTML, re-encoded uploads, rate limits (§9.1), generic login errors, no user enumeration on forgot-password or OTP resend (always same response), OTPs hashed, expiring and attempt-limited (§7.15).
- `next.config.mjs` `headers()`: `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy` minimal. Render user HTML only from backend-purified fields.
- Logs must not contain passwords, tokens, full card/bank data. No secrets in `NEXT_PUBLIC_*`.

**Performance**
- Backend: eager loading, indexes (§8), `select` only needed columns for list resources, cache `settings` and category tree (invalidate on write), `paginate` everywhere, no N+1 (lazy-loading prevention enabled in non-prod).
- Frontend: Server Components by default (`'use client'` only where needed), `next/image` with correct `sizes` and `priority` for the LCP image, dynamic import for TipTap/charts/lightbox, route-level `loading.js` skeletons, avoid large client bundles, debounce search, prefetch product links on hover.
- Targets: Lighthouse mobile ≥ 90 Performance / 95 Accessibility / 95 SEO on Home and Product detail; CLS < 0.1.

**SEO**
- `generateMetadata` on every public page (title template `%s | TechStore`, description, canonical, Open Graph/Twitter with product/post image). Defaults from settings.
- `app/sitemap.js` (uses `GET /sitemap`), `app/robots.js` (disallow `/admin`, `/account`, `/cart`, `/checkout`, `/auth`, `/order-lookup`).
- JSON-LD: `Product` (+ `Offer` with `priceCurrency: VND`, `availability`, `aggregateRating`), `BreadcrumbList`, `Organization`, `Article`.
- Friendly slugs; one canonical URL per product; listing pages with filters/page > 1 → `noindex` or canonical to base.

---

## 15. Seed data (Vietnamese, realistic)

- **Categories (2 levels):** Laptop (Gaming, Văn phòng, Ultrabook, MacBook) · Linh kiện PC (CPU, VGA – Card đồ họa, Mainboard, RAM, SSD/HDD, Nguồn, Vỏ case, Tản nhiệt) · Phụ kiện (Chuột, Bàn phím, Tai nghe, Webcam, Lót chuột) · Màn hình.
- **Brands:** ASUS, Acer, Dell, HP, Lenovo, MSI, Apple, Logitech, Razer, Corsair, Intel, AMD, NVIDIA-based partners (Gigabyte, ASUS ROG), Kingston, Samsung, Western Digital, LG.
- **Products:** 50–80 with plausible names, SKUs, prices (VND), some with `sale_price`, varied stock (include a few low/zero stock), 2–4 images each, specifications relevant to the category (e.g. laptop: CPU, RAM, Ổ cứng, Màn hình, Card đồ họa, Pin, Trọng lượng, HĐH, Bảo hành), `warranty_months`.
- **Images:** generate local placeholder WebP files with Intervention (category-coloured with the product name) — seeding must **not** depend on network access.
- **Other:** 2 banners, 3 post categories + 8 posts, pages (Giới thiệu, Chính sách đổi trả, Chính sách bảo hành, Hướng dẫn mua hàng, Điều khoản), header/footer menus, 4 promotions (one expired, one fixed, one percent, one usage-limited), 20 customers, ~40 orders across all statuses (via factories calling the real services so stock/history stay consistent), approved + pending reviews, wishlist entries, contacts in each status, default settings, one import document per product for initial stock.
- Faker locale `vi_VN`; deterministic seeds (`fake()->seed(1234)`) for reproducible demos.

---

## 16. Coding conventions

**Backend:** PSR-12 via Pint; typed properties/returns; no logic in routes; one class per file; descriptive method names (`placeOrder`, `cancelByCustomer`); DB changes only via new migrations (never edit an applied migration after merging); factories for every model; seeders idempotent.

**Frontend:** function components + hooks; file names `kebab-case.jsx` for components/pages' helpers, `use-xyz.js` for hooks (or follow the folder's existing style consistently); named exports for components, default export only for Next.js pages/layouts; Tailwind utility classes via `cn()`; extract repeated UI into `components/shared`; no inline styles except dynamic values; no `useEffect` for data fetching; no business logic duplicated from the backend (display only); `key` props stable; avoid prop drilling (compose or use context for local trees); keep components < ~200 lines.

**Git:** Conventional Commits (`feat(cart): ...`, `fix(order): ...`), small commits, branches `feat/*`, `fix/*`. Husky pre-commit runs lint-staged: Pint on staged PHP, ESLint + Prettier on staged JS/JSX/CSS.

---

## 17. Testing & quality gates

**Pest feature tests (required for):**
- OTP: register gives no token; correct code verifies, logs in and merges the cart; wrong, expired, reused and replaced codes rejected; attempt limit and resend limits; unverified login blocked; reset by OTP revokes all tokens; unknown email gets the same response; Google linking to an unverified account clears its password.
- Auth: register/login/logout, locked account blocked + tokens revoked, access token expiry, refresh rotation and reuse detection, password change signs out other devices, admin endpoints forbidden for customers (403) and guests (401), admin login rejects customers.
- Cart: guest cart via cookie, add/update/remove, stock cap, merge on login, issues for inactive/out-of-stock products.
- Checkout: success path (totals, snapshots, stock decrement, movements, history, cart cleared), insufficient stock (nothing written), each promotion rule, shipping threshold, guest vs member, tampered prices ignored.
- Orders: member cancels own `pending` order only, stock restored once, coupon released, other user's order → 403/404, admin transitions (forward-only, cancel rules, COD auto-paid on completion), guest lookup (code + phone, throttled).
- Stock: import increases, export decreases/rejects negative, movement ledger always matches `products.stock`.
- Delete constraints: category/brand/product/member/promotion/contact blocked with `RESOURCE_IN_USE`.
- Reviews: only completed-order buyers, one per product, pending → approved updates aggregates, hidden until approved.
- Wishlist add/remove/list; CSV exports return correct headers/BOM and honour filters.
- Public visibility: inactive/hidden records return 404.

**Gates before every PR/commit to main:**

```bash
cd backend  && composer lint && composer test
cd frontend && npm run lint && npm run build
```

Manual QA checklist: golden path (browse → filter → add to cart → checkout COD → admin confirms → ships → completes → customer reviews → admin approves), bank-transfer path with QR, guest lookup, coupon edge cases, Google login, register and forgot-password OTP emails in Mailpit, mobile (375 px) & dark mode on key pages, 404 pages, keyboard navigation on header/menu/dialogs.

---

## 18. Function coverage matrix

| Code | Feature | Backend | Frontend route / component |
| --- | --- | --- | --- |
| FUNC-HOME-01 | Home | `GET /home` | `/` |
| FUNC-PROD-01 | Product list + filters/sort/pagination | `GET /products`, `/categories`, `/brands` | `/products`, `/categories/[slug]` |
| FUNC-PROD-02 | Keyword search | `GET /products?q=`, `/search/suggestions` | `/search`, header autocomplete |
| FUNC-PROD-03 | Product detail | `GET /products/{slug}`, `/related` | `/products/[slug]` |
| FUNC-PROD-04 (ext) | Recently viewed | `GET /products?slugs[]=` | Zustand + home/detail section |
| FUNC-CART-01..03 | Add / update / remove cart | `/cart/*` | `/cart`, mini-cart, add buttons |
| FUNC-ORDER-01 | Place order | `POST /orders` | `/checkout`, `/checkout/success` |
| FUNC-ORDER-02 | Apply coupon | `POST /promotions/validate` + checkout re-validation | Checkout & cart coupon box |
| FUNC-ORDER-03/04 | Order history/detail | `GET /me/orders[/{code}]` | `/account/orders[/code]` |
| FUNC-ORDER-05 | Cancel (pending) | `POST /me/orders/{code}/cancel` | Order detail button |
| FUNC-ORDER-06 (ext) | Guest order lookup | `POST /orders/lookup` | `/order-lookup` |
| FUNC-MEM-01..03 | Register / login / logout | `/auth/register`, `/auth/login`, `/auth/logout` | `/register`, `/login`, header menu |
| FUNC-MEM-04 | Forgot/reset password | `/auth/forgot-password`, `/auth/reset-password` | `/forgot-password`, `/reset-password` (OTP) |
| FUNC-MEM-06 (ext) | Email verification by OTP | `/auth/email/verify`, `/auth/email/resend` | `/verify-email` |
| FUNC-MEM-05 | Update profile/password | `PUT /me`, `PUT /me/password` | `/account/profile` |
| FUNC-AUTH-GOOGLE-01 (ext) | Google login | `/auth/google/*` | Login/Register button, `/auth/callback` |
| FUNC-WISH-01..03 (ext) | Wishlist add/remove/list | `/me/wishlist*` | Heart button, `/account/wishlist` |
| FUNC-REVIEW-01..03 (ext) | Write/edit/delete & view reviews | `/products/{slug}/reviews`, `/me/reviews*` | Product tab, `/account/reviews` |
| FUNC-POST-U-01/02 | Posts list/detail | `/posts`, `/posts/{slug}` | `/posts`, `/posts/[slug]` |
| FUNC-PAGE-U-01 | Static page | `/pages/{slug}` | `/pages/[slug]` |
| FUNC-CONTACT-U-01 | Send contact | `POST /contacts` | `/contact` |
| FUNC-SEO-01 (ext) | Metadata/sitemap/robots/JSON-LD | `GET /sitemap` | `generateMetadata`, `sitemap.js`, `robots.js` |
| FUNC-ADM-AUTH-01/02 | Admin login/logout | `/admin/auth/login`, `/auth/logout` | `/admin/login`, topbar |
| FUNC-ADM-CONFIG-01 | Site settings | `GET/PUT /admin/settings` | `/admin/settings` |
| FUNC-ADM-CATE-01..04 | Category CRUD | `/admin/categories` | `/admin/categories` |
| FUNC-ADM-BRAND-01..04 | Brand CRUD | `/admin/brands` | `/admin/brands` |
| FUNC-ADM-PROD-01..04 | Product CRUD | `/admin/products`, `/admin/uploads` | `/admin/products*` |
| FUNC-ADM-PCAT/POST/PAGE/MENU/BANNER-01..04 | Content CRUD | `/admin/{post-categories,posts,pages,menu-items,banners}` | matching `/admin/*` pages |
| FUNC-ADM-ORDER-01..04 | Order list/detail/status/cancel | `/admin/orders*` | `/admin/orders[/id]` |
| FUNC-ADM-MEM-01..04 | Member list/detail/lock/delete | `/admin/members*` | `/admin/members[/id]` |
| FUNC-ADM-PROMO-01..04 | Promotion CRUD | `/admin/promotions` | `/admin/promotions` |
| FUNC-ADM-CONTACT-01..03 | Contact list/reply/delete | `/admin/contacts*` | `/admin/contacts` |
| FUNC-ADM-STOCK-01..03 | Import / export / history & inventory | `/admin/stock/*` | `/admin/stock*` |
| FUNC-ADM-REVIEW-01..03 (ext) | Review moderation | `/admin/reviews*` | `/admin/reviews` |
| FUNC-ADM-DASH-01 (ext) | Dashboard | `GET /admin/dashboard` | `/admin` |
| FUNC-ADM-EXPORT-01..03 (ext) | CSV exports | `/admin/exports/*` | Export buttons |
| General requirements | Search/filter/pagination/validate/notify on admin CRUD; delete checks + confirm; consistent stock; guarded admin; 404 page; responsive | §7, §9, §11, §12 | `DataTable`, `ConfirmDialog`, `not-found.js`, Sonner |

---

## 19. Implementation roadmap (follow in order; each phase ends green on §17 gates)

1. **Scaffold & foundations** — repo, tooling, env, Laravel + Next.js install, shadcn theme (tokens, font, dark mode), Axios/Query providers, `ApiResponse`, exception rendering, `BusinessException`, lang `vi`, `Filterable`/`HasSlug`, Pest setup, CI-like scripts, Next rewrites verified with a `/api/v1/ping`.
2. **Auth & accounts** — migrations/models for users, access/refresh token flow, register/login/refresh/logout/me, `OtpService`, email verification and forgot/reset by OTP (Mailpit), admin login, locked-account handling, Google OAuth, frontend auth pages + guards. Tests.
3. **Settings, uploads, catalog (admin + public)** — settings, `UploadService`, categories, brands, products (images, specs), visibility scope; admin CRUD UIs (generic `DataTable` + CRUD hooks first); public catalog endpoints. Tests.
4. **Storefront catalog UI** — header/mega-menu/search autocomplete, home, listing + filters, product detail (SSR + client refresh), SEO metadata, recently viewed.
5. **Cart → checkout → orders** — cart service + merge, promotions, `StockService`, `CheckoutService`, order state machine, emails, address selects, VietQR, success page, guest lookup, member orders/cancel. Admin orders + promotions UIs. Exhaustive tests.
6. **Inventory** — stock documents, movements, inventory view, low-stock; initial-stock movement on product creation.
7. **Content & community** — post categories/posts/pages/menus/banners (TipTap + purifier), contact + reply, wishlist, reviews + moderation, member management.
8. **Dashboard, CSV exports, polish** — dashboard queries/charts, exports, seeders/demo data, Scramble docs, a11y/perf/SEO audit, sitemap/robots/JSON-LD, empty/error/loading states everywhere, README quick-start.

---

## 20. Definition of done (per feature)

- [ ] Matches the rules in §7 and the API contract in §9 (envelope, codes, status codes).
- [ ] Backend: migration + model + service + FormRequest + Resource + controller + route + Pest tests; Pint clean.
- [ ] Frontend: API function + hook + Zod schema + UI; loading, empty, error states; toasts; no console errors/warnings.
- [ ] Authorisation verified server-side; admin routes inaccessible to customers/guests.
- [ ] Responsive (375 / 768 / 1280), dark mode OK, keyboard accessible.
- [ ] No N+1 queries, no duplicated business logic, no new unjustified dependency.
- [ ] Vietnamese copy reviewed (diacritics, tone: friendly, concise); strings in `messages/vi.js` / `lang/vi`.
- [ ] `FUNC-*` rows in §18 satisfied; docs (this file / Scramble) updated if the contract changed.
