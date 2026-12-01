# Ketamine Advisor — Provider Directory (Core PHP + MySQLi)

A directory and membership platform for ketamine care providers, built in plain PHP 8 and MySQL (mysqli). No framework is required.

## Features

**Visitors and patients**
- Homepage with search (category + city/ZIP), featured providers, categories, patient experiences and latest articles
- Provider search: natural-language queries ("PTSD care in Austin with telehealth"), filters (condition, provider type, telehealth, insurance, rating, verified, distance), grid and list views, saved and recent searches
- Locations: interactive US map shaded by provider count, popular cities, A–Z state index
- Provider profiles: photos, services, credentials, hours, Google map with directions, reviews, contact form, live chat, "Book a Consultation"
- Free patient accounts: saved providers, enquiries, reviews, notifications, recently viewed
- Content pages: About, How It Works, FAQ, Contact, Treatments and condition pages, Resources, Glossary, Blog with comments

**Provider dashboard (`/account`)**
- Analytics (views and enquiries), profile completeness checklist
- Manage Listing: basic information, photo and cover, services and treatments, additional details with a Google map pin, about, photo gallery
- Articles, events, discussions, jobs and deals (limits per plan)
- Messages (live chat), leads, reviews with replies, verification requests
- Plan and billing: upgrade/downgrade, invoices, discount codes

**Admin panel (`/admin`)**
- Overview stats and reports
- Members: search/filter, approve/suspend/delete, add/edit, log in as member, bulk actions, CSV import/export
- Membership plans: pricing, billing cycle, limits, search priority, featured listing, contact visibility, leads
- Invoices, discount codes, banner ads, claim requests, contact messages, listing reports, verifications
- Categories, locations, pages, menus, blog, glossary, treatment pages, newsletter subscribers
- Homepage Builder: hero and every section (title, visibility, order, item count)
- Branding (site name, tagline, logo, colours), SEO, email templates and bulk email, staff and permissions, activity log, database backup

**Security:** mysqli prepared statements, CSRF tokens, `password_hash`, output escaping, login rate limiting, image upload validation, and no PHP execution in the uploads folder.

**Database upgrades** run automatically (`includes/migrate.php`); existing databases never need to be re-imported.

## Payments (Stripe)
Add `sk_test_...`, `pk_test_...` and `whsec_...` in **Admin > Settings > Payments**. Webhook URL: `/stripe-webhook.php`
(events: `checkout.session.completed`, `invoice.paid`, `invoice.payment_failed`, `customer.subscription.updated`, `customer.subscription.deleted`).
Test card: 4242 4242 4242 4242. Without keys, paid plans create manual invoices.

## Maps
Provider profiles use an embedded Google map. Add a Google Maps API key in **Admin > Settings > Maps** to give providers a draggable pin and address search in their dashboard (enable the Maps JavaScript API and Places API, and restrict the key to your domain).

## SEO
Canonical tags, Open Graph, JSON-LD (MedicalBusiness, BlogPosting, Breadcrumb), `sitemap.php`, `robots.txt`, and SEO-friendly URLs
(`/provider/name`, `/blog/title`, `/providers/texas`) in **Admin > Settings > SEO**.
Apache uses `.htaccess`; `php -S` uses `router.php`; Nginx: `try_files $uri $uri/ /router.php?$query_string;`

## Demo data
All demo listings, reviews and people are fictional and labelled "Demo" on the site. Delete them in one click from **Admin > Tools > Demo Data**.

## Live preview (GitHub Codespaces)
1. On the repository page, click **Code** → **Codespaces** → **Create codespace on main**
2. The first start takes 3–5 minutes (PHP, MySQL and the database install automatically)
3. In the **Ports** tab, open the globe icon for port **8080**
4. Log in with `admin@example.com` / `admin123`

## Installation (Hostinger / cPanel / XAMPP)
1. Upload all files to `public_html` (or a sub-folder such as `htdocs/directory`).
2. Create a database in phpMyAdmin, e.g. `brilliant_directory`.
3. Import `install.sql` into it. (If you skip this, the site creates the tables and demo data on first visit.)
   To remove existing tables first, import `drop_tables.sql`.
4. Enter your database details in `config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_db_user');
   define('DB_PASS', 'your_db_password');
   define('DB_NAME', 'brilliant_directory');
   define('BASE_URL', '');            // '/sub-folder' if installed in a sub-folder
   define('DEBUG', false);            // false on a live site
   ```
5. Make the `uploads/` folder writable (permission 755).
6. Open the site and log in to the admin panel.

**Default logins** (change them immediately after logging in):
- Admin: `admin@example.com` / `admin123` → `/admin/password.php`
- Demo provider: `member@example.com` / `member123`
- Demo staff: `editor@example.com` / `editor123`

## Requirements
- PHP 8.0+ with the mysqli extension
- MySQL 5.7+ / MariaDB 10.3+
- Apache (`.htaccess`) or Nginx

## Folder structure
```
├── index.php, search.php, profile.php, locations.php, blog.php ...
├── config.php          ← database settings
├── install.sql         ← tables + demo data
├── includes/           ← db.php (mysqli helpers), functions.php, auth.php, header/footer
├── account/            ← provider dashboard
├── user/               ← patient dashboard
├── admin/              ← admin panel
├── assets/             ← css, js, brand, data
└── uploads/            ← logos, photos, post images
```

## Database helpers (`includes/db.php`)
```php
$users = db_all("SELECT * FROM users WHERE status = ?", ['active']);
$user  = db_one("SELECT * FROM users WHERE id = ?", [5]);
$count = db_val("SELECT COUNT(*) FROM users");
$newId = db_exec("INSERT INTO cities (name, slug) VALUES (?, ?)", ['Austin', 'austin']);
```
