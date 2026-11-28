-- =====================================================
-- Brilliant Directory - Database Schema (MySQL / MariaDB)
-- phpMyAdmin > Import se yeh file import karein
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS lead_matches, leads, reviews, posts, member_photos, member_categories,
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
-- =====================================================

INSERT INTO plans (id, name, description, price, billing_cycle, max_photos, max_categories, max_posts, search_priority, featured, show_contact, receive_leads, sort_order) VALUES
(1, 'Free', 'Basic listing to get started', 0, 'free', 3, 1, 2, 0, 0, 0, 0, 1),
(2, 'Silver', 'More photos, categories and leads', 19, 'monthly', 10, 3, 10, 5, 0, 1, 1, 2),
(3, 'Gold', 'Featured listing at the top of search results', 49, 'monthly', 50, 10, 100, 10, 1, 1, 1, 3);

INSERT INTO categories (id, parent_id, name, slug, icon) VALUES
(1, NULL, 'Doctors', 'doctors', 'fa-solid fa-user-doctor'),
(2, NULL, 'Lawyers', 'lawyers', 'fa-solid fa-scale-balanced'),
(3, NULL, 'Restaurants', 'restaurants', 'fa-solid fa-utensils'),
(4, NULL, 'Home Services', 'home-services', 'fa-solid fa-house'),
(5, NULL, 'Real Estate', 'real-estate', 'fa-solid fa-building'),
(6, NULL, 'Education', 'education', 'fa-solid fa-graduation-cap'),
(7, 1, 'Dentists', 'dentists', 'fa-solid fa-tooth'),
(8, 4, 'Plumbers', 'plumbers', 'fa-solid fa-wrench'),
(9, 4, 'Electricians', 'electricians', 'fa-solid fa-bolt');

INSERT INTO cities (id, name, slug, state, country) VALUES
(1, 'Lahore', 'lahore', 'Punjab', 'Pakistan'),
(2, 'Karachi', 'karachi', 'Sindh', 'Pakistan'),
(3, 'Islamabad', 'islamabad', 'ICT', 'Pakistan'),
(4, 'London', 'london', 'England', 'United Kingdom'),
(5, 'New York', 'new-york', 'NY', 'United States');

-- Admin login: admin@example.com / admin123  (login ke baad foran password change karein)
-- Demo member: member@example.com / member123
INSERT INTO users (id, name, email, password, role, status, plan_id) VALUES
(1, 'Site Admin', 'admin@example.com', '$2y$10$d2BofB2FQiIvpWsO8Pc9yumayAhCFtJAxx.bZIneg7Yckps0LE88y', 'admin', 'active', NULL),
(2, 'Demo Member', 'member@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3);

INSERT INTO member_profiles (user_id, company, slug, tagline, about, phone, website, address, city_id) VALUES
(2, 'Smile Dental Clinic', 'smile-dental-clinic', 'Gentle dental care for the whole family',
 'We are a modern dental clinic offering checkups, cleaning, whitening and implants.', '+92 300 0000000',
 'https://example.com', 'Main Boulevard, Gulberg', 1);

INSERT INTO member_categories (user_id, category_id) VALUES (2, 1), (2, 7);

INSERT INTO reviews (member_id, name, email, rating, comment, status) VALUES
(2, 'Ali Khan', 'ali@example.com', 5, 'Very professional and friendly staff.', 'approved');

INSERT INTO posts (user_id, type, title, content, status) VALUES
(2, 'blog', '5 Tips for Healthy Teeth', 'Brush twice a day, floss daily, and visit your dentist every 6 months.', 'published');

INSERT INTO settings (skey, svalue) VALUES
('site_name', 'Brilliant Directory'),
('site_tagline', 'Find trusted local businesses and professionals'),
('primary_color', '#4f46e5'),
('currency', '$'),
('contact_email', 'admin@example.com'),
('auto_approve_members', '1'),
('auto_approve_reviews', '0'),
('quote_max_matches', '5'),
('per_page', '10');
