-- =====================================================
-- Brilliant Directory - Database Schema (MySQL / MariaDB)
-- Import this file via phpMyAdmin > Import
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS chat_messages, conversations, activity_log, email_log, email_templates, messages, claims, ads, discount_codes, pages,
  lead_matches, leads, reviews, posts, member_photos, member_categories,
  member_profiles, invoices, users, plans, categories, cities, settings;

SET FOREIGN_KEY_CHECKS = 1;

-- Membership plans (Free / Silver / Gold ...)
CREATE TABLE plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  billing_cycle ENUM('free','monthly','yearly','one_time') NOT NULL DEFAULT 'free',
  max_photos INT NOT NULL DEFAULT 3,
  max_categories INT NOT NULL DEFAULT 1,
  max_posts INT NOT NULL DEFAULT 2,
  search_priority INT NOT NULL DEFAULT 0,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  show_contact TINYINT(1) NOT NULL DEFAULT 1,
  receive_leads TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','hidden') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users (admin + members)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
  plan_id INT NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories (parent_id = NULL means top category)
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  icon VARCHAR(60) DEFAULT 'fa-solid fa-folder',
  FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cities / locations
CREATE TABLE cities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  state VARCHAR(150) DEFAULT '',
  country VARCHAR(150) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Member business profile (listing)
CREATE TABLE member_profiles (
  user_id INT PRIMARY KEY,
  company VARCHAR(190) NOT NULL,
  slug VARCHAR(210) NOT NULL UNIQUE,
  tagline VARCHAR(255) DEFAULT '',
  about TEXT,
  phone VARCHAR(50) DEFAULT '',
  website VARCHAR(255) DEFAULT '',
  address VARCHAR(255) DEFAULT '',
  city_id INT NULL,
  logo VARCHAR(255) DEFAULT '',
  cover VARCHAR(255) DEFAULT '',
  hours TEXT,
  facebook VARCHAR(255) DEFAULT '',
  instagram VARCHAR(255) DEFAULT '',
  linkedin VARCHAR(255) DEFAULT '',
  views INT NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE member_categories (
  user_id INT NOT NULL,
  category_id INT NOT NULL,
  PRIMARY KEY (user_id, category_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE member_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  file VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Posts: blog articles, events, jobs, coupons
CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('blog','event','job','coupon') NOT NULL DEFAULT 'blog',
  title VARCHAR(255) NOT NULL,
  content TEXT,
  event_date DATE NULL,
  location VARCHAR(255) DEFAULT '',
  price VARCHAR(100) DEFAULT '',
  image VARCHAR(255) DEFAULT '',
  status ENUM('published','pending','draft') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  reply TEXT,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Leads: contact requests + "Get Quotes" requests
CREATE TABLE leads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(50) DEFAULT '',
  message TEXT,
  category_id INT NULL,
  city_id INT NULL,
  source ENUM('profile','quote') NOT NULL DEFAULT 'profile',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lead_matches (
  lead_id INT NOT NULL,
  member_id INT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (lead_id, member_id),
  FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plan_id INT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  method VARCHAR(50) DEFAULT 'manual',
  note VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  skey VARCHAR(100) PRIMARY KEY,
  svalue TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Demo data
-- Admin login:  admin@example.com  / admin123
-- Member login: member@example.com / member123 (all demo members use the password: member123)
-- =====================================================

INSERT INTO plans (id, name, description, price, billing_cycle, max_photos, max_categories, max_posts, search_priority, featured, show_contact, receive_leads, sort_order) VALUES
(1, 'Free', 'Basic listing to get started', 0, 'free', 3, 1, 2, 0, 0, 0, 0, 1),
(2, 'Silver', 'More photos, categories and leads', 19, 'monthly', 10, 3, 10, 5, 0, 1, 1, 2),
(3, 'Gold', 'Featured listing at the top of search results', 49, 'monthly', 50, 10, 100, 10, 1, 1, 1, 3);

INSERT INTO categories (id, parent_id, name, slug, icon) VALUES
(1, NULL, 'Health & Medical', 'health-medical', 'fa-solid fa-heart-pulse'),
(2, 1, 'Dentists', 'dentists', 'fa-solid fa-heart-pulse'),
(3, 1, 'Doctors & Clinics', 'doctors-clinics', 'fa-solid fa-heart-pulse'),
(4, 1, 'Pharmacies', 'pharmacies', 'fa-solid fa-heart-pulse'),
(5, NULL, 'Legal Services', 'legal-services', 'fa-solid fa-scale-balanced'),
(6, 5, 'Family Lawyers', 'family-lawyers', 'fa-solid fa-scale-balanced'),
(7, 5, 'Corporate Lawyers', 'corporate-lawyers', 'fa-solid fa-scale-balanced'),
(8, NULL, 'Restaurants & Cafes', 'restaurants-cafes', 'fa-solid fa-utensils'),
(9, 8, 'Cafes', 'cafes', 'fa-solid fa-utensils'),
(10, 8, 'Fine Dining', 'fine-dining', 'fa-solid fa-utensils'),
(11, 8, 'Fast Food', 'fast-food', 'fa-solid fa-utensils'),
(12, NULL, 'Home Services', 'home-services', 'fa-solid fa-screwdriver-wrench'),
(13, 12, 'Plumbers', 'plumbers', 'fa-solid fa-screwdriver-wrench'),
(14, 12, 'Electricians', 'electricians', 'fa-solid fa-screwdriver-wrench'),
(15, 12, 'Cleaning Services', 'cleaning-services', 'fa-solid fa-screwdriver-wrench'),
(16, NULL, 'Real Estate', 'real-estate', 'fa-solid fa-building'),
(17, 16, 'Real Estate Agents', 'real-estate-agents', 'fa-solid fa-building'),
(18, 16, 'Property Management', 'property-management', 'fa-solid fa-building'),
(19, NULL, 'Education', 'education', 'fa-solid fa-graduation-cap'),
(20, 19, 'Tutors', 'tutors', 'fa-solid fa-graduation-cap'),
(21, 19, 'Schools & Academies', 'schools-academies', 'fa-solid fa-graduation-cap'),
(22, NULL, 'Beauty & Spa', 'beauty-spa', 'fa-solid fa-spa'),
(23, 22, 'Salons', 'salons', 'fa-solid fa-spa'),
(24, 22, 'Spas & Wellness', 'spas-wellness', 'fa-solid fa-spa'),
(25, NULL, 'Automotive', 'automotive', 'fa-solid fa-car'),
(26, 25, 'Car Repair', 'car-repair', 'fa-solid fa-car'),
(27, 25, 'Car Dealers', 'car-dealers', 'fa-solid fa-car'),
(28, NULL, 'Fitness', 'fitness', 'fa-solid fa-dumbbell'),
(29, 28, 'Gyms', 'gyms', 'fa-solid fa-dumbbell'),
(30, 28, 'Yoga Studios', 'yoga-studios', 'fa-solid fa-dumbbell'),
(31, NULL, 'IT & Marketing', 'it-marketing', 'fa-solid fa-laptop-code'),
(32, 31, 'Web Design', 'web-design', 'fa-solid fa-laptop-code'),
(33, 31, 'Digital Marketing', 'digital-marketing', 'fa-solid fa-laptop-code');

INSERT INTO cities (id, name, slug, state, country) VALUES
(1, 'Lahore', 'lahore', 'Punjab', 'Pakistan'),
(2, 'Karachi', 'karachi', 'Sindh', 'Pakistan'),
(3, 'Islamabad', 'islamabad', 'ICT', 'Pakistan'),
(4, 'Rawalpindi', 'rawalpindi', 'Punjab', 'Pakistan'),
(5, 'Faisalabad', 'faisalabad', 'Punjab', 'Pakistan'),
(6, 'Dubai', 'dubai', 'Dubai', 'United Arab Emirates'),
(7, 'London', 'london', 'England', 'United Kingdom'),
(8, 'New York', 'new-york', 'NY', 'United States');

INSERT INTO users (id, name, email, password, role, status, plan_id, created_at) VALUES
(1, 'Site Admin', 'admin@example.com', '$2y$10$d2BofB2FQiIvpWsO8Pc9yumayAhCFtJAxx.bZIneg7Yckps0LE88y', 'admin', 'active', NULL, NOW() - INTERVAL 120 DAY),
(2, 'Fatima Khan', 'member@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 99 DAY),
(3, 'Hamza Khan', 'brightcare3@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 98 DAY),
(4, 'Ayesha Ahmed', 'medplus4@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 64 DAY),
(5, 'Sophia Qureshi', 'khan5@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 87 DAY),
(6, 'Omar Malik', 'apex6@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 42 DAY),
(7, 'Fatima Butt', 'the7@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 108 DAY),
(8, 'Zainab Qureshi', 'saffron8@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 90 DAY),
(9, 'Bilal Brown', 'burger9@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 21 DAY),
(10, 'John Butt', 'flowfix10@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 107 DAY),
(11, 'Bilal Qureshi', 'powerline11@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 12 DAY),
(12, 'Sara Wilson', 'sparkleclean12@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 13 DAY),
(13, 'David Butt', 'prime13@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 101 DAY),
(14, 'Ali Brown', 'urbannest14@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 43 DAY),
(15, 'Usman Sheikh', 'star15@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 25 DAY),
(16, 'Maryam Raza', 'little16@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 92 DAY),
(17, 'Ali Raza', 'glamour17@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 56 DAY),
(18, 'Fatima Sheikh', 'serenity18@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 69 DAY),
(19, 'Sophia Ahmed', 'autocare19@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 89 DAY),
(20, 'Ayesha Ahmed', 'elite20@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 88 DAY),
(21, 'David Ahmed', 'iron21@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 100 DAY),
(22, 'John Wilson', 'lotus22@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 94 DAY),
(23, 'Ali Malik', 'pixelcraft23@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, NOW() - INTERVAL 87 DAY),
(24, 'Sophia Malik', 'growthpeak24@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 77 DAY),
(25, 'Fatima Wilson', 'ocean25@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 105 DAY),
(26, 'Emma Ahmed', 'city26@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 98 DAY),
(27, 'Ali Brown', 'healthfirst27@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 29 DAY),
(28, 'Bilal Raza', 'quickfix28@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, NOW() - INTERVAL 99 DAY),
(29, 'Ahmed Khan', 'manhattan29@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, NOW() - INTERVAL 75 DAY),
(30, 'Imran Shah', 'imran@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'pending', 1, NOW() - INTERVAL 1 DAY);

INSERT INTO member_profiles (user_id, company, slug, tagline, about, phone, website, address, city_id, logo, cover, hours, facebook, instagram, linkedin, views) VALUES
(2, 'Smile Dental Clinic', 'smile-dental-clinic', 'Gentle, modern dental care for the whole family', 'Smile Dental Clinic offers complete dental care including checkups, cleaning, whitening, braces and implants. Our experienced dentists use the latest technology in a calm, comfortable environment.', '+92 315 4744854', 'https://smiledentalclinic.example.com', 'Plot 36, Johar Town', 1, 'https://ui-avatars.com/api/?name=Smile+Dental+Clinic&background=4f46e5&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/smile-dental-clinic/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 459),
(3, 'BrightCare Family Clinic', 'brightcare-family-clinic', 'Your trusted neighbourhood family doctors', 'BrightCare is a multi-specialty family clinic with general physicians, paediatricians and an in-house lab. Walk-ins welcome, same-day appointments available.', '+92 334 3094235', 'https://brightcarefamilyclinic.example.com', 'Plot 97, PECHS', 2, 'https://ui-avatars.com/api/?name=BrightCare+Family+Clinic&background=0ea5e9&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/brightcare-family-clinic/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 362),
(4, 'MedPlus Pharmacy', 'medplus-pharmacy', 'Genuine medicines, delivered 24/7', 'MedPlus is a licensed pharmacy offering genuine medicines, health devices and free home delivery around the clock.', '+92 317 4684531', 'https://medpluspharmacy.example.com', 'Plot 176, E-11', 3, 'https://ui-avatars.com/api/?name=MedPlus+Pharmacy&background=10b981&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/medplus-pharmacy/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 1368),
(5, 'Khan & Associates Law', 'khan-associates-law', 'Compassionate family law experts', 'Khan & Associates handle divorce, custody, inheritance and family settlements with discretion and care. Free first consultation.', '+92 309 5443951', 'https://khanassociateslaw.example.com', 'Plot 36, Model Town', 1, 'https://ui-avatars.com/api/?name=Khan+and+Associates+Law&background=f59e0b&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/khan-associates-law/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1050),
(6, 'Apex Corporate Legal', 'apex-corporate-legal', 'Company formation, contracts & compliance', 'Apex Corporate Legal helps startups and enterprises with company setup, contracts, trademarks and regulatory compliance across the UAE.', '+971 564 1054447', 'https://apexcorporatelegal.example.com', 'Plot 185, Dubai Marina', 6, 'https://ui-avatars.com/api/?name=Apex+Corporate+Legal&background=ef4444&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/apex-corporate-legal/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1118),
(7, 'The Roasted Bean', 'the-roasted-bean', 'Specialty coffee & all-day breakfast', 'A cosy specialty coffee shop serving single-origin brews, fresh pastries and all-day breakfast. Free Wi-Fi and a quiet work corner.', '+92 315 1971823', 'https://theroastedbean.example.com', 'Plot 62, F-10', 3, 'https://ui-avatars.com/api/?name=The+Roasted+Bean&background=8b5cf6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/the-roasted-bean/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 2363),
(8, 'Saffron Fine Dining', 'saffron-fine-dining', 'Modern Pakistani cuisine, elegantly served', 'Saffron reimagines classic Pakistani and Mughlai dishes with a modern twist. Perfect for family dinners and corporate events.', '+92 328 9683481', 'https://saffronfinedining.example.com', 'Plot 116, Johar Town', 1, 'https://ui-avatars.com/api/?name=Saffron+Fine+Dining&background=ec4899&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/saffron-fine-dining/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 535),
(9, 'Burger Lab Express', 'burger-lab-express', 'Smash burgers made fresh', 'Juicy smash burgers, loaded fries and thick shakes made fresh to order. Dine-in, takeaway and delivery.', '+92 315 8935169', 'https://burgerlabexpress.example.com', 'Plot 105, PECHS', 2, 'https://ui-avatars.com/api/?name=Burger+Lab+Express&background=14b8a6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/burger-lab-express/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 819),
(10, 'FlowFix Plumbing', 'flowfix-plumbing', 'Fast, reliable plumbers on call', 'FlowFix provides leak repairs, pipe fitting, water tank cleaning and bathroom installations. Same-day service across Lahore.', '+92 315 4214348', 'https://flowfixplumbing.example.com', 'Plot 49, Gulberg III', 1, 'https://ui-avatars.com/api/?name=FlowFix+Plumbing&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/flowfix-plumbing/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 2236),
(11, 'PowerLine Electricians', 'powerline-electricians', 'Certified electricians for home & office', 'Wiring, UPS and solar installation, DB boards and fault finding by certified electricians. 6-month workmanship warranty.', '+92 324 1036161', 'https://powerlineelectricians.example.com', 'Plot 100, Saddar', 4, 'https://ui-avatars.com/api/?name=PowerLine+Electricians&background=6366f1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/powerline-electricians/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1126),
(12, 'SparkleClean Services', 'sparkleclean-services', 'Deep cleaning for homes & offices', 'Professional deep cleaning, sofa and carpet shampooing and move-in/move-out cleaning with eco-friendly products.', '+971 513 3011363', 'https://sparklecleanservices.example.com', 'Plot 146, Al Barsha', 6, 'https://ui-avatars.com/api/?name=SparkleClean+Services&background=4f46e5&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/sparkleclean-services/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1048),
(13, 'Prime Estate Advisors', 'prime-estate-advisors', 'Buy, sell & rent with confidence', 'Prime Estate Advisors help you buy, sell and rent residential and commercial property in Islamabad and Rawalpindi with verified listings.', '+92 300 8688755', 'https://primeestateadvisors.example.com', 'Plot 160, F-7 Markaz', 3, 'https://ui-avatars.com/api/?name=Prime+Estate+Advisors&background=0ea5e9&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/prime-estate-advisors/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 2346),
(14, 'UrbanNest Property Management', 'urbannest-property-management', 'Hassle-free property management', 'Tenant finding, rent collection, maintenance and inspections for landlords across London.', '+971 999 3253031', 'https://urbannestpropertymanagement.example.com', 'Plot 68, Camden', 7, 'https://ui-avatars.com/api/?name=UrbanNest+Property+Management&background=10b981&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/urbannest-property-management/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 512),
(15, 'Star Tutors Academy', 'star-tutors-academy', 'O/A Level & entry test experts', 'Experienced tutors for O/A Levels, matric, FSc and MDCAT/ECAT preparation. Online and in-person classes.', '+92 335 8175395', 'https://startutorsacademy.example.com', 'Plot 144, Model Town', 1, 'https://ui-avatars.com/api/?name=Star+Tutors+Academy&background=f59e0b&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/star-tutors-academy/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 79),
(16, 'Little Scholars Montessori', 'little-scholars-montessori', 'Where little minds grow', 'A caring Montessori and primary school with small class sizes, activity-based learning and a safe campus.', '+92 342 2724590', 'https://littlescholarsmontessori.example.com', 'Plot 91, D Ground', 5, 'https://ui-avatars.com/api/?name=Little+Scholars+Montessori&background=ef4444&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/little-scholars-montessori/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 2333),
(17, 'Glamour Studio Salon', 'glamour-studio-salon', 'Hair, makeup & bridal specialists', 'Haircuts, colouring, keratin treatments, party and bridal makeup by expert stylists.', '+92 317 2164686', 'https://glamourstudiosalon.example.com', 'Plot 198, Gulshan-e-Iqbal', 2, 'https://ui-avatars.com/api/?name=Glamour+Studio+Salon&background=8b5cf6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/glamour-studio-salon/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1183),
(18, 'Serenity Day Spa', 'serenity-day-spa', 'Relax, restore, rejuvenate', 'Massages, facials, body treatments and wellness packages in a peaceful luxury setting.', '+1 518 6472441', 'https://serenitydayspa.example.com', 'Plot 104, Dubai Marina', 6, 'https://ui-avatars.com/api/?name=Serenity+Day+Spa&background=ec4899&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/serenity-day-spa/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1251),
(19, 'AutoCare Workshop', 'autocare-workshop', 'Complete car care under one roof', 'Engine tuning, AC repair, denting and painting, and computerised diagnostics for all makes.', '+92 318 9647849', 'https://autocareworkshop.example.com', 'Plot 170, Gulberg III', 1, 'https://ui-avatars.com/api/?name=AutoCare+Workshop&background=14b8a6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/autocare-workshop/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1412),
(20, 'Elite Motors', 'elite-motors', 'Certified pre-owned cars', 'Inspected and certified used cars with easy financing and trade-in options.', '+92 348 2788238', 'https://elitemotors.example.com', 'Plot 200, F-7 Markaz', 3, 'https://ui-avatars.com/api/?name=Elite+Motors&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/elite-motors/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 1781),
(21, 'Iron Temple Gym', 'iron-temple-gym', 'Train hard. Get results.', 'A fully equipped gym with personal trainers, cardio zone, CrossFit and separate ladies timings.', '+92 328 5348512', 'https://irontemplegym.example.com', 'Plot 193, Model Town', 1, 'https://ui-avatars.com/api/?name=Iron+Temple+Gym&background=6366f1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/iron-temple-gym/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1052),
(22, 'Lotus Yoga Studio', 'lotus-yoga-studio', 'Yoga for every body', 'Hatha, vinyasa and prenatal yoga classes for all levels in a bright Brooklyn studio.', '+1 489 9002392', 'https://lotusyogastudio.example.com', 'Plot 2, Manhattan', 8, 'https://ui-avatars.com/api/?name=Lotus+Yoga+Studio&background=4f46e5&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/lotus-yoga-studio/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 1480),
(23, 'PixelCraft Web Studio', 'pixelcraft-web-studio', 'Websites that grow your business', 'Custom websites, e-commerce stores and landing pages designed for speed, SEO and conversions.', '+92 308 8746014', 'https://pixelcraftwebstudio.example.com', 'Plot 47, Model Town', 1, 'https://ui-avatars.com/api/?name=PixelCraft+Web+Studio&background=0ea5e9&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/pixelcraft-web-studio/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 245),
(24, 'GrowthPeak Digital', 'growthpeak-digital', 'SEO, ads & social media that convert', 'Data-driven SEO, Google Ads, Meta Ads and social media management for local and international brands.', '+92 329 5299055', 'https://growthpeakdigital.example.com', 'Plot 197, DHA Phase 6', 2, 'https://ui-avatars.com/api/?name=GrowthPeak+Digital&background=10b981&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/growthpeak-digital/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1550),
(25, 'Ocean View Cafe', 'ocean-view-cafe', 'Sea breeze & great coffee', 'Seaside cafe with coffee, smoothies and continental breakfast overlooking the Arabian Sea.', '+92 322 9937982', 'https://oceanviewcafe.example.com', 'Plot 110, Clifton Block 5', 2, 'https://ui-avatars.com/api/?name=Ocean+View+Cafe&background=f59e0b&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/ocean-view-cafe/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 1557),
(26, 'City Smiles Orthodontics', 'city-smiles-orthodontics', 'Braces & clear aligners', 'Specialist orthodontic care including braces, clear aligners and retainers for kids and adults.', '+1 376 9111742', 'https://citysmilesorthodontics.example.com', 'Plot 120, Camden', 7, 'https://ui-avatars.com/api/?name=City+Smiles+Orthodontics&background=ef4444&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/city-smiles-orthodontics/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 1824),
(27, 'HealthFirst Diagnostics', 'healthfirst-diagnostics', 'Accurate lab tests, fast reports', 'Blood tests, X-ray, ultrasound and home sample collection with online reports within 24 hours.', '+92 315 7818732', 'https://healthfirstdiagnostics.example.com', 'Plot 126, Gulberg III', 1, 'https://ui-avatars.com/api/?name=HealthFirst+Diagnostics&background=8b5cf6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/healthfirst-diagnostics/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 2314),
(28, 'QuickFix Home Repairs', 'quickfix-home-repairs', 'One call for every home repair', 'Plumbing, carpentry, painting and small electrical jobs by trusted handymen.', '+92 317 9801946', 'https://quickfixhomerepairs.example.com', 'Plot 153, E-11', 3, 'https://ui-avatars.com/api/?name=QuickFix+Home+Repairs&background=ec4899&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/quickfix-home-repairs/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', '', 1199),
(29, 'Manhattan Law Partners', 'manhattan-law-partners', 'Business law you can trust', 'Mergers, contracts, employment law and startup counsel for growing businesses.', '+1 229 9235577', 'https://manhattanlawpartners.example.com', 'Plot 27, Brooklyn', 8, 'https://ui-avatars.com/api/?name=Manhattan+Law+Partners&background=14b8a6&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/manhattan-law-partners/1400/500', 'Mon-Sat: 9:00 AM - 9:00 PM
Sunday: Closed', 'https://facebook.com', 'https://instagram.com', 'https://linkedin.com', 90),
(30, 'Shah Tailors & Boutique', 'shah-tailors-boutique', 'Custom stitching for men & women', 'Tailor-made suits, shalwar kameez and bridal wear.', '+92 321 5551234', '', 'Anarkali Bazaar', 1, 'https://ui-avatars.com/api/?name=Shah+Tailors&background=64748b&color=fff&size=256&bold=true&format=png', '', '', '', '', '', 0);

INSERT INTO member_categories (user_id, category_id) VALUES
(2, 1),
(2, 2),
(3, 1),
(3, 3),
(4, 1),
(4, 4),
(5, 5),
(5, 6),
(6, 5),
(6, 7),
(7, 8),
(7, 9),
(8, 8),
(8, 10),
(9, 8),
(9, 11),
(10, 12),
(10, 13),
(11, 12),
(11, 14),
(12, 12),
(12, 15),
(13, 16),
(13, 17),
(14, 16),
(14, 18),
(15, 19),
(15, 20),
(16, 19),
(16, 21),
(17, 22),
(17, 23),
(18, 22),
(18, 24),
(19, 25),
(19, 26),
(20, 25),
(20, 27),
(21, 28),
(21, 29),
(22, 28),
(22, 30),
(23, 31),
(23, 32),
(24, 31),
(24, 33),
(25, 8),
(25, 9),
(26, 1),
(26, 2),
(27, 1),
(27, 3),
(28, 12),
(28, 13),
(29, 5),
(29, 7);

INSERT INTO member_photos (user_id, file) VALUES
(2, 'https://picsum.photos/seed/smile-dental-clinic-0/900/650'),
(2, 'https://picsum.photos/seed/smile-dental-clinic-1/900/650'),
(2, 'https://picsum.photos/seed/smile-dental-clinic-2/900/650'),
(3, 'https://picsum.photos/seed/brightcare-family-clinic-0/900/650'),
(3, 'https://picsum.photos/seed/brightcare-family-clinic-1/900/650'),
(3, 'https://picsum.photos/seed/brightcare-family-clinic-2/900/650'),
(3, 'https://picsum.photos/seed/brightcare-family-clinic-3/900/650'),
(3, 'https://picsum.photos/seed/brightcare-family-clinic-4/900/650'),
(4, 'https://picsum.photos/seed/medplus-pharmacy-0/900/650'),
(4, 'https://picsum.photos/seed/medplus-pharmacy-1/900/650'),
(5, 'https://picsum.photos/seed/khan-associates-law-0/900/650'),
(5, 'https://picsum.photos/seed/khan-associates-law-1/900/650'),
(5, 'https://picsum.photos/seed/khan-associates-law-2/900/650'),
(5, 'https://picsum.photos/seed/khan-associates-law-3/900/650'),
(5, 'https://picsum.photos/seed/khan-associates-law-4/900/650'),
(6, 'https://picsum.photos/seed/apex-corporate-legal-0/900/650'),
(6, 'https://picsum.photos/seed/apex-corporate-legal-1/900/650'),
(6, 'https://picsum.photos/seed/apex-corporate-legal-2/900/650'),
(6, 'https://picsum.photos/seed/apex-corporate-legal-3/900/650'),
(7, 'https://picsum.photos/seed/the-roasted-bean-0/900/650'),
(7, 'https://picsum.photos/seed/the-roasted-bean-1/900/650'),
(7, 'https://picsum.photos/seed/the-roasted-bean-2/900/650'),
(8, 'https://picsum.photos/seed/saffron-fine-dining-0/900/650'),
(8, 'https://picsum.photos/seed/saffron-fine-dining-1/900/650'),
(8, 'https://picsum.photos/seed/saffron-fine-dining-2/900/650'),
(8, 'https://picsum.photos/seed/saffron-fine-dining-3/900/650'),
(9, 'https://picsum.photos/seed/burger-lab-express-0/900/650'),
(9, 'https://picsum.photos/seed/burger-lab-express-1/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-0/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-1/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-2/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-3/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-4/900/650'),
(10, 'https://picsum.photos/seed/flowfix-plumbing-5/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-0/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-1/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-2/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-3/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-4/900/650'),
(11, 'https://picsum.photos/seed/powerline-electricians-5/900/650'),
(12, 'https://picsum.photos/seed/sparkleclean-services-0/900/650'),
(12, 'https://picsum.photos/seed/sparkleclean-services-1/900/650'),
(12, 'https://picsum.photos/seed/sparkleclean-services-2/900/650'),
(13, 'https://picsum.photos/seed/prime-estate-advisors-0/900/650'),
(13, 'https://picsum.photos/seed/prime-estate-advisors-1/900/650'),
(13, 'https://picsum.photos/seed/prime-estate-advisors-2/900/650'),
(14, 'https://picsum.photos/seed/urbannest-property-management-0/900/650'),
(14, 'https://picsum.photos/seed/urbannest-property-management-1/900/650'),
(14, 'https://picsum.photos/seed/urbannest-property-management-2/900/650'),
(15, 'https://picsum.photos/seed/star-tutors-academy-0/900/650'),
(15, 'https://picsum.photos/seed/star-tutors-academy-1/900/650'),
(15, 'https://picsum.photos/seed/star-tutors-academy-2/900/650'),
(16, 'https://picsum.photos/seed/little-scholars-montessori-0/900/650'),
(16, 'https://picsum.photos/seed/little-scholars-montessori-1/900/650'),
(17, 'https://picsum.photos/seed/glamour-studio-salon-0/900/650'),
(17, 'https://picsum.photos/seed/glamour-studio-salon-1/900/650'),
(17, 'https://picsum.photos/seed/glamour-studio-salon-2/900/650'),
(17, 'https://picsum.photos/seed/glamour-studio-salon-3/900/650'),
(17, 'https://picsum.photos/seed/glamour-studio-salon-4/900/650'),
(18, 'https://picsum.photos/seed/serenity-day-spa-0/900/650'),
(18, 'https://picsum.photos/seed/serenity-day-spa-1/900/650'),
(18, 'https://picsum.photos/seed/serenity-day-spa-2/900/650'),
(18, 'https://picsum.photos/seed/serenity-day-spa-3/900/650'),
(19, 'https://picsum.photos/seed/autocare-workshop-0/900/650'),
(19, 'https://picsum.photos/seed/autocare-workshop-1/900/650'),
(19, 'https://picsum.photos/seed/autocare-workshop-2/900/650'),
(20, 'https://picsum.photos/seed/elite-motors-0/900/650'),
(20, 'https://picsum.photos/seed/elite-motors-1/900/650'),
(21, 'https://picsum.photos/seed/iron-temple-gym-0/900/650'),
(21, 'https://picsum.photos/seed/iron-temple-gym-1/900/650'),
(21, 'https://picsum.photos/seed/iron-temple-gym-2/900/650'),
(21, 'https://picsum.photos/seed/iron-temple-gym-3/900/650'),
(21, 'https://picsum.photos/seed/iron-temple-gym-4/900/650'),
(22, 'https://picsum.photos/seed/lotus-yoga-studio-0/900/650'),
(22, 'https://picsum.photos/seed/lotus-yoga-studio-1/900/650'),
(23, 'https://picsum.photos/seed/pixelcraft-web-studio-0/900/650'),
(23, 'https://picsum.photos/seed/pixelcraft-web-studio-1/900/650'),
(23, 'https://picsum.photos/seed/pixelcraft-web-studio-2/900/650'),
(23, 'https://picsum.photos/seed/pixelcraft-web-studio-3/900/650'),
(23, 'https://picsum.photos/seed/pixelcraft-web-studio-4/900/650'),
(24, 'https://picsum.photos/seed/growthpeak-digital-0/900/650'),
(24, 'https://picsum.photos/seed/growthpeak-digital-1/900/650'),
(24, 'https://picsum.photos/seed/growthpeak-digital-2/900/650'),
(24, 'https://picsum.photos/seed/growthpeak-digital-3/900/650'),
(25, 'https://picsum.photos/seed/ocean-view-cafe-0/900/650'),
(25, 'https://picsum.photos/seed/ocean-view-cafe-1/900/650'),
(26, 'https://picsum.photos/seed/city-smiles-orthodontics-0/900/650'),
(26, 'https://picsum.photos/seed/city-smiles-orthodontics-1/900/650'),
(26, 'https://picsum.photos/seed/city-smiles-orthodontics-2/900/650'),
(26, 'https://picsum.photos/seed/city-smiles-orthodontics-3/900/650'),
(26, 'https://picsum.photos/seed/city-smiles-orthodontics-4/900/650'),
(27, 'https://picsum.photos/seed/healthfirst-diagnostics-0/900/650'),
(27, 'https://picsum.photos/seed/healthfirst-diagnostics-1/900/650'),
(27, 'https://picsum.photos/seed/healthfirst-diagnostics-2/900/650'),
(27, 'https://picsum.photos/seed/healthfirst-diagnostics-3/900/650'),
(28, 'https://picsum.photos/seed/quickfix-home-repairs-0/900/650'),
(28, 'https://picsum.photos/seed/quickfix-home-repairs-1/900/650'),
(29, 'https://picsum.photos/seed/manhattan-law-partners-0/900/650'),
(29, 'https://picsum.photos/seed/manhattan-law-partners-1/900/650'),
(29, 'https://picsum.photos/seed/manhattan-law-partners-2/900/650'),
(29, 'https://picsum.photos/seed/manhattan-law-partners-3/900/650'),
(29, 'https://picsum.photos/seed/manhattan-law-partners-4/900/650');

INSERT INTO reviews (member_id, name, email, rating, comment, reply, status, created_at) VALUES
(2, 'Ahmed K.', 'ahmed-k@mail.com', 5, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 30 DAY),
(2, 'Ali B.', 'ali-b@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 29 DAY),
(2, 'David W.', 'david-w@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 21 DAY),
(2, 'Emma B.', 'emma-b@mail.com', 5, 'Good experience overall, will come back again.', NULL, 'approved', NOW() - INTERVAL 28 DAY),
(2, 'Omar M.', 'omar-m@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 13 DAY),
(3, 'Bilal M.', 'bilal-m@mail.com', 5, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 38 DAY),
(3, 'Sara R.', 'sara-r@mail.com', 3, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 49 DAY),
(3, 'Hamza S.', 'hamza-s@mail.com', 4, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 21 DAY),
(3, 'Maryam B.', 'maryam-b@mail.com', 5, 'Top quality work, exceeded my expectations.', NULL, 'approved', NOW() - INTERVAL 90 DAY),
(4, 'Ayesha K.', 'ayesha-k@mail.com', 3, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 52 DAY),
(4, 'Hamza M.', 'hamza-m@mail.com', 5, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 28 DAY),
(5, 'John B.', 'john-b@mail.com', 5, 'Good experience overall, will come back again.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 66 DAY),
(5, 'Sophia M.', 'sophia-m@mail.com', 3, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 15 DAY),
(5, 'Usman A.', 'usman-a@mail.com', 3, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 77 DAY),
(5, 'Sara Q.', 'sara-q@mail.com', 4, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 68 DAY),
(5, 'Hamza B.', 'hamza-b@mail.com', 3, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 88 DAY),
(6, 'Zainab B.', 'zainab-b@mail.com', 4, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 20 DAY),
(6, 'Maryam A.', 'maryam-a@mail.com', 4, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 77 DAY),
(7, 'Sophia M.', 'sophia-m@mail.com', 3, 'Good experience overall, will come back again.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 17 DAY),
(7, 'Sophia B.', 'sophia-b@mail.com', 5, 'Top quality work, exceeded my expectations.', NULL, 'approved', NOW() - INTERVAL 68 DAY),
(8, 'Sara B.', 'sara-b@mail.com', 5, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 76 DAY),
(8, 'Ayesha K.', 'ayesha-k@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 30 DAY),
(8, 'Sara K.', 'sara-k@mail.com', 3, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 10 DAY),
(9, 'Fatima Q.', 'fatima-q@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 53 DAY),
(9, 'David K.', 'david-k@mail.com', 4, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 8 DAY),
(10, 'Emma A.', 'emma-a@mail.com', 5, 'They really know what they are doing. Five stars!', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 32 DAY),
(10, 'Sara S.', 'sara-s@mail.com', 3, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 7 DAY),
(10, 'Ali M.', 'ali-m@mail.com', 3, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 22 DAY),
(11, 'Emma B.', 'emma-b@mail.com', 4, 'They really know what they are doing. Five stars!', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 20 DAY),
(11, 'Bilal S.', 'bilal-s@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 75 DAY),
(11, 'Ahmed B.', 'ahmed-b@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 75 DAY),
(11, 'Sophia B.', 'sophia-b@mail.com', 3, 'Good experience overall, will come back again.', NULL, 'approved', NOW() - INTERVAL 8 DAY),
(12, 'Emma W.', 'emma-w@mail.com', 4, 'Clean place and great customer care.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 34 DAY),
(12, 'Bilal B.', 'bilal-b@mail.com', 5, 'Top quality work, exceeded my expectations.', NULL, 'approved', NOW() - INTERVAL 51 DAY),
(13, 'Bilal B.', 'bilal-b@mail.com', 5, 'Good experience overall, will come back again.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 45 DAY),
(13, 'Sara R.', 'sara-r@mail.com', 5, 'Top quality work, exceeded my expectations.', NULL, 'approved', NOW() - INTERVAL 21 DAY),
(14, 'Hamza S.', 'hamza-s@mail.com', 4, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 44 DAY),
(14, 'Bilal S.', 'bilal-s@mail.com', 4, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 33 DAY),
(14, 'Ahmed M.', 'ahmed-m@mail.com', 4, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 36 DAY),
(15, 'Usman B.', 'usman-b@mail.com', 5, 'Clean place and great customer care.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 75 DAY),
(15, 'Usman Q.', 'usman-q@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 40 DAY),
(16, 'Usman R.', 'usman-r@mail.com', 3, 'Good experience overall, will come back again.', NULL, 'approved', NOW() - INTERVAL 23 DAY),
(16, 'Emma K.', 'emma-k@mail.com', 5, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 53 DAY),
(16, 'Ayesha S.', 'ayesha-s@mail.com', 5, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 49 DAY),
(16, 'Ahmed S.', 'ahmed-s@mail.com', 5, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 59 DAY),
(16, 'Maryam S.', 'maryam-s@mail.com', 3, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 29 DAY),
(17, 'Omar K.', 'omar-k@mail.com', 5, 'Top quality work, exceeded my expectations.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 23 DAY),
(17, 'Hamza K.', 'hamza-k@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 45 DAY),
(17, 'Omar Q.', 'omar-q@mail.com', 4, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 50 DAY),
(17, 'Bilal S.', 'bilal-s@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 1 DAY),
(17, 'Bilal B.', 'bilal-b@mail.com', 4, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 86 DAY),
(18, 'Emma Q.', 'emma-q@mail.com', 4, 'Good experience overall, will come back again.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 79 DAY),
(18, 'Zainab Q.', 'zainab-q@mail.com', 4, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 39 DAY),
(18, 'Zainab R.', 'zainab-r@mail.com', 4, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 60 DAY),
(19, 'Zainab R.', 'zainab-r@mail.com', 3, 'Quick response and fair prices.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 19 DAY),
(19, 'Ali K.', 'ali-k@mail.com', 5, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 79 DAY),
(19, 'Sara S.', 'sara-s@mail.com', 4, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 90 DAY),
(20, 'Hina B.', 'hina-b@mail.com', 4, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 72 DAY),
(20, 'Ayesha M.', 'ayesha-m@mail.com', 4, 'Good experience overall, will come back again.', NULL, 'approved', NOW() - INTERVAL 60 DAY),
(20, 'Omar S.', 'omar-s@mail.com', 4, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 71 DAY),
(21, 'Ayesha S.', 'ayesha-s@mail.com', 4, 'Very professional and friendly staff.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 37 DAY),
(21, 'Ayesha S.', 'ayesha-s@mail.com', 5, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 70 DAY),
(21, 'Sara A.', 'sara-a@mail.com', 5, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 50 DAY),
(21, 'Usman R.', 'usman-r@mail.com', 5, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 53 DAY),
(21, 'Omar B.', 'omar-b@mail.com', 4, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 8 DAY),
(22, 'John Q.', 'john-q@mail.com', 4, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 63 DAY),
(22, 'Ayesha S.', 'ayesha-s@mail.com', 4, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 4 DAY),
(22, 'John B.', 'john-b@mail.com', 4, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 22 DAY),
(22, 'David A.', 'david-a@mail.com', 4, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 51 DAY),
(23, 'Omar R.', 'omar-r@mail.com', 4, 'Clean place and great customer care.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 44 DAY),
(23, 'John S.', 'john-s@mail.com', 3, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 33 DAY),
(23, 'Sara S.', 'sara-s@mail.com', 5, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 45 DAY),
(23, 'Ayesha M.', 'ayesha-m@mail.com', 3, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 4 DAY),
(23, 'Ayesha R.', 'ayesha-r@mail.com', 3, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 80 DAY),
(24, 'Hina S.', 'hina-s@mail.com', 5, 'Excellent service, highly recommended!', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 40 DAY),
(24, 'John Q.', 'john-q@mail.com', 4, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 10 DAY),
(25, 'Omar K.', 'omar-k@mail.com', 3, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 63 DAY),
(25, 'Fatima Q.', 'fatima-q@mail.com', 5, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 20 DAY),
(26, 'Ayesha M.', 'ayesha-m@mail.com', 5, 'They really know what they are doing. Five stars!', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 32 DAY),
(26, 'David W.', 'david-w@mail.com', 4, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 44 DAY),
(26, 'Ali S.', 'ali-s@mail.com', 3, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 24 DAY),
(26, 'Sophia R.', 'sophia-r@mail.com', 5, 'Top quality work, exceeded my expectations.', NULL, 'approved', NOW() - INTERVAL 44 DAY),
(27, 'Sophia S.', 'sophia-s@mail.com', 3, 'Excellent service, highly recommended!', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 12 DAY),
(27, 'Zainab R.', 'zainab-r@mail.com', 4, 'Quick response and fair prices.', NULL, 'approved', NOW() - INTERVAL 40 DAY),
(27, 'Maryam S.', 'maryam-s@mail.com', 4, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 55 DAY),
(27, 'Omar B.', 'omar-b@mail.com', 4, 'They really know what they are doing. Five stars!', NULL, 'approved', NOW() - INTERVAL 35 DAY),
(27, 'Zainab S.', 'zainab-s@mail.com', 5, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 25 DAY),
(28, 'Bilal S.', 'bilal-s@mail.com', 5, 'Clean place and great customer care.', NULL, 'approved', NOW() - INTERVAL 23 DAY),
(28, 'Zainab K.', 'zainab-k@mail.com', 4, 'Good experience overall, will come back again.', NULL, 'approved', NOW() - INTERVAL 36 DAY),
(29, 'Sophia S.', 'sophia-s@mail.com', 5, 'Good experience overall, will come back again.', 'Thank you for your kind words! We look forward to seeing you again.', 'approved', NOW() - INTERVAL 7 DAY),
(29, 'Hamza S.', 'hamza-s@mail.com', 5, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 52 DAY),
(29, 'Sophia M.', 'sophia-m@mail.com', 4, 'Excellent service, highly recommended!', NULL, 'approved', NOW() - INTERVAL 20 DAY),
(29, 'Usman W.', 'usman-w@mail.com', 5, 'Very professional and friendly staff.', NULL, 'approved', NOW() - INTERVAL 32 DAY),
(29, 'Fatima B.', 'fatima-b@mail.com', 3, 'Decent service but a bit of waiting time.', NULL, 'approved', NOW() - INTERVAL 78 DAY),
(2, 'Nadia R.', 'nadia@mail.com', 4, 'Nice clinic, but parking is difficult.', NULL, 'pending', NOW()),
(10, 'Kamran A.', 'kamran@mail.com', 5, 'Fixed our leak in 30 minutes. Amazing!', NULL, 'pending', NOW());

INSERT INTO posts (user_id, type, title, content, event_date, location, price, image, status, created_at) VALUES
(2, 'blog', '5 Habits for Healthier Teeth', 'Brush twice a day for two minutes, floss daily, cut down on sugary drinks, drink plenty of water and visit your dentist every six months. Small habits make a big difference to your smile over the years.', NULL, '', '', 'https://picsum.photos/seed/teeth-blog/900/550', 'published', NOW() - INTERVAL 29 DAY),
(23, 'blog', 'Why Every Small Business Needs a Website in 2026', 'Customers search online before they visit. A fast, mobile-friendly website builds trust, shows up on Google and works for you 24/7. Here is what your site should include: clear services, reviews, contact options and a simple booking flow.', NULL, '', '', 'https://picsum.photos/seed/website-blog/900/550', 'published', NOW() - INTERVAL 29 DAY),
(24, 'blog', 'Local SEO: Get Found on Google Maps', 'Claim your Google Business Profile, keep your name, address and phone consistent everywhere, collect genuine reviews and post updates regularly. Directory listings like this one also help search engines trust your business.', NULL, '', '', 'https://picsum.photos/seed/seo-blog/900/550', 'published', NOW() - INTERVAL 20 DAY),
(21, 'blog', 'Beginner Gym Plan: Your First 30 Days', 'Start with three full-body sessions a week, focus on form over weight, sleep 7-8 hours and eat enough protein. Consistency beats intensity in the first month.', NULL, '', '', 'https://picsum.photos/seed/gym-blog/900/550', 'published', NOW() - INTERVAL 38 DAY),
(13, 'blog', 'First-Time Home Buyer Checklist', 'Fix your budget, check the title documents, verify society approvals, inspect the property in daylight and always get a written agreement before paying any token money.', NULL, '', '', 'https://picsum.photos/seed/home-blog/900/550', 'published', NOW() - INTERVAL 28 DAY),
(8, 'blog', 'The Art of Mughlai Cuisine', 'Slow cooking, whole spices and patience are the secrets behind rich nihari, korma and biryani. Our chefs share a few tips from the Saffron kitchen.', NULL, '', '', 'https://picsum.photos/seed/food-blog/900/550', 'published', NOW() - INTERVAL 20 DAY),
(23, 'event', 'Free Web Design Workshop', 'A hands-on workshop for small business owners: plan, design and launch a simple website in one afternoon. Laptops required.', '2026-12-20', 'PixelCraft Office, Gulberg, Lahore', 'Free', 'https://picsum.photos/seed/workshop-event/900/550', 'published', NOW() - INTERVAL 37 DAY),
(21, 'event', 'New Year Fitness Bootcamp', 'A 4-week outdoor bootcamp to kick off the new year strong. All fitness levels welcome.', '2027-01-05', 'Iron Temple Gym, Lahore', 'Rs 8,000', 'https://picsum.photos/seed/bootcamp-event/900/550', 'published', NOW() - INTERVAL 40 DAY),
(7, 'event', 'Coffee Cupping Evening', 'Taste and compare single-origin coffees from Ethiopia, Colombia and Brazil with our head barista.', '2026-12-12', 'The Roasted Bean, F-7, Islamabad', 'Rs 1,500', 'https://picsum.photos/seed/coffee-event/900/550', 'published', NOW() - INTERVAL 4 DAY),
(24, 'event', 'Digital Marketing Masterclass', 'Learn Meta Ads, Google Ads and content strategy from industry experts. Certificate included.', '2026-12-28', 'Online (Zoom)', '$29', 'https://picsum.photos/seed/marketing-event/900/550', 'published', NOW() - INTERVAL 40 DAY),
(15, 'event', 'Open House & Free Trial Classes', 'Meet our tutors, take a free trial class and get a 20% early-bird discount on enrolment.', '2026-12-15', 'Star Tutors Academy, Johar Town', 'Free', 'https://picsum.photos/seed/openhouse-event/900/550', 'published', NOW() - INTERVAL 7 DAY),
(23, 'job', 'Junior PHP / Laravel Developer', 'We are hiring a junior developer with PHP, MySQL and basic Laravel knowledge. Training provided. Hybrid work.', NULL, 'Lahore (Hybrid)', 'PKR 80,000 - 120,000', 'https://picsum.photos/seed/php-job/900/550', 'published', NOW() - INTERVAL 14 DAY),
(24, 'job', 'Social Media Executive', 'Plan and publish content, run ad campaigns and report performance for our clients. 1+ year experience required.', NULL, 'Karachi', 'PKR 60,000 - 90,000', 'https://picsum.photos/seed/social-job/900/550', 'published', NOW() - INTERVAL 14 DAY),
(2, 'job', 'Dental Assistant', 'Full-time dental assistant needed for a busy clinic. Diploma and 1 year experience preferred.', NULL, 'Lahore', 'PKR 45,000', 'https://picsum.photos/seed/dental-job/900/550', 'published', NOW() - INTERVAL 17 DAY),
(12, 'job', 'Cleaning Supervisor', 'Supervise a team of cleaners across residential and office sites. Driving licence required.', NULL, 'Dubai', 'AED 3,500', 'https://picsum.photos/seed/cleaning-job/900/550', 'published', NOW() - INTERVAL 6 DAY),
(17, 'job', 'Senior Hair Stylist', 'Experienced stylist for cuts, colour and bridal styling. Attractive commission.', NULL, 'Karachi', 'PKR 70,000 + commission', 'https://picsum.photos/seed/stylist-job/900/550', 'published', NOW() - INTERVAL 11 DAY),
(8, 'coupon', '20% Off Family Dinner', 'Get 20% off the total bill for families of 4 or more. Valid Monday to Thursday.', '2027-01-31', 'Saffron Fine Dining', '20% OFF', 'https://picsum.photos/seed/dinner-coupon/900/550', 'published', NOW() - INTERVAL 16 DAY),
(18, 'coupon', 'First Spa Session Half Price', 'New clients get 50% off their first massage or facial.', '2027-02-28', 'Serenity Day Spa', '50% OFF', 'https://picsum.photos/seed/spa-coupon/900/550', 'published', NOW() - INTERVAL 12 DAY),
(19, 'coupon', 'Free Car Inspection', 'Free 25-point car inspection with any service booking.', '2027-01-15', 'AutoCare Workshop', 'FREE', 'https://picsum.photos/seed/car-coupon/900/550', 'published', NOW() - INTERVAL 36 DAY),
(7, 'coupon', 'Buy 1 Get 1 Latte', 'Buy any latte and get the second free every weekday before 11 AM.', '2026-12-31', 'The Roasted Bean', 'BOGO', 'https://picsum.photos/seed/latte-coupon/900/550', 'published', NOW() - INTERVAL 5 DAY),
(10, 'coupon', 'Rs 1,000 Off Plumbing Job', 'Flat Rs 1,000 off any plumbing job above Rs 5,000.', '2027-01-31', 'FlowFix Plumbing', 'Rs 1,000 OFF', 'https://picsum.photos/seed/plumbing-coupon/900/550', 'published', NOW() - INTERVAL 11 DAY);

INSERT INTO invoices (user_id, plan_id, amount, status, method, note, created_at, paid_at) VALUES
(2, 3, 49, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 59 DAY, NOW() - INTERVAL 3 DAY),
(3, 2, 19, 'paid', 'bank', 'Membership', NOW() - INTERVAL 43 DAY, NOW() - INTERVAL 2 DAY),
(5, 3, 49, 'paid', 'bank', 'Membership', NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 3 DAY),
(6, 3, 49, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 36 DAY, NOW() - INTERVAL 1 DAY),
(7, 2, 19, 'paid', 'easypaisa', 'Membership', NOW() - INTERVAL 18 DAY, NOW() - INTERVAL 2 DAY),
(8, 3, 49, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 22 DAY, NOW() - INTERVAL 4 DAY),
(10, 2, 19, 'paid', 'easypaisa', 'Membership', NOW() - INTERVAL 36 DAY, NOW() - INTERVAL 4 DAY),
(11, 2, 19, 'paid', 'bank', 'Membership', NOW() - INTERVAL 59 DAY, NOW() - INTERVAL 2 DAY),
(12, 3, 49, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 47 DAY, NOW() - INTERVAL 3 DAY),
(13, 3, 49, 'paid', 'easypaisa', 'Membership', NOW() - INTERVAL 58 DAY, NOW() - INTERVAL 3 DAY),
(14, 2, 19, 'paid', 'bank', 'Membership', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 3 DAY),
(15, 2, 19, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 1 DAY),
(17, 3, 49, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 44 DAY, NOW() - INTERVAL 3 DAY),
(18, 2, 19, 'paid', 'easypaisa', 'Membership', NOW() - INTERVAL 33 DAY, NOW() - INTERVAL 2 DAY),
(19, 2, 19, 'paid', 'easypaisa', 'Membership', NOW() - INTERVAL 36 DAY, NOW() - INTERVAL 4 DAY),
(21, 3, 49, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 58 DAY, NOW() - INTERVAL 4 DAY),
(23, 3, 49, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 2 DAY),
(24, 2, 19, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 11 DAY, NOW() - INTERVAL 3 DAY),
(26, 2, 19, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 43 DAY, NOW() - INTERVAL 3 DAY),
(27, 2, 19, 'paid', 'stripe', 'Membership', NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 2 DAY),
(29, 2, 19, 'paid', 'jazzcash', 'Membership', NOW() - INTERVAL 54 DAY, NOW() - INTERVAL 4 DAY),
(30, 2, 19, 'pending', 'manual', 'New signup', NOW() - INTERVAL 1 DAY, NULL);

INSERT INTO leads (id, name, email, phone, message, category_id, city_id, source, created_at) VALUES
(1, 'Sara Ahmed', 'sara@mail.com', '+92 300 1112233', 'Need a teeth whitening appointment this week.', NULL, NULL, 'profile', NOW() - INTERVAL 1 DAY),
(2, 'Bilal Khan', 'bilal@mail.com', '', 'Looking for a plumber to fix a bathroom leak in Gulberg.', 13, 1, 'quote', NOW() - INTERVAL 2 DAY),
(3, 'Emma Wilson', 'emma@mail.com', '+44 7700 900123', 'Please share a quote for a 5-page business website.', NULL, NULL, 'profile', NOW() - INTERVAL 3 DAY);

INSERT INTO lead_matches (lead_id, member_id, is_read) VALUES
(1, 2, 0),
(2, 10, 0),
(3, 23, 1);


INSERT INTO settings (skey, svalue) VALUES
('site_name', 'Brilliant Directory'),
('site_tagline', 'Discover the best local businesses near you'),
('primary_color', '#0e5c63'),
('currency', '$'),
('contact_email', 'admin@example.com'),
('auto_approve_members', '1'),
('auto_approve_reviews', '0'),
('quote_max_matches', '5'),
('per_page', '12');
