-- Brilliant Directory: v3 demo data (map coordinates, verified badges, live chat)

UPDATE cities SET lat = 31.5204, lng = 74.3587 WHERE slug = 'lahore';
UPDATE cities SET lat = 24.8607, lng = 67.0011 WHERE slug = 'karachi';
UPDATE cities SET lat = 33.6844, lng = 73.0479 WHERE slug = 'islamabad';
UPDATE cities SET lat = 33.5651, lng = 73.0169 WHERE slug = 'rawalpindi';
UPDATE cities SET lat = 31.4504, lng = 73.1350 WHERE slug = 'faisalabad';
UPDATE cities SET lat = 25.2048, lng = 55.2708 WHERE slug = 'dubai';
UPDATE cities SET lat = 51.5074, lng = -0.1278 WHERE slug = 'london';
UPDATE cities SET lat = 40.7128, lng = -74.0060 WHERE slug = 'new-york';

-- Give each listing a slightly different point near its city
UPDATE member_profiles p JOIN cities c ON c.id = p.city_id
SET p.lat = c.lat + (((p.user_id * 37) % 100) - 50) / 1500,
    p.lng = c.lng + (((p.user_id * 53) % 100) - 50) / 1500
WHERE p.lat IS NULL AND c.lat IS NOT NULL;

-- Members on paid plans are verified
UPDATE member_profiles p JOIN users u ON u.id = p.user_id SET p.verified = 1 WHERE u.plan_id IN (2, 3);
UPDATE member_profiles SET booking_url = website WHERE user_id IN (2, 5, 13, 18, 23);

INSERT INTO conversations (id, member_id, visitor_name, visitor_email, visitor_token, member_unread, visitor_unread, last_message_at, created_at) VALUES
(1, 2, 'Sara Ahmed', 'sara@mail.com', 'demo-token-sara', 1, 0, NOW() - INTERVAL 20 MINUTE, NOW() - INTERVAL 2 HOUR),
(2, 2, 'Bilal Khan', 'bilal@mail.com', 'demo-token-bilal', 0, 0, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(3, 23, 'Emma Wilson', 'emma@mail.com', 'demo-token-emma', 1, 0, NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 4 HOUR);

INSERT INTO chat_messages (conversation_id, sender, body, created_at) VALUES
(1, 'visitor', 'Hi! Do you have any appointment available this Saturday?', NOW() - INTERVAL 2 HOUR),
(1, 'member', 'Hello Sara, yes we have 11 AM and 3 PM slots available on Saturday.', NOW() - INTERVAL 110 MINUTE),
(1, 'visitor', 'Great, please book 11 AM for teeth cleaning. How much will it cost?', NOW() - INTERVAL 20 MINUTE),
(2, 'visitor', 'Do you offer braces for adults?', NOW() - INTERVAL 1 DAY),
(2, 'member', 'Yes! We offer both metal braces and clear aligners for adults. Would you like a free consultation?', NOW() - INTERVAL 1 DAY + INTERVAL 30 MINUTE),
(3, 'visitor', 'Hi, I need a 5-page website for my bakery. What is your price?', NOW() - INTERVAL 3 HOUR);
