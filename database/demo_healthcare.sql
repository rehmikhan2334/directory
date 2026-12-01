-- Healthcare (ketamine care) demo data. Saari listings FICTIONAL hain (is_demo = 1).

-- Admin > Settings > Demo data se ek click mein delete ho sakti hain.

DELETE FROM users WHERE role = 'member';

DELETE FROM leads;

DELETE FROM lead_matches;

DELETE FROM ads;

DELETE FROM member_categories;

DELETE FROM categories;

DELETE FROM cities;

DELETE FROM posts WHERE user_id = 1;

UPDATE users SET is_demo = 1 WHERE email = 'editor@example.com';

INSERT INTO categories (id, parent_id, name, slug, icon, image) VALUES
(1, NULL, 'Clinics', 'clinics', 'fa-solid fa-house-medical', 'https://picsum.photos/seed/care-clinics/600/700'),
(2, NULL, 'Therapists', 'therapists', 'fa-solid fa-user-doctor', 'https://picsum.photos/seed/care-therapists/600/700'),
(3, NULL, 'Coaches', 'coaches', 'fa-solid fa-people-arrows', 'https://picsum.photos/seed/care-coaches/600/700'),
(4, NULL, 'Retreats', 'retreats', 'fa-solid fa-mountain-sun', 'https://picsum.photos/seed/care-retreats/600/700'),
(5, NULL, 'End-of-life doulas', 'end-of-life-doulas', 'fa-solid fa-hand-holding-heart', 'https://picsum.photos/seed/care-end-of-life-doulas/600/700');

INSERT INTO cities (id, name, slug, state, country, state_code, lat, lng) VALUES
(1, 'Austin', 'austin-tx', 'Texas', 'United States', 'TX', 30.2672, -97.7431),
(2, 'Houston', 'houston-tx', 'Texas', 'United States', 'TX', 29.7604, -95.3698),
(3, 'Dallas', 'dallas-tx', 'Texas', 'United States', 'TX', 32.7767, -96.797),
(4, 'Los Angeles', 'los-angeles-ca', 'California', 'United States', 'CA', 34.0522, -118.2437),
(5, 'San Diego', 'san-diego-ca', 'California', 'United States', 'CA', 32.7157, -117.1611),
(6, 'San Francisco', 'san-francisco-ca', 'California', 'United States', 'CA', 37.7749, -122.4194),
(7, 'Denver', 'denver-co', 'Colorado', 'United States', 'CO', 39.7392, -104.9903),
(8, 'Boulder', 'boulder-co', 'Colorado', 'United States', 'CO', 40.015, -105.2705),
(9, 'Miami', 'miami-fl', 'Florida', 'United States', 'FL', 25.7617, -80.1918),
(10, 'Tampa', 'tampa-fl', 'Florida', 'United States', 'FL', 27.9506, -82.4572),
(11, 'Chicago', 'chicago-il', 'Illinois', 'United States', 'IL', 41.8781, -87.6298),
(12, 'New York', 'new-york-ny', 'New York', 'United States', 'NY', 40.7128, -74.006),
(13, 'Portland', 'portland-or', 'Oregon', 'United States', 'OR', 45.5152, -122.6784),
(14, 'Nashville', 'nashville-tn', 'Tennessee', 'United States', 'TN', 36.1627, -86.7816),
(15, 'Scottsdale', 'scottsdale-az', 'Arizona', 'United States', 'AZ', 33.4942, -111.9261),
(16, 'Seattle', 'seattle-wa', 'Washington', 'United States', 'WA', 47.6062, -122.3321),
(17, 'Atlanta', 'atlanta-ga', 'Georgia', 'United States', 'GA', 33.749, -84.388),
(18, 'Boston', 'boston-ma', 'Massachusetts', 'United States', 'MA', 42.3601, -71.0589),
(19, 'Sedona', 'sedona-az', 'Arizona', 'United States', 'AZ', 34.8697, -111.761),
(20, 'Asheville', 'asheville-nc', 'North Carolina', 'United States', 'NC', 35.5951, -82.5515),
(21, 'Salt Lake City', 'salt-lake-city-ut', 'Utah', 'United States', 'UT', 40.7608, -111.891);

INSERT INTO users (id, name, email, password, role, status, plan_id, is_demo, created_at) VALUES
(1000, 'Zoe Reed', 'member@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 248 DAY),
(1001, 'Henry Carter', 'bluebonnet1@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 53 DAY),
(1002, 'Lucas Nguyen', 'trinity2@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 299 DAY),
(1003, 'Lucas Nguyen', 'pacific3@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 78 DAY),
(1004, 'Priya Brooks', 'harborview4@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 308 DAY),
(1005, 'Ethan Price', 'golden5@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 210 DAY),
(1006, 'Liam Reed', 'front6@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 302 DAY),
(1007, 'Ava Diaz', 'flatirons7@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 16 DAY),
(1008, 'Zoe Foster', 'biscayne8@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 246 DAY),
(1009, 'Sofia Brooks', 'gulf9@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 206 DAY),
(1010, 'Daniel Price', 'lakeshore10@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 42 DAY),
(1011, 'Daniel Morgan', 'hudson11@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 69 DAY),
(1012, 'James Price', 'rose12@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 73 DAY),
(1013, 'Maya Hughes', 'music13@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 268 DAY),
(1014, 'Grace Rivera', 'desert14@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 205 DAY),
(1015, 'Lucas Kim', 'puget15@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 147 DAY),
(1016, 'Lucas Diaz', 'peachtree16@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 25 DAY),
(1017, 'Sofia Reed', 'back17@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 323 DAY),
(1018, 'Olivia Reed', 'dr18@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 106 DAY),
(1019, 'Sofia Patel', 'northside19@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 218 DAY),
(1020, 'Maya Hughes', 'coastal20@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 53 DAY),
(1021, 'Daniel Brooks', 'mile21@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 149 DAY),
(1022, 'Priya Kim', 'brooklyn22@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 273 DAY),
(1023, 'Grace Hughes', 'steady23@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 291 DAY),
(1024, 'Daniel Kim', 'clear24@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 91 DAY),
(1025, 'Daniel Reed', 'wildflower25@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 60 DAY),
(1026, 'Lucas Foster', 'red26@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 3, 1, NOW() - INTERVAL 70 DAY),
(1027, 'Daniel Carter', 'blue27@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 148 DAY),
(1028, 'Zoe Kim', 'wasatch28@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 142 DAY),
(1029, 'Marcus Kim', 'gentle29@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 2, 1, NOW() - INTERVAL 199 DAY),
(1030, 'Ethan Nguyen', 'harbor30@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 195 DAY),
(1031, 'Ava Reed', 'sunset31@example.com', '$2y$10$GuPWMcZJlfyxd5t/xlv.c.fjldvQf/kNTVlPkpk48oQgTAqSn599i', 'member', 'active', 1, 1, NOW() - INTERVAL 89 DAY);

INSERT INTO member_profiles (user_id, company, slug, tagline, about, phone, website, address, city_id, state_code, zip, public_email, logo, cover, hours, services, credentials, accepts_insurance, telehealth, accepting_new, verified, lat, lng, views, booking_url) VALUES
(1000, 'Lakeside Ketamine Clinic', 'lakeside-ketamine-clinic', 'Supervised ketamine care with a medical team', 'Lakeside Ketamine Clinic is a medical clinic in Austin, Texas offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(303) 555-0100', 'https://lakesideketamineclinic.example.com', '3125 Park Rd, Suite 195', 1, 'TX', '78701', 'hello@lakesideketamineclinic.example.com', 'https://ui-avatars.com/api/?name=Lakeside+Ketamine+Clinic&background=0e5c63&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-lakeside-ketamine-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Esketamine (Spravato) treatment
Medical screening & consultation', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 1, 30.262383, -97.707595, 222, 'https://example.com/book'),
(1001, 'Bluebonnet Infusion Center', 'bluebonnet-infusion-center', 'Supervised ketamine care with a medical team', 'Bluebonnet Infusion Center is a medical clinic in Houston, Texas offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(617) 555-0101', 'https://bluebonnetinfusioncenter.example.com', '1463 River Blvd, Suite 261', 2, 'TX', '77002', 'hello@bluebonnetinfusioncenter.example.com', 'https://ui-avatars.com/api/?name=Bluebonnet+Infusion+Center&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-bluebonnet-infusion-center/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Pain management infusions
Medical screening', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 1, 29.756133, -95.391984, 1582, 'https://example.com/book'),
(1002, 'Trinity Mind Wellness', 'trinity-mind-wellness', 'Supervised ketamine care with a medical team', 'Trinity Mind Wellness is a medical clinic in Dallas, Texas offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(305) 555-0102', 'https://trinitymindwellness.example.com', '5619 Oak Blvd, Suite 270', 3, 'TX', '75201', 'hello@trinitymindwellness.example.com', 'https://ui-avatars.com/api/?name=Trinity+Mind+Wellness&background=1f2d41&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-trinity-mind-wellness/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Consultation', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 0, 32.789645, -96.769149, 61, ''),
(1003, 'Pacific Renewal Clinic', 'pacific-renewal-clinic', 'Supervised ketamine care with a medical team', 'Pacific Renewal Clinic is a medical clinic in Los Angeles, California offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(713) 555-0103', 'https://pacificrenewalclinic.example.com', '7717 Lake Ave, Suite 386', 4, 'CA', '90012', 'hello@pacificrenewalclinic.example.com', 'https://ui-avatars.com/api/?name=Pacific+Renewal+Clinic&background=2f855a&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-pacific-renewal-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Esketamine (Spravato) treatment
Integration referrals', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 1, 1, 1, 34.026839, -118.283595, 415, 'https://example.com/book'),
(1004, 'Harborview Infusion Therapy', 'harborview-infusion-therapy', 'Supervised ketamine care with a medical team', 'Harborview Infusion Therapy is a medical clinic in San Diego, California offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(212) 555-0104', 'https://harborviewinfusiontherapy.example.com', '6189 Park Rd, Suite 165', 5, 'CA', '92101', 'hello@harborviewinfusiontherapy.example.com', 'https://ui-avatars.com/api/?name=Harborview+Infusion+Therapy&background=b45309&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-harborview-infusion-therapy/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Pain infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 1, 32.729359, -117.209549, 1232, 'https://example.com/book'),
(1005, 'Golden Gate Mind Care', 'golden-gate-mind-care', 'Supervised ketamine care with a medical team', 'Golden Gate Mind Care is a medical clinic in San Francisco, California offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(828) 555-0105', 'https://goldengatemindcare.example.com', '8144 Cedar Ave, Suite 135', 6, 'CA', '94103', 'hello@goldengatemindcare.example.com', 'https://ui-avatars.com/api/?name=Golden+Gate+Mind+Care&background=0369a1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-golden-gate-mind-care/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'Esketamine (Spravato) treatment
Psychiatric evaluation', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 1, 1, 0, 37.750598, -122.387028, 288, 'https://example.com/book'),
(1006, 'Front Range Ketamine', 'front-range-ketamine', 'Supervised ketamine care with a medical team', 'Front Range Ketamine is a medical clinic in Denver, Colorado offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(619) 555-0106', 'https://frontrangeketamine.example.com', '7478 Cedar Ave, Suite 117', 7, 'CO', '80202', 'hello@frontrangeketamine.example.com', 'https://ui-avatars.com/api/?name=Front+Range+Ketamine&background=7c3aed&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-front-range-ketamine/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Esketamine (Spravato) treatment
Integration support', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 1, 39.786507, -105.031081, 66, 'https://example.com/book'),
(1007, 'Flatirons Wellness Clinic', 'flatirons-wellness-clinic', 'Supervised ketamine care with a medical team', 'Flatirons Wellness Clinic is a medical clinic in Boulder, Colorado offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(801) 555-0107', 'https://flatironswellnessclinic.example.com', '1993 Cedar Rd, Suite 269', 8, 'CO', '80302', 'hello@flatironswellnessclinic.example.com', 'https://ui-avatars.com/api/?name=Flatirons+Wellness+Clinic&background=be185d&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-flatirons-wellness-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 0, 40.025887, -105.31248, 825, ''),
(1008, 'Biscayne Infusion Health', 'biscayne-infusion-health', 'Supervised ketamine care with a medical team', 'Biscayne Infusion Health is a medical clinic in Miami, Florida offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(404) 555-0108', 'https://biscayneinfusionhealth.example.com', '588 Cedar St, Suite 346', 9, 'FL', '33131', 'hello@biscayneinfusionhealth.example.com', 'https://ui-avatars.com/api/?name=Biscayne+Infusion+Health&background=0e5c63&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-biscayne-infusion-health/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Medical screening', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 1, 25.795537, -80.233422, 75, 'https://example.com/book'),
(1009, 'Gulf Coast Ketamine Center', 'gulf-coast-ketamine-center', 'Supervised ketamine care with a medical team', 'Gulf Coast Ketamine Center is a medical clinic in Tampa, Florida offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(303) 555-0109', 'https://gulfcoastketaminecenter.example.com', '2331 Main Rd, Suite 279', 10, 'FL', '33602', 'hello@gulfcoastketaminecenter.example.com', 'https://ui-avatars.com/api/?name=Gulf+Coast+Ketamine+Center&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-gulf-coast-ketamine-center/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 0, 27.922558, -82.41512, 1744, ''),
(1010, 'Lakeshore Mind Clinic', 'lakeshore-mind-clinic', 'Supervised ketamine care with a medical team', 'Lakeshore Mind Clinic is a medical clinic in Chicago, Illinois offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(415) 555-0110', 'https://lakeshoremindclinic.example.com', '1948 Lake Rd, Suite 240', 11, 'IL', '60601', 'hello@lakeshoremindclinic.example.com', 'https://ui-avatars.com/api/?name=Lakeshore+Mind+Clinic&background=1f2d41&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-lakeshore-mind-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Esketamine (Spravato) treatment
Psychiatric follow-up', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 1, 1, 1, 41.9231, -87.65212, 468, 'https://example.com/book'),
(1011, 'Hudson Ketamine & Wellness', 'hudson-ketamine-wellness', 'Supervised ketamine care with a medical team', 'Hudson Ketamine & Wellness is a medical clinic in New York, New York offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(801) 555-0111', 'https://hudsonketaminewellness.example.com', '6140 Oak Ave, Suite 202', 12, 'NY', '10001', 'hello@hudsonketaminewellness.example.com', 'https://ui-avatars.com/api/?name=Hudson+Ketamine+and+Wellness&background=2f855a&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-hudson-ketamine-wellness/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'Esketamine (Spravato) treatment
IV ketamine infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 1, 40.707448, -73.993004, 1717, 'https://example.com/book'),
(1012, 'Rose City Infusions', 'rose-city-infusions', 'Supervised ketamine care with a medical team', 'Rose City Infusions is a medical clinic in Portland, Oregon offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(214) 555-0112', 'https://rosecityinfusions.example.com', '5176 Park Blvd, Suite 234', 13, 'OR', '97205', 'hello@rosecityinfusions.example.com', 'https://ui-avatars.com/api/?name=Rose+City+Infusions&background=b45309&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-rose-city-infusions/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 0, 45.48653, -122.638402, 1501, ''),
(1013, 'Music City Ketamine Clinic', 'music-city-ketamine-clinic', 'Supervised ketamine care with a medical team', 'Music City Ketamine Clinic is a medical clinic in Nashville, Tennessee offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(617) 555-0113', 'https://musiccityketamineclinic.example.com', '7004 Cedar Rd, Suite 114', 14, 'TN', '37203', 'hello@musiccityketamineclinic.example.com', 'https://ui-avatars.com/api/?name=Music+City+Ketamine+Clinic&background=0369a1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-music-city-ketamine-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Medical consultation', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 1, 36.120977, -86.78751, 477, 'https://example.com/book'),
(1014, 'Desert Bloom Infusion Center', 'desert-bloom-infusion-center', 'Supervised ketamine care with a medical team', 'Desert Bloom Infusion Center is a medical clinic in Scottsdale, Arizona offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(828) 555-0114', 'https://desertbloominfusioncenter.example.com', '3511 Cedar Ave, Suite 378', 15, 'AZ', '85251', 'hello@desertbloominfusioncenter.example.com', 'https://ui-avatars.com/api/?name=Desert+Bloom+Infusion+Center&background=7c3aed&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-desert-bloom-infusion-center/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Pain infusions', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 0, 33.539678, -111.889093, 1103, 'https://example.com/book'),
(1015, 'Puget Sound Mind Health', 'puget-sound-mind-health', 'Supervised ketamine care with a medical team', 'Puget Sound Mind Health is a medical clinic in Seattle, Washington offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(312) 555-0115', 'https://pugetsoundmindhealth.example.com', '7205 Lake Blvd, Suite 155', 16, 'WA', '98101', 'hello@pugetsoundmindhealth.example.com', 'https://ui-avatars.com/api/?name=Puget+Sound+Mind+Health&background=be185d&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-puget-sound-mind-health/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'Esketamine (Spravato) treatment', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 1, 1, 0, 47.580828, -122.332796, 422, ''),
(1016, 'Peachtree Ketamine Clinic', 'peachtree-ketamine-clinic', 'Supervised ketamine care with a medical team', 'Peachtree Ketamine Clinic is a medical clinic in Atlanta, Georgia offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(512) 555-0116', 'https://peachtreeketamineclinic.example.com', '683 Main Ave, Suite 216', 17, 'GA', '30303', 'hello@peachtreeketamineclinic.example.com', 'https://ui-avatars.com/api/?name=Peachtree+Ketamine+Clinic&background=0e5c63&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-peachtree-ketamine-clinic/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Postpartum consultation', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 0, 0, 1, 1, 33.791527, -84.425054, 54, 'https://example.com/book'),
(1017, 'Back Bay Infusion Care', 'back-bay-infusion-care', 'Supervised ketamine care with a medical team', 'Back Bay Infusion Care is a medical clinic in Boston, Massachusetts offering ketamine treatment under medical supervision. Every new patient starts with a screening and consultation to check whether treatment may be appropriate. Treatment plans are discussed with each patient, and the team coordinates with existing mental-health providers where possible.', '(801) 555-0117', 'https://backbayinfusioncare.example.com', '5795 Main Blvd, Suite 261', 18, 'MA', '02108', 'hello@backbayinfusioncare.example.com', 'https://ui-avatars.com/api/?name=Back+Bay+Infusion+Care&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-back-bay-infusion-care/1400/500', 'Mon–Fri: 8:00 AM – 6:00 PM
Sat: 9:00 AM – 1:00 PM
Sun: Closed', 'IV ketamine infusions
Esketamine (Spravato) treatment', 'Medical director: board-certified physician (demo listing)
Nursing staff: registered nurses (demo listing)', 1, 0, 1, 1, 42.368764, -71.095253, 428, 'https://example.com/book'),
(1018, 'Dr. Maya Ellison, LCSW', 'dr-maya-ellison-lcsw', 'Therapy support before and after ketamine treatment', 'Dr. Maya Ellison, LCSW provides therapy in Austin, Texas, including preparation and integration sessions for people who are considering or receiving ketamine treatment from a medical provider. Sessions are available in person and online.', '(512) 555-0118', 'https://drmayaellisonlcsw.example.com', '713 Park Rd, Suite 175', 1, 'TX', '78701', 'hello@drmayaellisonlcsw.example.com', 'https://ui-avatars.com/api/?name=Dr+Maya+Ellison+LCSW&background=1f2d41&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw/1400/500', 'Mon–Thu: 9:00 AM – 7:00 PM
Fri: 9:00 AM – 3:00 PM
Sat–Sun: Closed', 'Ketamine-assisted psychotherapy (KAP)
Preparation sessions
Integration therapy', 'Licensed clinical social worker / licensed therapist (demo listing)', 1, 1, 1, 1, 30.297484, -97.744893, 418, 'https://example.com/book'),
(1019, 'Northside Integration Therapy', 'northside-integration-therapy', 'Therapy support before and after ketamine treatment', 'Northside Integration Therapy provides therapy in Chicago, Illinois, including preparation and integration sessions for people who are considering or receiving ketamine treatment from a medical provider. Sessions are available in person and online.', '(503) 555-0119', 'https://northsideintegrationtherapy.example.com', '3296 Park Ave, Suite 148', 11, 'IL', '60601', 'hello@northsideintegrationtherapy.example.com', 'https://ui-avatars.com/api/?name=Northside+Integration+Therapy&background=2f855a&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-northside-integration-therapy/1400/500', 'Mon–Thu: 9:00 AM – 7:00 PM
Fri: 9:00 AM – 3:00 PM
Sat–Sun: Closed', 'Integration therapy
Talk therapy', 'Licensed clinical social worker / licensed therapist (demo listing)', 0, 1, 1, 0, 41.873495, -87.605867, 1079, ''),
(1020, 'Coastal KAP Collective', 'coastal-kap-collective', 'Therapy support before and after ketamine treatment', 'Coastal KAP Collective provides therapy in San Diego, California, including preparation and integration sessions for people who are considering or receiving ketamine treatment from a medical provider. Sessions are available in person and online.', '(801) 555-0120', 'https://coastalkapcollective.example.com', '6727 Park Ave, Suite 358', 5, 'CA', '92101', 'hello@coastalkapcollective.example.com', 'https://ui-avatars.com/api/?name=Coastal+KAP+Collective&background=b45309&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-coastal-kap-collective/1400/500', 'Mon–Thu: 9:00 AM – 7:00 PM
Fri: 9:00 AM – 3:00 PM
Sat–Sun: Closed', 'Ketamine-assisted psychotherapy (KAP)
Group integration', 'Licensed clinical social worker / licensed therapist (demo listing)', 0, 1, 1, 1, 32.745871, -117.140633, 1227, 'https://example.com/book'),
(1021, 'Mile High Therapy Group', 'mile-high-therapy-group', 'Therapy support before and after ketamine treatment', 'Mile High Therapy Group provides therapy in Denver, Colorado, including preparation and integration sessions for people who are considering or receiving ketamine treatment from a medical provider. Sessions are available in person and online.', '(312) 555-0121', 'https://milehightherapygroup.example.com', '3639 River Rd, Suite 391', 7, 'CO', '80202', 'hello@milehightherapygroup.example.com', 'https://ui-avatars.com/api/?name=Mile+High+Therapy+Group&background=0369a1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-mile-high-therapy-group/1400/500', 'Mon–Thu: 9:00 AM – 7:00 PM
Fri: 9:00 AM – 3:00 PM
Sat–Sun: Closed', 'Integration therapy
Trauma-informed therapy', 'Licensed clinical social worker / licensed therapist (demo listing)', 1, 1, 1, 0, 39.783668, -104.973691, 402, ''),
(1022, 'Brooklyn Integration Therapy', 'brooklyn-integration-therapy', 'Therapy support before and after ketamine treatment', 'Brooklyn Integration Therapy provides therapy in New York, New York, including preparation and integration sessions for people who are considering or receiving ketamine treatment from a medical provider. Sessions are available in person and online.', '(213) 555-0122', 'https://brooklynintegrationtherapy.example.com', '6577 Park St, Suite 158', 12, 'NY', '10001', 'hello@brooklynintegrationtherapy.example.com', 'https://ui-avatars.com/api/?name=Brooklyn+Integration+Therapy&background=7c3aed&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-brooklyn-integration-therapy/1400/500', 'Mon–Thu: 9:00 AM – 7:00 PM
Fri: 9:00 AM – 3:00 PM
Sat–Sun: Closed', 'Integration therapy
Preparation sessions', 'Licensed clinical social worker / licensed therapist (demo listing)', 0, 1, 1, 0, 40.762789, -73.991773, 1290, 'https://example.com/book'),
(1023, 'Steady Ground Coaching', 'steady-ground-coaching', 'Preparation and integration coaching', 'Steady Ground Coaching offers coaching in Portland, Oregon to help clients prepare for and integrate their experiences. Coaching does not replace medical or psychiatric care and is offered alongside a client''s treatment team.', '(404) 555-0123', 'https://steadygroundcoaching.example.com', '9405 Oak Rd, Suite 139', 13, 'OR', '97205', 'hello@steadygroundcoaching.example.com', 'https://ui-avatars.com/api/?name=Steady+Ground+Coaching&background=be185d&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-steady-ground-coaching/1400/500', 'By appointment
Virtual sessions available', 'Integration coaching
Preparation coaching', 'Certified integration coach (demo listing)', 0, 1, 1, 0, 45.519249, -122.686831, 1155, ''),
(1024, 'Clear Path Integration Coaching', 'clear-path-integration-coaching', 'Preparation and integration coaching', 'Clear Path Integration Coaching offers coaching in Nashville, Tennessee to help clients prepare for and integrate their experiences. Coaching does not replace medical or psychiatric care and is offered alongside a client''s treatment team.', '(206) 555-0124', 'https://clearpathintegrationcoaching.example.com', '8979 Park St, Suite 319', 14, 'TN', '37203', 'hello@clearpathintegrationcoaching.example.com', 'https://ui-avatars.com/api/?name=Clear+Path+Integration+Coaching&background=0e5c63&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-clear-path-integration-coaching/1400/500', 'By appointment
Virtual sessions available', 'Integration coaching
Lifestyle coaching', 'Certified integration coach (demo listing)', 0, 1, 1, 0, 36.15129, -86.734593, 1042, 'https://example.com/book'),
(1025, 'Wildflower Wellness Coaching', 'wildflower-wellness-coaching', 'Preparation and integration coaching', 'Wildflower Wellness Coaching offers coaching in Asheville, North Carolina to help clients prepare for and integrate their experiences. Coaching does not replace medical or psychiatric care and is offered alongside a client''s treatment team.', '(480) 555-0125', 'https://wildflowerwellnesscoaching.example.com', '2465 Main St, Suite 125', 20, 'NC', '28801', 'hello@wildflowerwellnesscoaching.example.com', 'https://ui-avatars.com/api/?name=Wildflower+Wellness+Coaching&background=f97316&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-wildflower-wellness-coaching/1400/500', 'By appointment
Virtual sessions available', 'Integration coaching
Mindfulness practices', 'Certified integration coach (demo listing)', 0, 1, 1, 0, 35.638827, -82.529226, 1308, ''),
(1026, 'Red Rock Healing Retreat', 'red-rock-healing-retreat', 'Retreat programs with screening and integration', 'Red Rock Healing Retreat hosts small-group retreats near Sedona, Arizona. Participants complete an application and screening before attending, and the program includes preparation and integration support.', '(404) 555-0126', 'https://redrockhealingretreat.example.com', '2635 Oak Blvd, Suite 326', 19, 'AZ', '86336', 'hello@redrockhealingretreat.example.com', 'https://ui-avatars.com/api/?name=Red+Rock+Healing+Retreat&background=1f2d41&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-red-rock-healing-retreat/1400/500', 'Retreats run on scheduled dates
Office: Mon–Fri 9:00 AM – 5:00 PM', 'Multi-day retreat
Medical screening
Integration circles', 'Licensed medical partner for screening (demo listing)', 0, 0, 1, 1, 34.840066, -111.805794, 316, 'https://example.com/book'),
(1027, 'Blue Ridge Renewal Retreat', 'blue-ridge-renewal-retreat', 'Retreat programs with screening and integration', 'Blue Ridge Renewal Retreat hosts small-group retreats near Asheville, North Carolina. Participants complete an application and screening before attending, and the program includes preparation and integration support.', '(713) 555-0127', 'https://blueridgerenewalretreat.example.com', '1778 Main Blvd, Suite 137', 20, 'NC', '28801', 'hello@blueridgerenewalretreat.example.com', 'https://ui-avatars.com/api/?name=Blue+Ridge+Renewal+Retreat&background=2f855a&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat/1400/500', 'Retreats run on scheduled dates
Office: Mon–Fri 9:00 AM – 5:00 PM', 'Weekend retreat
Integration support', 'Licensed medical partner for screening (demo listing)', 0, 0, 1, 0, 35.571052, -82.59881, 1577, 'https://example.com/book'),
(1028, 'Wasatch Mountain Retreat', 'wasatch-mountain-retreat', 'Retreat programs with screening and integration', 'Wasatch Mountain Retreat hosts small-group retreats near Salt Lake City, Utah. Participants complete an application and screening before attending, and the program includes preparation and integration support.', '(619) 555-0128', 'https://wasatchmountainretreat.example.com', '9875 Cedar Blvd, Suite 380', 21, 'UT', '84101', 'hello@wasatchmountainretreat.example.com', 'https://ui-avatars.com/api/?name=Wasatch+Mountain+Retreat&background=b45309&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-wasatch-mountain-retreat/1400/500', 'Retreats run on scheduled dates
Office: Mon–Fri 9:00 AM – 5:00 PM', 'Retreat program
Integration support', 'Licensed medical partner for screening (demo listing)', 0, 0, 1, 0, 40.749813, -111.925931, 1584, ''),
(1029, 'Gentle Passage Doula Services', 'gentle-passage-doula-services', 'Compassionate end-of-life support', 'Gentle Passage Doula Services supports people facing serious illness and their families in Boulder, Colorado, offering non-medical comfort, planning and companionship services.', '(312) 555-0129', 'https://gentlepassagedoulaservices.example.com', '1386 Park St, Suite 321', 8, 'CO', '80302', 'hello@gentlepassagedoulaservices.example.com', 'https://ui-avatars.com/api/?name=Gentle+Passage+Doula+Services&background=0369a1&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-gentle-passage-doula-services/1400/500', 'Available 7 days by arrangement', 'End-of-life doula support
Family support
Legacy projects', 'Trained end-of-life doula (demo listing)', 0, 1, 1, 0, 40.023059, -105.274298, 1185, 'https://example.com/book'),
(1030, 'Harbor of Peace End-of-Life Care', 'harbor-of-peace-end-of-life-care', 'Compassionate end-of-life support', 'Harbor of Peace End-of-Life Care supports people facing serious illness and their families in Seattle, Washington, offering non-medical comfort, planning and companionship services.', '(503) 555-0130', 'https://harborofpeaceendoflifecare.example.com', '9681 Lake Ave, Suite 388', 16, 'WA', '98101', 'hello@harborofpeaceendoflifecare.example.com', 'https://ui-avatars.com/api/?name=Harbor+of+Peace+End-of-Life+Care&background=7c3aed&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-harbor-of-peace-end-of-life-care/1400/500', 'Available 7 days by arrangement', 'End-of-life doula support
Vigil planning', 'Trained end-of-life doula (demo listing)', 0, 1, 1, 0, 47.639052, -122.379688, 784, ''),
(1031, 'Sunset Companions Doulas', 'sunset-companions-doulas', 'Compassionate end-of-life support', 'Sunset Companions Doulas supports people facing serious illness and their families in Miami, Florida, offering non-medical comfort, planning and companionship services.', '(415) 555-0131', 'https://sunsetcompanionsdoulas.example.com', '1570 Lake Blvd, Suite 111', 9, 'FL', '33131', 'hello@sunsetcompanionsdoulas.example.com', 'https://ui-avatars.com/api/?name=Sunset+Companions+Doulas&background=be185d&color=fff&size=256&bold=true&format=png', 'https://picsum.photos/seed/care-sunset-companions-doulas/1400/500', 'Available 7 days by arrangement', 'End-of-life doula support
Caregiver respite planning', 'Trained end-of-life doula (demo listing)', 0, 1, 1, 0, 25.795338, -80.185522, 483, '');

INSERT INTO member_categories (user_id, category_id) VALUES
(1000, 1),
(1001, 1),
(1002, 1),
(1003, 1),
(1004, 1),
(1005, 1),
(1006, 1),
(1007, 1),
(1008, 1),
(1009, 1),
(1010, 1),
(1011, 1),
(1012, 1),
(1013, 1),
(1014, 1),
(1015, 1),
(1016, 1),
(1017, 1),
(1018, 2),
(1019, 2),
(1020, 2),
(1021, 2),
(1022, 2),
(1023, 3),
(1024, 3),
(1025, 3),
(1026, 4),
(1027, 4),
(1028, 4),
(1029, 5),
(1030, 5),
(1031, 5);

INSERT INTO member_treatments (user_id, treatment_id)
SELECT 1000, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1000, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1000, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1000, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1001, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1001, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1001, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1002, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1002, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1003, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1003, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1003, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1003, id FROM treatments WHERE slug = 'ocd'
UNION ALL SELECT 1004, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1004, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1004, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1005, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1005, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1005, id FROM treatments WHERE slug = 'ocd'
UNION ALL SELECT 1006, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1006, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1006, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1006, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1007, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1007, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1008, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1008, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1008, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1009, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1009, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1010, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1010, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1010, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1010, id FROM treatments WHERE slug = 'bipolar-depression'
UNION ALL SELECT 1011, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1011, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1011, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1012, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1012, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1013, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1013, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1013, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1014, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1014, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1014, id FROM treatments WHERE slug = 'chronic-pain'
UNION ALL SELECT 1015, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1015, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1016, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1016, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1016, id FROM treatments WHERE slug = 'postpartum-depression'
UNION ALL SELECT 1017, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1017, id FROM treatments WHERE slug = 'treatment-resistant-depression'
UNION ALL SELECT 1017, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1017, id FROM treatments WHERE slug = 'ocd'
UNION ALL SELECT 1018, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1018, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1018, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1019, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1019, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1020, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1020, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1020, id FROM treatments WHERE slug = 'ocd'
UNION ALL SELECT 1021, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1021, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1021, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1022, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1022, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1023, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1023, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1024, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1024, id FROM treatments WHERE slug = 'substance-use-support'
UNION ALL SELECT 1025, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1025, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1026, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1026, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1026, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1027, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1027, id FROM treatments WHERE slug = 'anxiety'
UNION ALL SELECT 1028, id FROM treatments WHERE slug = 'depression'
UNION ALL SELECT 1028, id FROM treatments WHERE slug = 'ptsd'
UNION ALL SELECT 1029, id FROM treatments WHERE slug = 'end-of-life-distress'
UNION ALL SELECT 1030, id FROM treatments WHERE slug = 'end-of-life-distress'
UNION ALL SELECT 1031, id FROM treatments WHERE slug = 'end-of-life-distress';

INSERT INTO member_photos (user_id, file) VALUES
(1000, 'https://picsum.photos/seed/care-lakeside-ketamine-clinic-0/900/650'),
(1000, 'https://picsum.photos/seed/care-lakeside-ketamine-clinic-1/900/650'),
(1000, 'https://picsum.photos/seed/care-lakeside-ketamine-clinic-2/900/650'),
(1000, 'https://picsum.photos/seed/care-lakeside-ketamine-clinic-3/900/650'),
(1000, 'https://picsum.photos/seed/care-lakeside-ketamine-clinic-4/900/650'),
(1001, 'https://picsum.photos/seed/care-bluebonnet-infusion-center-0/900/650'),
(1001, 'https://picsum.photos/seed/care-bluebonnet-infusion-center-1/900/650'),
(1001, 'https://picsum.photos/seed/care-bluebonnet-infusion-center-2/900/650'),
(1001, 'https://picsum.photos/seed/care-bluebonnet-infusion-center-3/900/650'),
(1001, 'https://picsum.photos/seed/care-bluebonnet-infusion-center-4/900/650'),
(1002, 'https://picsum.photos/seed/care-trinity-mind-wellness-0/900/650'),
(1002, 'https://picsum.photos/seed/care-trinity-mind-wellness-1/900/650'),
(1003, 'https://picsum.photos/seed/care-pacific-renewal-clinic-0/900/650'),
(1003, 'https://picsum.photos/seed/care-pacific-renewal-clinic-1/900/650'),
(1003, 'https://picsum.photos/seed/care-pacific-renewal-clinic-2/900/650'),
(1003, 'https://picsum.photos/seed/care-pacific-renewal-clinic-3/900/650'),
(1003, 'https://picsum.photos/seed/care-pacific-renewal-clinic-4/900/650'),
(1004, 'https://picsum.photos/seed/care-harborview-infusion-therapy-0/900/650'),
(1004, 'https://picsum.photos/seed/care-harborview-infusion-therapy-1/900/650'),
(1004, 'https://picsum.photos/seed/care-harborview-infusion-therapy-2/900/650'),
(1004, 'https://picsum.photos/seed/care-harborview-infusion-therapy-3/900/650'),
(1004, 'https://picsum.photos/seed/care-harborview-infusion-therapy-4/900/650'),
(1005, 'https://picsum.photos/seed/care-golden-gate-mind-care-0/900/650'),
(1005, 'https://picsum.photos/seed/care-golden-gate-mind-care-1/900/650'),
(1005, 'https://picsum.photos/seed/care-golden-gate-mind-care-2/900/650'),
(1005, 'https://picsum.photos/seed/care-golden-gate-mind-care-3/900/650'),
(1005, 'https://picsum.photos/seed/care-golden-gate-mind-care-4/900/650'),
(1006, 'https://picsum.photos/seed/care-front-range-ketamine-0/900/650'),
(1006, 'https://picsum.photos/seed/care-front-range-ketamine-1/900/650'),
(1006, 'https://picsum.photos/seed/care-front-range-ketamine-2/900/650'),
(1006, 'https://picsum.photos/seed/care-front-range-ketamine-3/900/650'),
(1006, 'https://picsum.photos/seed/care-front-range-ketamine-4/900/650'),
(1007, 'https://picsum.photos/seed/care-flatirons-wellness-clinic-0/900/650'),
(1007, 'https://picsum.photos/seed/care-flatirons-wellness-clinic-1/900/650'),
(1008, 'https://picsum.photos/seed/care-biscayne-infusion-health-0/900/650'),
(1008, 'https://picsum.photos/seed/care-biscayne-infusion-health-1/900/650'),
(1008, 'https://picsum.photos/seed/care-biscayne-infusion-health-2/900/650'),
(1008, 'https://picsum.photos/seed/care-biscayne-infusion-health-3/900/650'),
(1008, 'https://picsum.photos/seed/care-biscayne-infusion-health-4/900/650'),
(1009, 'https://picsum.photos/seed/care-gulf-coast-ketamine-center-0/900/650'),
(1009, 'https://picsum.photos/seed/care-gulf-coast-ketamine-center-1/900/650'),
(1010, 'https://picsum.photos/seed/care-lakeshore-mind-clinic-0/900/650'),
(1010, 'https://picsum.photos/seed/care-lakeshore-mind-clinic-1/900/650'),
(1010, 'https://picsum.photos/seed/care-lakeshore-mind-clinic-2/900/650'),
(1010, 'https://picsum.photos/seed/care-lakeshore-mind-clinic-3/900/650'),
(1010, 'https://picsum.photos/seed/care-lakeshore-mind-clinic-4/900/650'),
(1011, 'https://picsum.photos/seed/care-hudson-ketamine-wellness-0/900/650'),
(1011, 'https://picsum.photos/seed/care-hudson-ketamine-wellness-1/900/650'),
(1011, 'https://picsum.photos/seed/care-hudson-ketamine-wellness-2/900/650'),
(1011, 'https://picsum.photos/seed/care-hudson-ketamine-wellness-3/900/650'),
(1011, 'https://picsum.photos/seed/care-hudson-ketamine-wellness-4/900/650'),
(1012, 'https://picsum.photos/seed/care-rose-city-infusions-0/900/650'),
(1012, 'https://picsum.photos/seed/care-rose-city-infusions-1/900/650'),
(1013, 'https://picsum.photos/seed/care-music-city-ketamine-clinic-0/900/650'),
(1013, 'https://picsum.photos/seed/care-music-city-ketamine-clinic-1/900/650'),
(1013, 'https://picsum.photos/seed/care-music-city-ketamine-clinic-2/900/650'),
(1013, 'https://picsum.photos/seed/care-music-city-ketamine-clinic-3/900/650'),
(1013, 'https://picsum.photos/seed/care-music-city-ketamine-clinic-4/900/650'),
(1014, 'https://picsum.photos/seed/care-desert-bloom-infusion-center-0/900/650'),
(1014, 'https://picsum.photos/seed/care-desert-bloom-infusion-center-1/900/650'),
(1014, 'https://picsum.photos/seed/care-desert-bloom-infusion-center-2/900/650'),
(1014, 'https://picsum.photos/seed/care-desert-bloom-infusion-center-3/900/650'),
(1014, 'https://picsum.photos/seed/care-desert-bloom-infusion-center-4/900/650'),
(1015, 'https://picsum.photos/seed/care-puget-sound-mind-health-0/900/650'),
(1015, 'https://picsum.photos/seed/care-puget-sound-mind-health-1/900/650'),
(1016, 'https://picsum.photos/seed/care-peachtree-ketamine-clinic-0/900/650'),
(1016, 'https://picsum.photos/seed/care-peachtree-ketamine-clinic-1/900/650'),
(1016, 'https://picsum.photos/seed/care-peachtree-ketamine-clinic-2/900/650'),
(1016, 'https://picsum.photos/seed/care-peachtree-ketamine-clinic-3/900/650'),
(1016, 'https://picsum.photos/seed/care-peachtree-ketamine-clinic-4/900/650'),
(1017, 'https://picsum.photos/seed/care-back-bay-infusion-care-0/900/650'),
(1017, 'https://picsum.photos/seed/care-back-bay-infusion-care-1/900/650'),
(1017, 'https://picsum.photos/seed/care-back-bay-infusion-care-2/900/650'),
(1017, 'https://picsum.photos/seed/care-back-bay-infusion-care-3/900/650'),
(1017, 'https://picsum.photos/seed/care-back-bay-infusion-care-4/900/650'),
(1018, 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw-0/900/650'),
(1018, 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw-1/900/650'),
(1018, 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw-2/900/650'),
(1018, 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw-3/900/650'),
(1018, 'https://picsum.photos/seed/care-dr-maya-ellison-lcsw-4/900/650'),
(1019, 'https://picsum.photos/seed/care-northside-integration-therapy-0/900/650'),
(1019, 'https://picsum.photos/seed/care-northside-integration-therapy-1/900/650'),
(1020, 'https://picsum.photos/seed/care-coastal-kap-collective-0/900/650'),
(1020, 'https://picsum.photos/seed/care-coastal-kap-collective-1/900/650'),
(1020, 'https://picsum.photos/seed/care-coastal-kap-collective-2/900/650'),
(1020, 'https://picsum.photos/seed/care-coastal-kap-collective-3/900/650'),
(1020, 'https://picsum.photos/seed/care-coastal-kap-collective-4/900/650'),
(1021, 'https://picsum.photos/seed/care-mile-high-therapy-group-0/900/650'),
(1021, 'https://picsum.photos/seed/care-mile-high-therapy-group-1/900/650'),
(1022, 'https://picsum.photos/seed/care-brooklyn-integration-therapy-0/900/650'),
(1022, 'https://picsum.photos/seed/care-brooklyn-integration-therapy-1/900/650'),
(1022, 'https://picsum.photos/seed/care-brooklyn-integration-therapy-2/900/650'),
(1022, 'https://picsum.photos/seed/care-brooklyn-integration-therapy-3/900/650'),
(1022, 'https://picsum.photos/seed/care-brooklyn-integration-therapy-4/900/650'),
(1023, 'https://picsum.photos/seed/care-steady-ground-coaching-0/900/650'),
(1023, 'https://picsum.photos/seed/care-steady-ground-coaching-1/900/650'),
(1024, 'https://picsum.photos/seed/care-clear-path-integration-coaching-0/900/650'),
(1024, 'https://picsum.photos/seed/care-clear-path-integration-coaching-1/900/650'),
(1024, 'https://picsum.photos/seed/care-clear-path-integration-coaching-2/900/650'),
(1024, 'https://picsum.photos/seed/care-clear-path-integration-coaching-3/900/650'),
(1024, 'https://picsum.photos/seed/care-clear-path-integration-coaching-4/900/650'),
(1025, 'https://picsum.photos/seed/care-wildflower-wellness-coaching-0/900/650'),
(1025, 'https://picsum.photos/seed/care-wildflower-wellness-coaching-1/900/650'),
(1026, 'https://picsum.photos/seed/care-red-rock-healing-retreat-0/900/650'),
(1026, 'https://picsum.photos/seed/care-red-rock-healing-retreat-1/900/650'),
(1026, 'https://picsum.photos/seed/care-red-rock-healing-retreat-2/900/650'),
(1026, 'https://picsum.photos/seed/care-red-rock-healing-retreat-3/900/650'),
(1026, 'https://picsum.photos/seed/care-red-rock-healing-retreat-4/900/650'),
(1027, 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat-0/900/650'),
(1027, 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat-1/900/650'),
(1027, 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat-2/900/650'),
(1027, 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat-3/900/650'),
(1027, 'https://picsum.photos/seed/care-blue-ridge-renewal-retreat-4/900/650'),
(1028, 'https://picsum.photos/seed/care-wasatch-mountain-retreat-0/900/650'),
(1028, 'https://picsum.photos/seed/care-wasatch-mountain-retreat-1/900/650'),
(1029, 'https://picsum.photos/seed/care-gentle-passage-doula-services-0/900/650'),
(1029, 'https://picsum.photos/seed/care-gentle-passage-doula-services-1/900/650'),
(1029, 'https://picsum.photos/seed/care-gentle-passage-doula-services-2/900/650'),
(1029, 'https://picsum.photos/seed/care-gentle-passage-doula-services-3/900/650'),
(1029, 'https://picsum.photos/seed/care-gentle-passage-doula-services-4/900/650'),
(1030, 'https://picsum.photos/seed/care-harbor-of-peace-end-of-life-care-0/900/650'),
(1030, 'https://picsum.photos/seed/care-harbor-of-peace-end-of-life-care-1/900/650'),
(1031, 'https://picsum.photos/seed/care-sunset-companions-doulas-0/900/650'),
(1031, 'https://picsum.photos/seed/care-sunset-companions-doulas-1/900/650');

INSERT INTO reviews (member_id, name, email, rating, comment, reply, status, is_demo, created_at) VALUES
(1000, 'Noah P.', 'noah-p@example.com', 5, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 179 DAY),
(1000, 'Daniel D.', 'daniel-d@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 169 DAY),
(1000, 'Marcus D.', 'marcus-d@example.com', 5, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 18 DAY),
(1000, 'Daniel C.', 'daniel-c@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 155 DAY),
(1000, 'Maya F.', 'maya-f@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 153 DAY),
(1001, 'Noah C.', 'noah-c@example.com', 5, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 198 DAY),
(1001, 'James K.', 'james-k@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 100 DAY),
(1001, 'Priya C.', 'priya-c@example.com', 3, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 56 DAY),
(1003, 'Sofia P.', 'sofia-p@example.com', 5, 'Communication was clear and follow-up was prompt.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 166 DAY),
(1003, 'Ava N.', 'ava-n@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 56 DAY),
(1003, 'Maya R.', 'maya-r@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 7 DAY),
(1003, 'Sofia P.', 'sofia-p@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 166 DAY),
(1003, 'James C.', 'james-c@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 115 DAY),
(1004, 'Elena K.', 'elena-k@example.com', 5, 'Helpful front desk and a smooth intake process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 41 DAY),
(1004, 'Noah B.', 'noah-b@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 187 DAY),
(1004, 'Sofia P.', 'sofia-p@example.com', 3, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 143 DAY),
(1004, 'Sofia M.', 'sofia-m@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 156 DAY),
(1004, 'Priya K.', 'priya-k@example.com', 5, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 29 DAY),
(1005, 'Henry R.', 'henry-r@example.com', 3, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 159 DAY),
(1005, 'Priya R.', 'priya-r@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 193 DAY),
(1005, 'Maya N.', 'maya-n@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 116 DAY),
(1006, 'Liam P.', 'liam-p@example.com', 4, 'The staff were friendly and explained every step of the process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 7 DAY),
(1006, 'Priya F.', 'priya-f@example.com', 5, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 81 DAY),
(1006, 'Olivia P.', 'olivia-p@example.com', 5, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 117 DAY),
(1006, 'Liam P.', 'liam-p@example.com', 5, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 190 DAY),
(1006, 'Elena H.', 'elena-h@example.com', 4, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 177 DAY),
(1008, 'James F.', 'james-f@example.com', 5, 'Helpful front desk and a smooth intake process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 126 DAY),
(1008, 'Grace C.', 'grace-c@example.com', 4, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 38 DAY),
(1008, 'Sofia R.', 'sofia-r@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 170 DAY),
(1010, 'Ava M.', 'ava-m@example.com', 5, 'Communication was clear and follow-up was prompt.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 174 DAY),
(1010, 'Olivia P.', 'olivia-p@example.com', 5, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 84 DAY),
(1010, 'Priya C.', 'priya-c@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 12 DAY),
(1010, 'Grace D.', 'grace-d@example.com', 4, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 168 DAY),
(1010, 'Maya M.', 'maya-m@example.com', 5, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 118 DAY),
(1011, 'Grace P.', 'grace-p@example.com', 3, 'The staff were friendly and explained every step of the process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 195 DAY),
(1011, 'Henry R.', 'henry-r@example.com', 3, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 47 DAY),
(1011, 'Ethan R.', 'ethan-r@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 180 DAY),
(1011, 'Marcus K.', 'marcus-k@example.com', 3, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 24 DAY),
(1011, 'Lucas P.', 'lucas-p@example.com', 4, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 117 DAY),
(1013, 'Lucas C.', 'lucas-c@example.com', 5, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 87 DAY),
(1013, 'Elena F.', 'elena-f@example.com', 5, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 187 DAY),
(1014, 'Henry B.', 'henry-b@example.com', 4, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 31 DAY),
(1014, 'Maya D.', 'maya-d@example.com', 4, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 139 DAY),
(1014, 'Daniel R.', 'daniel-r@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 146 DAY),
(1014, 'James F.', 'james-f@example.com', 5, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 44 DAY),
(1016, 'Olivia P.', 'olivia-p@example.com', 4, 'Easy to book and the consultation answered all of my questions.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 160 DAY),
(1016, 'Henry N.', 'henry-n@example.com', 4, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 151 DAY),
(1016, 'James R.', 'james-r@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 185 DAY),
(1016, 'Sofia P.', 'sofia-p@example.com', 5, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 7 DAY),
(1017, 'Sofia N.', 'sofia-n@example.com', 5, 'Easy to book and the consultation answered all of my questions.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 35 DAY),
(1017, 'Priya R.', 'priya-r@example.com', 4, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 113 DAY),
(1017, 'Lucas R.', 'lucas-r@example.com', 3, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 53 DAY),
(1018, 'James B.', 'james-b@example.com', 5, 'Easy to book and the consultation answered all of my questions.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 74 DAY),
(1018, 'James D.', 'james-d@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 176 DAY),
(1018, 'Zoe N.', 'zoe-n@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 102 DAY),
(1020, 'Grace R.', 'grace-r@example.com', 5, 'Helpful front desk and a smooth intake process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 192 DAY),
(1020, 'Marcus K.', 'marcus-k@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 139 DAY),
(1020, 'Liam K.', 'liam-k@example.com', 5, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 54 DAY),
(1020, 'Marcus N.', 'marcus-n@example.com', 4, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 122 DAY),
(1022, 'Ethan R.', 'ethan-r@example.com', 4, 'Communication was clear and follow-up was prompt.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 131 DAY),
(1022, 'Daniel B.', 'daniel-b@example.com', 3, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 4 DAY),
(1024, 'Noah R.', 'noah-r@example.com', 4, 'Professional and respectful from the first call.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 81 DAY),
(1024, 'Liam R.', 'liam-r@example.com', 4, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 169 DAY),
(1024, 'Grace R.', 'grace-r@example.com', 4, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 185 DAY),
(1024, 'Noah C.', 'noah-c@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 151 DAY),
(1024, 'Daniel M.', 'daniel-m@example.com', 5, 'Communication was clear and follow-up was prompt.', NULL, 'approved', 1, NOW() - INTERVAL 195 DAY),
(1026, 'Zoe D.', 'zoe-d@example.com', 4, 'Helpful front desk and a smooth intake process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 151 DAY),
(1026, 'Lucas H.', 'lucas-h@example.com', 3, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 37 DAY),
(1026, 'Noah P.', 'noah-p@example.com', 5, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 125 DAY),
(1026, 'James R.', 'james-r@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 161 DAY),
(1026, 'Liam R.', 'liam-r@example.com', 4, 'Professional and respectful from the first call.', NULL, 'approved', 1, NOW() - INTERVAL 177 DAY),
(1027, 'Marcus R.', 'marcus-r@example.com', 5, 'Helpful front desk and a smooth intake process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 97 DAY),
(1027, 'Henry F.', 'henry-f@example.com', 4, 'Easy to book and the consultation answered all of my questions.', NULL, 'approved', 1, NOW() - INTERVAL 88 DAY),
(1029, 'Zoe R.', 'zoe-r@example.com', 5, 'The staff were friendly and explained every step of the process.', 'Thank you for the feedback.', 'approved', 1, NOW() - INTERVAL 81 DAY),
(1029, 'Sofia M.', 'sofia-m@example.com', 5, 'The staff were friendly and explained every step of the process.', NULL, 'approved', 1, NOW() - INTERVAL 179 DAY),
(1029, 'Noah F.', 'noah-f@example.com', 3, 'Helpful front desk and a smooth intake process.', NULL, 'approved', 1, NOW() - INTERVAL 85 DAY),
(1029, 'Noah P.', 'noah-p@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 170 DAY),
(1029, 'Olivia H.', 'olivia-h@example.com', 5, 'Clean, calm space and a team that took time to listen.', NULL, 'approved', 1, NOW() - INTERVAL 183 DAY);

INSERT INTO invoices (user_id, plan_id, amount, status, method, note, billing_cycle, created_at, paid_at) VALUES
(1000, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1000, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1001, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1001, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1003, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1003, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1003, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1004, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1005, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1005, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1006, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1006, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1006, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1006, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 20 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 1 DAY),
(1008, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1008, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1008, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 22 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1008, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 1 DAY),
(1010, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1010, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1011, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1011, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1011, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1011, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1013, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 22 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1013, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1013, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 25 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1013, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 1 DAY),
(1013, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 4 MONTH - INTERVAL 24 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 0 DAY),
(1014, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 18 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1016, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1016, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1016, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 18 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1016, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1017, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1017, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1017, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1017, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1018, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1018, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1018, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 20 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1018, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1020, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1022, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 4 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 1 DAY),
(1024, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 5 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 0 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 21 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 25 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 0 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 4 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 0 DAY),
(1026, 3, 99, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 5 MONTH - INTERVAL 22 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 0 DAY),
(1027, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 0 DAY),
(1027, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY),
(1027, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY),
(1029, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 0 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 0 MONTH - INTERVAL 1 DAY),
(1029, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 1 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY),
(1029, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 2 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY),
(1029, 2, 20, 'paid', 'stripe', 'Monthly subscription (demo)', 'monthly', NOW() - INTERVAL 3 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 1 DAY);

INSERT INTO reviews (member_id, name, email, rating, comment, status, is_demo) VALUES (1000, 'Chris P.', 'chris@example.com', 4, 'Friendly team and clear paperwork.', 'pending', 1);

INSERT INTO leads (id, name, email, phone, message, source, created_at) VALUES
(1, 'Jordan Lee', 'jordan@example.com', '(512) 555-0199', 'I would like to know if you accept my insurance and what the first consultation involves.', 'profile', NOW() - INTERVAL 1 DAY),
(2, 'Taylor Brooks', 'taylor@example.com', '', 'Do you offer telehealth for the initial consultation?', 'profile', NOW() - INTERVAL 3 DAY);
INSERT INTO lead_matches (lead_id, member_id, is_read) VALUES (1, 1000, 0), (2, 1000, 1);

INSERT INTO conversations (member_id, visitor_name, visitor_email, visitor_token, member_unread, last_message_at) VALUES (1000, 'Sam Rivera', 'sam@example.com', 'demo-token-sam', 1, NOW() - INTERVAL 30 MINUTE);
INSERT INTO chat_messages (conversation_id, sender, body) VALUES (LAST_INSERT_ID(), 'visitor', 'Hi, how long is the first consultation and can I bring a family member?');

UPDATE claims SET member_id = 1002 WHERE 1 = 0;

UPDATE plans SET name='Standard', description='Great for getting started', price=0, price_yearly=0, billing_cycle='free', max_photos=5, max_categories=2, max_posts=3, search_priority=0, featured=0, show_contact=1, receive_leads=1 WHERE id=1;
UPDATE plans SET name='Verified', description='Build trust and stand out', price=20, price_yearly=200, billing_cycle='monthly', max_photos=15, max_categories=3, max_posts=10, search_priority=5, featured=0, show_contact=1, receive_leads=1 WHERE id=2;
UPDATE plans SET name='Premium', description='Maximum visibility', price=99, price_yearly=990, billing_cycle='monthly', max_photos=100, max_categories=5, max_posts=50, search_priority=10, featured=1, show_contact=1, receive_leads=1 WHERE id=3;
UPDATE plans SET features_text = 'Basic practice profile\nList services & conditions treated\nContact form & phone\nShow in search results\nUp to 5 photos' WHERE id = 1;
UPDATE plans SET features_text = 'All Standard features\nEligible for verified badge (after review)\nHighlight credentials\nPatient reviews\nUp to 15 photos\nPriority in search results' WHERE id = 2;
UPDATE plans SET features_text = 'All Verified features\nTop placement in search\nFeatured profile highlight\nFeatured on homepage & category pages\nUp to 100 photos\nPriority support' WHERE id = 3;

UPDATE settings SET svalue = 'Ketamine Advisor' WHERE skey = 'site_name';
UPDATE settings SET svalue = 'A trusted directory of ketamine care providers' WHERE skey = 'site_tagline';
UPDATE settings SET svalue = 'Ketamine Advisor - Find Trusted Ketamine Care Providers' WHERE skey = 'meta_title';
UPDATE settings SET svalue = 'Search ketamine clinics, therapists, coaches, retreats and end-of-life doulas by state, city, ZIP and condition.' WHERE skey = 'meta_description';
UPDATE settings SET svalue = 'A directory to help you find and compare ketamine care providers. Educational information only, not medical advice.' WHERE skey = 'footer_text';
UPDATE settings SET svalue = '$' WHERE skey = 'currency';
UPDATE settings SET svalue = '39.8283' WHERE skey = 'map_default_lat';
UPDATE settings SET svalue = '-98.5795' WHERE skey = 'map_default_lng';
UPDATE settings SET svalue = '+1 (555) 010-0100' WHERE skey = 'contact_phone';
UPDATE settings SET svalue = 'Austin, TX, United States' WHERE skey = 'contact_address';
DELETE FROM settings WHERE skey IN ('homepage', 'menus');
INSERT INTO settings (skey, svalue) VALUES ('logo_tagline', 'Guidance to safe care'), ('demo_mode', '1') ON DUPLICATE KEY UPDATE svalue = VALUES(svalue);

INSERT INTO ads (title, image, link, position, advertiser, start_date, end_date, status) VALUES
('List your practice on Ketamine Advisor', 'https://picsum.photos/seed/ad-list-practice/1200/200', 'https://example.com', 'home_middle', 'Ketamine Advisor (demo ad)', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 'active'),
('Integration resources (demo ad)', 'https://picsum.photos/seed/ad-integration/600/500', 'https://example.com', 'sidebar', 'Demo advertiser', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 'active');
