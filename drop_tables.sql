-- =====================================================
-- Brilliant Directory: saari tables DELETE karne ke liye
-- phpMyAdmin > database select > SQL (ya Import) > yeh chalayein
-- DHYAN: is se in tables ka saara data hamesha ke liye delete ho jayega
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS chat_messages;
DROP TABLE IF EXISTS conversations;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS email_log;
DROP TABLE IF EXISTS email_templates;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS ads;
DROP TABLE IF EXISTS discount_codes;
DROP TABLE IF EXISTS pages;

DROP TABLE IF EXISTS lead_matches;
DROP TABLE IF EXISTS leads;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS member_photos;
DROP TABLE IF EXISTS member_categories;
DROP TABLE IF EXISTS member_profiles;
DROP TABLE IF EXISTS invoices;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS plans;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS cities;
DROP TABLE IF EXISTS settings;

SET FOREIGN_KEY_CHECKS = 1;
