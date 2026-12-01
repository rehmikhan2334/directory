# Brilliant Directory (Core PHP + MySQLi)

Brilliant Directories jaisa directory / membership platform, plain PHP aur MySQL (mysqli) mein. Is mein koi framework nahi hai.

## Features

**Frontend (visitors)**
- Homepage: search bar, categories, featured aur newest members, latest posts
- Search: keyword + category (sub-categories samet) + city, pagination. Featured aur higher-priority plans upar aate hain
- Member profile page: logo, about, photos, categories, contact info (plan ke mutabiq), Google map, reviews, contact form
- Posts: Articles, Events, Jobs, Coupons
- "Get Quotes": visitor request bhejta hai aur system matching members (category + city) ko lead deta hai
- Pricing page aur plan ke saath signup

**Member Dashboard (`/account`)**
- Stats (views, leads, reviews, posts) aur profile completeness
- Listing edit: logo upload, categories (plan limit ke saath), social links
- Photo gallery (plan limit)
- Posts manage karna (plan limit)
- Leads inbox, reviews par reply
- Plan & Billing: upgrade/downgrade, invoices
- Change password

**Admin Panel (`/admin`)**
- Dashboard stats aur revenue
- Members: search/filter, approve/suspend/delete, add/edit, **login as member**, CSV import/export
- Membership plans: price, billing cycle, photos/categories/posts limits, search priority, featured, contact visibility, leads
- Invoices: Mark Paid karne par member ka plan activate ho jata hai
- Categories (parent/sub) aur locations
- Posts aur reviews moderation, leads list
- Site settings (name, color, currency, auto-approve waghaira)

**Security:** mysqli prepared statements, CSRF tokens, `password_hash`, XSS escaping, login rate limit, image upload validation, aur uploads folder mein PHP execution band.

## Naye features (v3)

- **Homepage Builder** (Admin > Homepage Builder): hero (split ya background layout, title, highlight, photo, buttons) aur har section ka on/off, title, order
- **Menus, Pages (About/Terms/Privacy/FAQ), Logo, Colors, SEO, Social links**: sab admin se
- **Search**: filters (category, location, rating, verified), sorting, **List + Map view** (OpenStreetMap free; Settings > Maps mein Google Maps key dalein to Google Map)
- **Business profile**: Book a Consultation, Visit Website, favourites, reviews slider, **Google Map + Get Directions**
- **Live Chat**: visitor profile page se chat karta hai, member **Dashboard > Messages** se jawab deta hai
- **Member Dashboard (BD style)**: profile sidebar, Manage Listing (Basic Info, Photo & Cover, Additional Details + map pin, About Me, Gallery), Articles/Events/Discussions/Jobs/Deals, Messages, Leads, Reviews, Billing (discount codes)
- **Admin**: Reports (charts), Staff & permissions, Email Center (templates, bulk email, log), Discount Codes, Banner Ads, Claim Requests, Contact Messages, Activity Log, Backup download, bulk member actions
- Database **khud upgrade** hoti hai (includes/migrate.php); purani DB ko dobara import karne ki zaroorat nahi

Demo staff login: `editor@example.com` / `editor123`

## v8 — Modern redesign + platform features
- **Brand:** original Ketamine Advisor logo set in `assets/brand/` (SVG + PNG, light/dark, icon, favicon). Design system: `/brand.php`
- **Header:** sticky glass header, dropdown menus (Find Providers, Treatments, Resources), mobile drawer, notification bell,
  logged-in user menu (photo, "Welcome back", status, plan, dashboard, quick links, logout)
- **Homepage:** "studio" hero (live provider card, animated map, counters), conditions grid, FAQ, newsletter
- **Motion:** scroll reveals, staggered grids, hover effects, page-load bar — all disabled for reduced-motion users
- **Search:** natural-language queries ("PTSD care in Austin with telehealth"), Grid / List views, filter chips, saved searches, recent searches
- **Locations:** interactive US map (states shaded by provider count + city pins), top states, cities, A–Z
- **Pages:** About, How It Works (patients/providers), FAQ (searchable, FAQPage schema), Contact, Treatments + condition pages, Resource library, Glossary
- **Patients:** notifications, saved searches, recently viewed, recommendations from real data
- **Providers:** analytics (views/enquiries chart, completeness checklist), verification request workflow, notifications, report-listing on profiles, mobile sticky CTA
- **Admin:** overview stats, Verifications, Listing Reports, Glossary, Newsletter subscribers (CSV), treatment page editor

## Healthcare directory (v6) — naye features

- **Patients / users:** free account (`register.php?type=user`), saved providers, My Enquiries, My Reviews (edit/delete), account delete
- **Auth:** forgot / reset password (1 ghanta link), email verification (Admin > Settings > Members & Features)
- **Providers:** `join.php` landing, Services & Treatments (conditions, services, credentials, telehealth, insurance, accepting new patients), state + ZIP
- **Verification:** sirf admin "Verified provider" tick kare to badge dikhta hai (Admin > Members > Edit)
- **Stripe (test mode):** Admin > Settings > Payments mein `sk_test_...`, `pk_test_...`, `whsec_...` daalein. Webhook URL: `/stripe-webhook.php`
  (events: checkout.session.completed, invoice.paid, invoice.payment_failed, customer.subscription.updated, customer.subscription.deleted).
  Test card: 4242 4242 4242 4242. Keys na hon to manual invoices chalti hain.
- **Search:** keyword, City/State/ZIP, near me (distance), condition, provider type, telehealth, insurance, rating, verified; autocomplete; mobile filter drawer
- **Pages:** About, How It Works, FAQ, Resources, Privacy, Terms, Medical Disclaimer (Admin > Pages), Blog + comments (Admin > Blog), Locations, Provider Types
- **SEO:** canonical, Open Graph, JSON-LD (MedicalBusiness, BlogPosting, Breadcrumb), sitemap.php, robots.txt,
  SEO-friendly URLs (`/provider/name`, `/blog/title`, `/providers/texas`) — Admin > Settings > SEO. Apache: `.htaccess`, php -S: `router.php`.
  Nginx: `try_files $uri $uri/ /router.php?$query_string;`
- **Demo data:** saari listings fictional hain aur site par "Demo" label hai. Admin > System > **Demo Data** se ek click mein delete.

## Live preview (GitHub Codespaces, bina hosting ke)

1. Repo page par green **Code** button → **Codespaces** tab → **Create codespace on main**
2. Pehli dafa 3–5 minute lagte hain (PHP, MySQL aur database khud install hote hain)
3. Neeche **Ports** tab mein port **8080** par globe icon dabayein, site khul jayegi
4. Login: `admin@example.com` / `admin123`

## Installation (Hostinger / cPanel / XAMPP)

1. Saari files `public_html` (ya `htdocs/brilliant-directory`) mein upload karein.
2. phpMyAdmin mein nayi database banayein, jaise `brilliant_directory`.
3. `install.sql` ko us database mein **Import** karein. (Agar import na karein to site pehli dafa khulne par khud tables aur demo data bana deti hai.)
   Purani tables delete karni hon to pehle `drop_tables.sql` import karein.
4. `config.php` mein DB details likhein:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_db_user');
   define('DB_PASS', 'your_db_password');
   define('DB_NAME', 'brilliant_directory');
   define('BASE_URL', '');            // sub-folder ho to '/brilliant-directory'
   define('DEBUG', false);            // live site par false
   ```
5. `uploads/` folder ko writable rakhein (permission 755).
6. Site kholein aur admin login karein.

**Default logins** (login ke foran baad change karein). Demo mein 28 businesses, 33 categories, 8 cities, ~100 reviews, events, jobs, deals aur articles hain:
- Admin: `admin@example.com` / `admin123` → `/admin/password.php`
- Demo member: `member@example.com` / `member123`

## Requirements
- PHP 8.0+ (mysqli extension)
- MySQL 5.7+ / MariaDB 10.3+
- Apache (`.htaccess`) ya Nginx

## Folder Structure
```
├── index.php, search.php, profile.php, plans.php, register.php, login.php
├── posts.php, post.php, quote.php, logout.php
├── config.php          ← DB settings
├── install.sql         ← database + demo data
├── includes/           ← db.php (mysqli helpers), functions.php, auth.php, header/footer
├── account/            ← member dashboard
├── admin/              ← admin panel
├── assets/css/style.css
└── uploads/            ← logos, photos, post images
```

## Database helpers (`includes/db.php`)
```php
$users = db_all("SELECT * FROM users WHERE status = ?", ['active']);
$user  = db_one("SELECT * FROM users WHERE id = ?", [5]);
$count = db_val("SELECT COUNT(*) FROM users");
$newId = db_exec("INSERT INTO cities (name, slug) VALUES (?, ?)", ['Multan', 'multan']);
```

## Next steps (roadmap)
- Online payments: Stripe / PayPal / JazzCash checkout (`account/billing.php` mein hook ready hai)
- Email notifications (PHPMailer + SMTP): naya lead, review, invoice
- Forgot password (email token)
- Radius / map search (lat/lng)
- SEO pretty URLs har category/city ke liye, aur sitemap.xml
- Banner ads, favorites, claim listing, messaging
- Page builder aur themes
