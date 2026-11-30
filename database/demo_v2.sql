-- Brilliant Directory: v2 demo data (admin features)


INSERT INTO users (name, email, password, role, status, permissions, created_at) VALUES
('Sana Editor', 'editor@example.com', '$2y$10$s2BTRqEhIcHXQBwOyS3pX.cRjPJziFiX1cC9smj9jy3j6p9K473dS', 'staff', 'active', '["members","reviews","posts","claims","messages","leads","pages"]', NOW() - INTERVAL 60 DAY);

UPDATE users SET created_at = NOW() - INTERVAL ((id * 37) % 340 + 2) DAY WHERE role = 'member' AND email <> 'imran@example.com';

UPDATE users SET notes = 'VIP client. Renewed Gold plan twice. Prefers WhatsApp contact.' WHERE email = 'member@example.com';

UPDATE users SET notes = 'Asked about bulk listing for 3 branches - follow up next month.' WHERE id = 23;

UPDATE member_profiles SET claimed = 0 WHERE user_id IN (4, 16, 25);

INSERT INTO invoices (user_id, plan_id, amount, discount_code, discount, status, method, note, created_at, paid_at) VALUES
(2, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(2, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(3, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(3, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 5 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 18 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 3 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 10 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 10 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(5, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 11 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 11 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 1 DAY + INTERVAL 1 DAY),
(6, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 18 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 1 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 20 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 12 DAY + INTERVAL 1 DAY),
(7, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 3 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(8, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 12 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(10, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 12 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(11, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(12, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(12, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 0 DAY + INTERVAL 1 DAY),
(12, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(12, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(13, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(13, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 11 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 3 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 10 DAY + INTERVAL 1 DAY),
(14, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 5 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 9 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 11 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(15, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 10 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 10 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 10 DAY + INTERVAL 1 DAY),
(17, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 20 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 12 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 18 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 20 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 10 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 10 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(18, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 11 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 11 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 13 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 4 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 11 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(19, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 10 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 10 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(21, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY + INTERVAL 1 DAY),
(21, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 5 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(21, 3, 49, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 5 DAY + INTERVAL 1 DAY),
(21, 3, 49, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 15 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(23, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 1 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 10 DAY + INTERVAL 1 DAY),
(23, 3, 49, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 16 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(23, 3, 49, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(24, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(24, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 0 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 2 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 19 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 19 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 8 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 17 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 6 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(26, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 9 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 9 MONTH - INTERVAL 14 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 13 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 9 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 20 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 4 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 8 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 15 DAY + INTERVAL 1 DAY),
(27, 2, 19, '', 0, 'paid', 'jazzcash', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 7 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 5 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 1 MONTH - INTERVAL 12 DAY, NOW() - INTERVAL 1 MONTH - INTERVAL 10 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 2 MONTH - INTERVAL 6 DAY, NOW() - INTERVAL 2 MONTH - INTERVAL 11 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'easypaisa', 'Monthly renewal', NOW() - INTERVAL 3 MONTH - INTERVAL 2 DAY, NOW() - INTERVAL 3 MONTH - INTERVAL 11 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 4 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 4 MONTH - INTERVAL 17 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 5 MONTH - INTERVAL 14 DAY, NOW() - INTERVAL 5 MONTH - INTERVAL 0 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'stripe', 'Monthly renewal', NOW() - INTERVAL 6 MONTH - INTERVAL 10 DAY, NOW() - INTERVAL 6 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'paypal', 'Monthly renewal', NOW() - INTERVAL 7 MONTH - INTERVAL 9 DAY, NOW() - INTERVAL 7 MONTH - INTERVAL 16 DAY + INTERVAL 1 DAY),
(29, 2, 19, '', 0, 'paid', 'bank', 'Monthly renewal', NOW() - INTERVAL 8 MONTH - INTERVAL 3 DAY, NOW() - INTERVAL 8 MONTH - INTERVAL 7 DAY + INTERVAL 1 DAY),
(3, 3, 49, 'WELCOME20', 9.80, 'pending', 'manual', 'Upgrade request', NOW() - INTERVAL 2 DAY, NULL),
(9, 2, 19, '', 0, 'cancelled', 'manual', 'Upgrade request', NOW() - INTERVAL 40 DAY, NULL);

INSERT INTO leads (id, name, email, phone, message, category_id, city_id, source, created_at) VALUES
(10, 'Ali Raza', 'ali.raza@mail.com', '+92 317 1664179', 'Need service at my home this week.', NULL, NULL, 'profile', NOW() - INTERVAL 44 DAY),
(11, 'Hina Khan', 'hina.khan@mail.com', '+92 343 5338739', 'Looking for an urgent visit tomorrow morning.', NULL, NULL, 'profile', NOW() - INTERVAL 67 DAY),
(12, 'Usman Tariq', 'usman.tariq@mail.com', '+92 336 9298213', 'Is there any discount for students?', NULL, NULL, 'quote', NOW() - INTERVAL 275 DAY),
(13, 'Maria Lopez', 'maria.lopez@mail.com', '+92 344 4076002', 'Looking for an urgent visit tomorrow morning.', NULL, NULL, 'profile', NOW() - INTERVAL 143 DAY),
(14, 'James Carter', 'james.carter@mail.com', '+92 340 2485889', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 138 DAY),
(15, 'Ayesha Noor', 'ayesha.noor@mail.com', '+92 304 5436751', 'Please send me your price list.', NULL, NULL, 'profile', NOW() - INTERVAL 312 DAY),
(16, 'Kamran Shah', 'kamran.shah@mail.com', '+92 335 8008855', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 6 DAY),
(17, 'Sophie Turner', 'sophie.turner@mail.com', '+92 333 5000295', 'Please send me your price list.', NULL, NULL, 'profile', NOW() - INTERVAL 67 DAY),
(18, 'Zain Ali', 'zain.ali@mail.com', '+92 311 4385109', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 135 DAY),
(19, 'Fatima Zahra', 'fatima.zahra@mail.com', '+92 318 8477384', 'Need service at my home this week.', NULL, NULL, 'profile', NOW() - INTERVAL 272 DAY),
(20, 'Daniel Kim', 'daniel.kim@mail.com', '+92 316 1619907', 'Do you offer weekend appointments?', NULL, NULL, 'profile', NOW() - INTERVAL 178 DAY),
(21, 'Rabia Aslam', 'rabia.aslam@mail.com', '+92 312 9627430', 'Do you work in DHA area?', NULL, NULL, 'quote', NOW() - INTERVAL 259 DAY),
(22, 'Omar Farooq', 'omar.farooq@mail.com', '+92 342 8250736', 'Do you work in DHA area?', NULL, NULL, 'profile', NOW() - INTERVAL 229 DAY),
(23, 'Lucy Green', 'lucy.green@mail.com', '+92 319 4610140', 'Can I get a quote for a small office?', NULL, NULL, 'quote', NOW() - INTERVAL 202 DAY),
(24, 'Hassan Mir', 'hassan.mir@mail.com', '+92 346 3344092', 'Looking for an urgent visit tomorrow morning.', NULL, NULL, 'quote', NOW() - INTERVAL 102 DAY),
(25, 'Nida Hussain', 'nida.hussain@mail.com', '+92 300 2186531', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 28 DAY),
(26, 'Tom Baker', 'tom.baker@mail.com', '+92 305 7390135', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 84 DAY),
(27, 'Iqra Javed', 'iqra.javed@mail.com', '+92 318 1758959', 'Do you work in DHA area?', NULL, NULL, 'quote', NOW() - INTERVAL 125 DAY),
(28, 'Faisal Qureshi', 'faisal.qureshi@mail.com', '+92 328 1060779', 'What are your opening hours on Friday?', NULL, NULL, 'profile', NOW() - INTERVAL 81 DAY),
(29, 'Emily Clark', 'emily.clark@mail.com', '+92 320 5101131', 'Do you offer weekend appointments?', NULL, NULL, 'quote', NOW() - INTERVAL 169 DAY),
(30, 'Bilal Ahmed', 'bilal.ahmed@mail.com', '+92 311 1017933', 'Is there any discount for students?', NULL, NULL, 'profile', NOW() - INTERVAL 112 DAY),
(31, 'Sadia Rehman', 'sadia.rehman@mail.com', '+92 317 9434980', 'Can I get a quote for a small office?', NULL, NULL, 'profile', NOW() - INTERVAL 43 DAY);

INSERT INTO lead_matches (lead_id, member_id, is_read) VALUES
(10, 6, 1),
(11, 12, 1),
(12, 7, 1),
(13, 5, 1),
(14, 5, 1),
(15, 5, 1),
(16, 19, 0),
(17, 27, 1),
(18, 8, 1),
(19, 13, 1),
(20, 12, 1),
(21, 2, 1),
(22, 11, 1),
(23, 24, 1),
(24, 14, 1),
(25, 15, 1),
(26, 18, 1),
(27, 27, 1),
(28, 8, 1),
(29, 15, 1),
(30, 13, 1),
(31, 17, 1);

INSERT INTO pages (title, slug, content, meta_title, meta_desc, show_in_footer, sort_order, status) VALUES
('About Us', 'about-us', '<h2>Who we are</h2>
<p>Brilliant Directory helps people discover trusted local businesses and helps businesses get found by new customers. We started with a simple idea: finding a good dentist, plumber or lawyer should be easy and transparent.</p>
<h2>What we offer</h2>
<ul><li>Verified business listings with photos, hours and contact details</li><li>Genuine customer reviews</li><li>Free quote requests matched to local professionals</li><li>Events, jobs and exclusive deals from local businesses</li></ul>
<h2>Our mission</h2>
<p>To connect every customer with the right local professional, quickly and with confidence.</p>', 'About Us | Brilliant Directory', 'About Us - Brilliant Directory', 1, 1, 'published'),
('Terms of Service', 'terms-of-service', '<h2>1. Acceptance of terms</h2><p>By using this website you agree to these terms. If you do not agree, please do not use the site.</p>
<h2>2. Listings</h2><p>Members are responsible for the accuracy of their listing information. We may remove listings that are misleading or violate our policies.</p>
<h2>3. Reviews</h2><p>Reviews must be honest and based on real experiences. We moderate reviews and may remove content that is abusive or fake.</p>
<h2>4. Payments</h2><p>Paid plans are billed according to the selected billing cycle. Plans can be cancelled or changed at any time from the member dashboard.</p>
<h2>5. Changes</h2><p>We may update these terms from time to time. Continued use of the site means you accept the updated terms.</p>', 'Terms of Service | Brilliant Directory', 'Terms of Service - Brilliant Directory', 1, 3, 'published'),
('Privacy Policy', 'privacy-policy', '<h2>Information we collect</h2><p>We collect the information you provide when you register, create a listing, send a message or request a quote, such as your name, email and phone number.</p>
<h2>How we use it</h2><p>We use your information to operate the directory, connect customers with businesses and send important account emails. We never sell your personal data.</p>
<h2>Cookies</h2><p>We use essential cookies to keep you signed in and to protect forms from abuse.</p>
<h2>Your rights</h2><p>You can update or delete your account information at any time by contacting us.</p>', 'Privacy Policy | Brilliant Directory', 'Privacy Policy - Brilliant Directory', 1, 4, 'published'),
('FAQ', 'faq', '<h2>Is it free to list my business?</h2><p>Yes. Our Free plan lets you create a basic listing. Paid plans add more photos, categories, leads and featured placement.</p>
<h2>How do quote requests work?</h2><p>Customers describe what they need, and we send the request to matching businesses in that category and city.</p>
<h2>How are reviews checked?</h2><p>Every review is moderated by our team before it appears on the site.</p>
<h2>Can I claim an existing listing?</h2><p>Yes. Open the listing and click "Claim this listing". Our team will verify and transfer it to you.</p>', 'FAQ | Brilliant Directory', 'FAQ - Brilliant Directory', 1, 2, 'published'),
('Advertise With Us', 'advertise-with-us', '<h2>Reach thousands of local customers</h2><p>Promote your brand with banner ads on our homepage, search results and business profile pages.</p>
<ul><li>Homepage banner</li><li>Search sidebar banner</li><li>Profile page sidebar banner</li></ul>
<p>Contact us through the contact page for current rates and availability.</p>', 'Advertise With Us | Brilliant Directory', 'Advertise With Us - Brilliant Directory', 1, 5, 'published');

INSERT INTO discount_codes (code, type, value, plan_id, max_uses, used, expires_at, status) VALUES
('WELCOME20', 'percent', 20, NULL, 100, 14, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'active'),
('GOLD10', 'fixed', 10, 3, 50, 6, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active'),
('LAUNCH50', 'percent', 50, NULL, 20, 20, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'inactive');

INSERT INTO ads (title, image, link, position, advertiser, start_date, end_date, impressions, clicks, status) VALUES
('Grow your business online - PixelCraft', 'https://picsum.photos/seed/ad-pixelcraft/1200/200', 'https://example.com', 'home_middle', 'PixelCraft Web Studio', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 40 DAY), 15420, 312, 'active'),
('Summer Sale - Elite Motors', 'https://picsum.photos/seed/ad-elitemotors/600/500', 'https://example.com', 'sidebar', 'Elite Motors', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 8230, 141, 'active'),
('Book a free consultation - Khan & Associates', 'https://picsum.photos/seed/ad-khanlaw/600/500', 'https://example.com', 'profile_sidebar', 'Khan & Associates Law', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 55 DAY), 4105, 77, 'active'),
('Ramadan Offer - Saffron', 'https://picsum.photos/seed/ad-saffron/1200/200', 'https://example.com', 'home_top', 'Saffron Fine Dining', DATE_SUB(CURDATE(), INTERVAL 90 DAY), DATE_SUB(CURDATE(), INTERVAL 30 DAY), 22010, 506, 'paused');

INSERT INTO claims (member_id, name, email, phone, role, message, status, created_at) VALUES
(4, 'Tariq Mehmood', 'tariq@medplus.example.com', '+92 333 1234567', 'Owner', 'I am the owner of MedPlus Pharmacy. Please transfer this listing to my account. I can share the drug licence for verification.', 'pending', NOW() - INTERVAL 1 DAY),
(25, 'Sameer Baig', 'sameer@oceanview.example.com', '+92 300 7654321', 'Manager', 'I manage Ocean View Cafe and want to update our menu and photos.', 'pending', NOW() - INTERVAL 3 DAY),
(16, 'Rukhsana Bibi', 'principal@littlescholars.example.com', '', 'Principal', 'Please give us access to manage our school listing.', 'approved', NOW() - INTERVAL 20 DAY);

INSERT INTO messages (name, email, subject, message, is_read, created_at) VALUES
('Ahsan Iqbal', 'ahsan@mail.com', 'Advertising rates', 'Hi, I would like to know your rates for a homepage banner for one month.', 0, NOW() - INTERVAL 5 HOUR),
('Jennifer Lee', 'jennifer@mail.com', 'Listing not showing', 'I registered yesterday but my listing does not appear in search results. Can you check?', 0, NOW() - INTERVAL 1 DAY),
('Waqar Younis', 'waqar@mail.com', 'Partnership', 'We run a business association with 200 members and would like to discuss a partnership.', 1, NOW() - INTERVAL 4 DAY),
('Mehwish Hayat', 'mehwish@mail.com', 'Wrong phone number', 'The phone number on Glamour Studio Salon seems wrong. Please update it.', 1, NOW() - INTERVAL 9 DAY),
('Chris Evans', 'chris@mail.com', 'Payment question', 'Do you accept PayPal for the Gold plan?', 1, NOW() - INTERVAL 15 DAY);

INSERT INTO email_templates (tkey, name, subject, body) VALUES
('welcome', 'Welcome email (new member)', 'Welcome to {site_name}, {name}!', 'Hi {name},

Thank you for joining {site_name}! Your listing "{company}" has been created.

Complete your profile to start getting customers:
{dashboard_url}

Best regards,
{site_name} Team'),
('listing_approved', 'Listing approved', 'Your listing is now live on {site_name}', 'Hi {name},

Good news! Your listing "{company}" has been approved and is now visible in search results.

View it here: {listing_url}

{site_name} Team'),
('new_lead', 'New lead for member', 'New enquiry from {lead_name}', 'Hi {name},

You have received a new enquiry on {site_name}.

Name: {lead_name}
Email: {lead_email}
Phone: {lead_phone}
Message: {lead_message}

Reply quickly to win the customer!
{dashboard_url}'),
('new_review', 'New review notification', 'You received a new {rating}-star review', 'Hi {name},

{reviewer} left a {rating}-star review on your listing "{company}":

"{comment}"

You can reply from your dashboard: {dashboard_url}'),
('invoice_created', 'Invoice created', 'Invoice #{invoice_id} for {plan} plan', 'Hi {name},

An invoice of {amount} has been created for the {plan} plan.

Please complete the payment to activate your plan. Contact us at {contact_email} for payment details.

{site_name} Team'),
('invoice_paid', 'Payment received', 'Payment received - {plan} plan activated', 'Hi {name},

We have received your payment of {amount}. Your {plan} plan is now active.

Thank you for your business!
{site_name} Team'),
('claim_approved', 'Claim approved', 'Your claim for {company} has been approved', 'Hi {claimant},

Your request to claim "{company}" has been approved. Our team will send you login details shortly.

{site_name} Team');

INSERT INTO email_log (to_email, subject, body, template, status, created_at) VALUES
('member@example.com', 'New enquiry from Sara Ahmed', '(demo email body)', 'new_lead', 'logged', NOW() - INTERVAL 2 DAY),
('pixelcraft23@example.com', 'New enquiry from Emma Wilson', '(demo email body)', 'new_lead', 'logged', NOW() - INTERVAL 3 DAY),
('imran@example.com', 'Welcome to Brilliant Directory, Imran Shah!', '(demo email body)', 'welcome', 'logged', NOW() - INTERVAL 1 DAY),
('imran@example.com', 'Invoice #-- for Silver plan', '(demo email body)', 'invoice_created', 'logged', NOW() - INTERVAL 1 DAY),
('growthpeak24@example.com', 'Payment received - Silver plan activated', '(demo email body)', 'invoice_paid', 'logged', NOW() - INTERVAL 5 DAY),
('iron21@example.com', 'You received a new 5-star review', '(demo email body)', 'new_review', 'logged', NOW() - INTERVAL 6 DAY),
('all members (28)', 'December offers for our members', '(demo email body)', 'newsletter', 'logged', NOW() - INTERVAL 8 DAY),
('little16@example.com', 'Your claim for Little Scholars Montessori has been approved', '(demo email body)', 'claim_approved', 'logged', NOW() - INTERVAL 20 DAY);

INSERT INTO activity_log (user_id, user_name, action, details, ip, created_at) VALUES
(1, 'Site Admin', 'Login', 'Admin logged in', '127.0.0.1', NOW() - INTERVAL 0 DAY - INTERVAL 7 HOUR),
(1, 'Site Admin', 'Invoice paid', 'Invoice for GrowthPeak Digital marked paid (jazzcash)', '127.0.0.1', NOW() - INTERVAL 5 DAY - INTERVAL 16 HOUR),
(1, 'Site Admin', 'Member approved', 'Glamour Studio Salon approved', '127.0.0.1', NOW() - INTERVAL 12 DAY - INTERVAL 0 HOUR),
(NULL, 'Sana Editor', 'Review approved', 'Review by Ahmed K. approved', '127.0.0.1', NOW() - INTERVAL 2 DAY - INTERVAL 2 HOUR),
(NULL, 'Sana Editor', 'Review rejected', 'Spam review removed', '127.0.0.1', NOW() - INTERVAL 3 DAY - INTERVAL 8 HOUR),
(1, 'Site Admin', 'Plan updated', 'Gold plan price updated', '127.0.0.1', NOW() - INTERVAL 30 DAY - INTERVAL 2 HOUR),
(1, 'Site Admin', 'Category added', 'Added sub-category Yoga Studios', '127.0.0.1', NOW() - INTERVAL 45 DAY - INTERVAL 4 HOUR),
(1, 'Site Admin', 'Settings saved', 'Site settings updated', '127.0.0.1', NOW() - INTERVAL 7 DAY - INTERVAL 12 HOUR),
(NULL, 'Sana Editor', 'Claim approved', 'Little Scholars Montessori claim approved', '127.0.0.1', NOW() - INTERVAL 20 DAY - INTERVAL 18 HOUR),
(1, 'Site Admin', 'Ad created', 'Banner ad for Elite Motors created', '127.0.0.1', NOW() - INTERVAL 10 DAY - INTERVAL 1 HOUR),
(1, 'Site Admin', 'Page updated', 'About Us page edited', '127.0.0.1', NOW() - INTERVAL 14 DAY - INTERVAL 12 HOUR),
(1, 'Site Admin', 'Discount code created', 'WELCOME20 created', '127.0.0.1', NOW() - INTERVAL 50 DAY - INTERVAL 0 HOUR);

INSERT IGNORE INTO settings (skey, svalue) VALUES
('hero_title', 'Find the best local businesses you can trust'),
('site_logo', ''),
('meta_title', 'Brilliant Directory - Find Trusted Local Businesses'),
('meta_description', 'Search verified local businesses, read genuine reviews and get free quotes from top-rated professionals.'),
('google_analytics', ''),
('facebook_url', 'https://facebook.com'),
('instagram_url', 'https://instagram.com'),
('linkedin_url', 'https://linkedin.com'),
('twitter_url', 'https://x.com'),
('footer_text', 'Find trusted professionals, read genuine reviews and connect directly.'),
('allow_registration', '1'),
('maintenance_mode', '0'),
('email_from_name', 'Brilliant Directory'),
('email_from', 'no-reply@example.com'),
('send_emails', '0'),
('enable_claims', '1'),
('enable_ads', '1');


INSERT INTO posts (user_id, type, title, content, location, image, status, created_at) VALUES
(2, 'discussion', 'How often should kids visit the dentist?', 'Parents, how often do you take your kids for a dental checkup? We recommend every 6 months, but would love to hear your experience.', '', 'https://picsum.photos/seed/disc-dentist/900/550', 'published', NOW() - INTERVAL 3 DAY),
(23, 'discussion', 'WordPress vs custom website for a small business?', 'Many owners ask us this. What has worked better for your business and why? Share your thoughts below.', '', 'https://picsum.photos/seed/disc-web/900/550', 'published', NOW() - INTERVAL 6 DAY),
(21, 'discussion', 'Best time of day to work out?', 'Morning or evening workouts - which gives you better results? Let us discuss!', '', 'https://picsum.photos/seed/disc-gym/900/550', 'published', NOW() - INTERVAL 9 DAY);


INSERT IGNORE INTO settings (skey, svalue) VALUES
('enable_chat', '1'), ('contact_phone', '+92 300 1234567'), ('contact_address', 'Gulberg III, Lahore, Pakistan'),
('youtube_url', ''), ('google_maps_key', ''), ('map_default_lat', '31.5204'), ('map_default_lng', '74.3587'), ('favicon', '');
