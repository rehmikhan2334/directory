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
