# Reference Website Audit: ketamineadvisor.org

Audit date: 30 Nov 2026. Reference: https://www.ketamineadvisor.org/home
Method: pages opened in a desktop browser (1440px), links collected from header, hamburger menu and footer,
`robots.txt` and `sitemap.xml` checked. Only pages that were actually opened are described below.

## Limitations
- `sitemap.xml` returns **404** (no sitemap). `robots.txt` exists (`Disallow: /api/`, and `Disallow: /` for unknown bots).
- `/how-it-works` (linked in the footer) returns **404**. "Resources" in the footer links to `/` (placeholder).
- Member-only pages (`/account/*`) need a login and were **not** inspected; the member dashboard design comes from
  the owner's screenshot of a Brilliant Directories member dashboard.
- Mobile layout could not be captured reliably (the browser window would not shrink below ~500px and the page showed
  a loading screen); responsive behaviour is designed from the desktop layout + BD conventions.

## Design system (measured with computed styles)
| Token | Value |
|---|---|
| Primary (teal) | `#0E5C63` – headings, icons, footer background, outline buttons |
| Accent (orange) | `#F97316` – primary buttons, highlighted hero line |
| Dark (navy) | `#1F2D41` – top bar, final CTA box |
| Cream backgrounds | `#FAF8F6`, `#FBF8F3`, `#F2EEE9`, sand `#EEF1EC` |
| Heading font | Plus Jakarta Sans 700 (h2 34px, h3 18px) |
| Body font | Open Sans 400, 18px, color `#39424E` |
| Button | 8px radius, 600 weight |
| Cards | white, ~16px radius, light border, soft shadow |

## Navigation
- **Header:** navy top bar (hamburger), cream header with logo (compass mark + "Guidance to safe care."), Login, orange **List Your Practice**.
- **Menu:** Home · Providers · Services ▾ (Clinics, Coaches, End-of-life doulas, Retreats, Therapists) · Locations · Blogs.
- **Footer (teal):** logo + tagline; Quick Links (Providers, Services, Locations); For Patients (How It Works, Resources, FAQs);
  For Providers (Resources, List Now, Login); bottom bar © · Terms of Use · Privacy Policy.

## Page inventory
| # | Page | URL | Purpose / sections |
|---|---|---|---|
| 1 | Homepage | `/home` | Photo hero (heading + orange 2nd line, subtitle, search: category + city/ZIP), trust bar (Verified Providers, Licensed Professionals, Insurance Accepted, 750+ Providers), How it works (3 steps with arrows), Featured providers (Verified pill, name, state, stars, View Profile), Browse by category (photo carousel), For providers block (title, text, 4 checks, button, photo), Patient Experiences slider + disclaimer, Latest from the blog (4 cards), navy CTA "Ready to take the next step?", footer |
| 2 | Providers / Search results | `/providers`, `/search_results` | Featured providers carousel (cover photo, Featured pill, name, short text, state, Read more); result count + sort (Most Reviews, Name A-Z/Z-A, Last name); results (name, Verified, state, category tags, rating, short description, View Profile); filters sidebar (Specialty, Location, Exact Rating, Verified Only, Search Now, Reset all) |
| 3 | Category listing | `/clinics`, `/coaches`, `/end-of-life-doulas`, `/retreats`, `/therapists` | Same template as Providers, pre-filtered by category |
| 4 | State listing | `/texas` (and other states) | Same template, breadcrumb Home › State |
| 5 | Services (categories) | `/categories` | Photo hero "Browse by Category", provider count badge, category cards with counts, "Not sure where to start?" quiz CTA, Search All Providers |
| 6 | Locations | `/locations` | Hero, US map coloured by provider count, total providers, all states by count, popular cities, A–Z state index |
| 7 | Provider detail | `/{state}/{category}/{slug}` | Header card (photo, name, condition tags e.g. Depression/Anxiety/Chronic Pain/PTSD, rating, location, Book a Consultation, Visit Website, favourite heart), "What Patients Are Saying" slider, map (Get Directions, larger map), address, phone, email |
| 8 | Blog | `/blog` | Hero "Ketamine care, explained", featured post, post grid |
| 9 | Blog detail | `/blog/{slug}` | Hero, article, comments, sidebar: member login, newsletter "Stay informed", Most read, Topics we cover |
| 10 | Join / List your practice | `/join` | Hero "Grow your practice. Help more people heal.", why list (4 points), how it works (Apply → Get verified → Go live), 3 plans (Standard Free, Delux $20/mo, Premium $99/mo), signup form (email, confirm, password, confirm), testimonials, provider FAQs, final CTA |
| 11 | Login | `/login` | Split: brand message left, Member Login form right, Forgot password, Create Free User Account, List Your Company |
| 12 | FAQs | `/faqs` | Provider FAQ accordion (verification, contract, payments, editing, reviews, multiple locations, licence expiry, cancellation) |
| 13 | Terms of Use | `/about/terms` | Legal text |
| 14 | Privacy Policy | `/about/privacy` | Legal text |
| – | How It Works | `/how-it-works` | **404 on reference** – we build it from the homepage/join "How it works" content |
| – | Resources | links to `/` | **Placeholder on reference** – we build a Resources page (educational, sourced) |

## Functional requirements derived
- Directory search by keyword, category (provider type), treatment/condition, state, city, ZIP; rating + verified filters; sort; pagination; list/map.
- Category, state and city landing pages with SEO-friendly URLs.
- Provider profiles with conditions treated, services, credentials, hours, gallery, map, contact/enquiry, reviews, related providers, share.
- Patient accounts (free) + provider accounts with plans (Free / Verified / Premium), Stripe subscriptions.
- Reviews with moderation, provider replies.
- Blog with categories, comments are **not** implemented (moderation burden) – sidebar newsletter + most read instead.
- Healthcare trust: medical disclaimer on profiles/footer, no outcome claims, verification badge only when an admin verifies.
