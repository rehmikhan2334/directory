# Feature map: prompt requirements → implementation

Legend: ✅ done · 🆕 added in v5 · ⚙️ needs your config (keys/server)

## A. Users
| Requirement | Status | Where |
|---|---|---|
| Registration (provider) | ✅ | `register.php`, `join.php` 🆕 |
| Free user (patient) account | 🆕 | `register.php?type=user`, `user/` dashboard |
| Login / logout | ✅ | `login.php`, `logout.php` |
| Forgot / reset password | 🆕 | `forgot.php`, `reset.php` (token, 1h expiry) |
| Email verification | 🆕 | `verify.php` (token link) ⚙️ real email needs Settings → Email |
| Dashboard, edit profile, photo + cover | ✅ | `account/`, `account/listing.php` |
| Change password | ✅ | `account/password.php`, `user/settings.php` |
| Account deletion | 🆕 | `account/password.php` (Delete account), `user/settings.php` |

## B. Membership
| Requirement | Status | Where |
|---|---|---|
| Free + paid plans, admin-configurable limits | ✅ | `admin/plans.php` |
| Monthly + annual pricing | 🆕 | `plans.price_yearly`, billing toggle |
| Upgrade / downgrade / cancel | 🆕 | `account/billing.php` (Stripe cancel at period end / resume) |
| Payment history | ✅ | invoices list |
| Subscription status + expiration | 🆕 | `users.subscription_status`, `plan_expires_at`, auto-downgrade on expiry |
| Automatic renewal | 🆕 ⚙️ | Stripe subscriptions + `stripe-webhook.php` (`invoice.paid`) |
| Checkout, success, failed | 🆕 ⚙️ | `checkout.php`, `payment-success.php`, `payment-failed.php` |

## C–E. Directory, search, profiles
| Requirement | Status |
|---|---|
| Provider fields: address, city, state, ZIP, country, phone, public email, website, hours, categories, **treatments**, **services**, **credentials**, social, gallery, map, contact form | ✅ + 🆕 (state/ZIP/email/services/credentials/treatments) |
| Search by name, city, state, ZIP, treatment, category | 🆕 |
| Distance filter ("near me" / radius) | 🆕 (browser location + Haversine) |
| Autocomplete suggestions | 🆕 `suggest.php` |
| Sorting, pagination, result count, no-results | ✅ |
| List / map view | ✅ (OpenStreetMap, Google if key) |
| Mobile filter drawer | 🆕 |
| Profile: cover, logo, verified (admin-set only), contact, map, about, treatments, services, credentials, gallery, hours, social, reviews, enquiry form, related, **share** | ✅ + 🆕 |

## F–G. Reviews, leads
| Requirement | Status |
|---|---|
| Submit, stars, moderation, admin approval, provider response, avg + count | ✅ |
| Review editing / deletion by author | 🆕 `user/reviews.php` |
| Anti-spam | 🆕 honeypot + per-session rate limit + moderation |
| Enquiry forms, lead mgmt, notifications, admin leads, enquiry history | ✅ + 🆕 `user/enquiries.php` |

## H. Admin
✅ users/providers, categories, plans, payments/invoices, reviews, leads, pages, homepage, menus, SEO, settings, reports, staff, emails, ads, claims, backups.
🆕 treatments, admin blog posts, media library, verify provider toggle, Stripe settings, remove demo data.

## Pages
✅/🆕 Home, Providers/Search, Categories, Category pages, Locations (states), Provider profile, Blog + post (comments), Join (provider landing + plans), Pricing, Login, Sign up (user/provider), Forgot/Reset, How It Works, FAQs, Resources, About, Contact, Privacy, Terms, Medical Disclaimer, Payment success/failed.

## Not possible from this environment
- Live Stripe calls and real email delivery could not be executed here (no outbound network to Stripe/SMTP). Code paths are written to Stripe's documented API and webhook signature scheme; test with your **test keys** and the Stripe CLI.
