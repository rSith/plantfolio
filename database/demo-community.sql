-- The demo members' community (COM-07): profile pictures, 12 open exchange listings, requests between them, and likes.
--
-- How to load: after demo-members.sql, in phpMyAdmin: open the database, Import, choose this file, Go. Load it once.
--
-- Everything here is INVENTED for demonstrations, like the members themselves (the About page says so). It only involves the
-- eight demo members, so no real member gets a request or a like that nobody sent. There are no ratings or reviews on purpose.
-- The profile pictures show hands at work, never a face: photographers and licences are in includes/photo-credits.php.

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- All or nothing: if one statement fails, none of the rows stay.
START TRANSACTION;

-- ── Profile pictures ──
UPDATE users SET avatar = 'mock/member-sanduni.jpg' WHERE username = 'sanduni.leaves';
UPDATE users SET avatar = 'mock/member-tharindu.jpg' WHERE username = 'tharindu.monstera';
UPDATE users SET avatar = 'mock/member-ishara.jpg' WHERE username = 'ishara.succulents';
UPDATE users SET avatar = 'mock/member-farah.jpg' WHERE username = 'farah.pots';
UPDATE users SET avatar = 'mock/member-arjun.jpg' WHERE username = 'arjun.rooftop';
UPDATE users SET avatar = 'mock/member-chathuri.jpg' WHERE username = 'chathuri.hills';
UPDATE users SET avatar = 'mock/member-lahiru.jpg' WHERE username = 'lahiru.wild';
UPDATE users SET avatar = 'mock/member-dilini.jpg' WHERE username = 'dilini.stripes';

-- ── Listings, with their categories and requests. Species, photo, town and distance come from the plant and its owner ──

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Monstera cuttings with two nodes (3)',
       'Fresh cuttings from the climbing plant in the photo. Each one has two nodes and an aerial root, so they root easily in water. Bring newspaper to wrap them in.',
       'either', 'a philodendron, or free to a beginner', u.town_id, u.km_from_town, '30 to 40 cm each', 'Healthy, not rooted yet', 'bright', 'moderate', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:40:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'tharindu.monstera' AND p.nickname = 'Goliath';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'air_purifying');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'farah.pots'), 'I would love one for the corner next to my window. I can offer a pilea baby.', 'new', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:40:00')),
    (@l, (SELECT id FROM users WHERE username = 'lahiru.wild'), 'Could I have one to grow up a tree trunk here?', 'new', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '21:30:00')),
    (@l, (SELECT id FROM users WHERE username = 'sanduni.leaves'), NULL, 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:10:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Chinese money plant babies (4)',
       'Small babies from the plant in the photo, already in 7 cm pots. They like to be turned every week.',
       'swap', 'any small plant with patterned leaves', u.town_id, u.km_from_town, '6 to 8 cm tall', 'Healthy, rooted', 'bright', 'moderate', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '21:05:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'farah.pots' AND p.nickname = 'Coin';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'pet_friendly');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'dilini.stripes'), 'Would you swap one for a young snake plant?', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '07:50:00')),
    (@l, (SELECT id FROM users WHERE username = 'sanduni.leaves'), 'I have an aglaonema cutting with silver leaves. Interested?', 'new', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:25:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Cherry tomato seedlings (10)',
       'I sowed too many again. Same variety as the plant in the photo, small sweet fruit. Ready to go into big pots now.',
       'free', NULL, u.town_id, u.km_from_town, '12 cm tall', 'Strong, four true leaves', 'bright', 'high', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '06:50:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'arjun.rooftop' AND p.nickname = 'Cherry';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'outdoor'), (@l, 'edible');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'ishara.succulents'), 'Can I take three? I have space on my steps.', 'accepted', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:45:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:30:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Echeveria offsets (6)',
       'Offsets from the bed in the photo. Let them dry for two days, then set them on gritty soil.',
       'swap', 'a different succulent', u.town_id, u.km_from_town, '3 to 4 cm wide', 'Healthy, a few roots', 'bright', 'low', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:15:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'ishara.succulents' AND p.nickname = 'Rosette';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'succulents'), (@l, 'outdoor');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'arjun.rooftop'), 'I can bring an aloe pup for two of these.', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:40:00')),
    (@l, (SELECT id FROM users WHERE username = 'farah.pots'), NULL, 'new', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:20:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Snake plant pups, dark bands (2)',
       'Two pups with the same strong bands as the plant in the photo. Good for a room with little light.',
       'swap', 'a snake plant I do not have yet', u.town_id, u.km_from_town, '15 cm tall', 'Healthy, rooted', 'low', 'low', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:20:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'dilini.stripes' AND p.nickname = 'Zebra';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'air_purifying');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'tharindu.monstera'), 'I have one with silver leaves, no yellow edge. Is that one new for you?', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '20:45:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Spider plant divisions (5)',
       'I divided the clump along my path. Very easy, and safe for cats and dogs.',
       'free', NULL, u.town_id, u.km_from_town, '20 cm tall', 'Healthy, bare roots', 'medium', 'moderate', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '10:10:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'chathuri.hills' AND p.nickname = 'Ribbons';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'outdoor'), (@l, 'pet_friendly');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'farah.pots'), 'One would be perfect for my desk, and my cat will approve.', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '21:15:00')),
    (@l, (SELECT id FROM users WHERE username = 'sanduni.leaves'), 'Could I have two for the veranda?', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:35:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Aglaonema cutting with silver leaves',
       'Top cutting from the plant in the photo. It was in water for a month and has good roots now.',
       'swap', 'a monstera or philodendron cutting', u.town_id, u.km_from_town, '25 cm tall', 'Healthy, rooted in water', 'medium', 'moderate', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '18:05:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'sanduni.leaves' AND p.nickname = 'Silver';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'air_purifying');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'tharindu.monstera'), 'Happy to swap for a monstera cutting.', 'new', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:10:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Pothos vines from the garden',
       'Long pieces from the plant on my tree. Cut them into as many cuttings as you like.',
       'free', NULL, u.town_id, u.km_from_town, 'About 1 m each', 'Healthy, not rooted yet', 'medium', 'moderate', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '16:20:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'lahiru.wild' AND p.nickname = 'Tarzan';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'outdoor'), (@l, 'air_purifying');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'dilini.stripes'), NULL, 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '18:00:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Swiss cheese vine cutting',
       'One long vine with five leaves. It grows fast once it settles in.',
       'swap', 'a hoya', u.town_id, u.km_from_town, '35 cm long', 'Healthy, one aerial root', 'bright', 'moderate', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '20:30:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'farah.pots' AND p.nickname = 'Lacy';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'chathuri.hills'), 'No hoya here, but would you take a spider plant?', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '09:55:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Aloe vera pups (3)',
       'I potted these up when I moved the mother plant. Water them only when the soil is completely dry.',
       'either', 'a cactus, or free to a good home', u.town_id, u.km_from_town, '10 to 12 cm tall', 'Healthy, rooted', 'bright', 'low', p.photo, 1, 0, TIMESTAMP(CURDATE() - INTERVAL 11 DAY, '07:10:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'ishara.succulents' AND p.nickname = 'Spiky';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'succulents'), (@l, 'outdoor');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'lahiru.wild'), 'Do you think one would survive the rain in Ratnapura if I keep it under the roof?', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '17:30:00'));

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Peace lily division',
       'A third of my plant, with six leaves. Please keep it away from pets, as it is poisonous if they chew it.',
       'swap', 'a fern', u.town_id, u.km_from_town, '30 cm tall', 'Healthy, had one yellow leaf', 'low', 'high', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 13 DAY, '19:45:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'sanduni.leaves' AND p.nickname = 'Moonlight';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'flowering'), (@l, 'air_purifying');

INSERT INTO exchange_listings (user_id, plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition, light_level, water_need, photo, share_email, share_phone, created_at)
SELECT u.id, p.id, p.species_id, 'Golden pothos in a small pot',
       'Three rooted cuttings in one pot, so it already looks full.',
       'swap', 'anything that is easy to grow', u.town_id, u.km_from_town, '20 cm', 'Healthy, rooted', 'medium', 'moderate', p.photo, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 15 DAY, '18:50:00')
FROM plants p JOIN users u ON u.id = p.user_id WHERE u.username = 'dilini.stripes' AND p.nickname = 'Goldilocks';
SET @l = LAST_INSERT_ID();
INSERT INTO listing_categories (listing_id, category) VALUES (@l, 'indoor'), (@l, 'air_purifying');
INSERT INTO listing_interests (listing_id, user_id, message, status, responded_at, created_at) VALUES
    (@l, (SELECT id FROM users WHERE username = 'arjun.rooftop'), 'I can offer two tomato seedlings and an aloe pup.', 'seen', NULL, TIMESTAMP(CURDATE() - INTERVAL 12 DAY, '06:40:00'));

-- ── Likes ──
INSERT INTO plant_likes (plant_id, user_id) VALUES
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'sanduni.leaves' AND p.nickname = 'Ruby' LIMIT 1), (SELECT id FROM users WHERE username = 'tharindu.monstera')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'farah.pots' AND p.nickname = 'Lacy' LIMIT 1), (SELECT id FROM users WHERE username = 'tharindu.monstera')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'chathuri.hills' AND p.nickname = 'Climber' LIMIT 1), (SELECT id FROM users WHERE username = 'tharindu.monstera')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'chathuri.hills' AND p.nickname = 'Windows' LIMIT 1), (SELECT id FROM users WHERE username = 'tharindu.monstera')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'lahiru.wild' AND p.nickname = 'Tarzan' LIMIT 1), (SELECT id FROM users WHERE username = 'tharindu.monstera')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Goliath' LIMIT 1), (SELECT id FROM users WHERE username = 'sanduni.leaves')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Stardust' LIMIT 1), (SELECT id FROM users WHERE username = 'sanduni.leaves')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'farah.pots' AND p.nickname = 'Duchess' LIMIT 1), (SELECT id FROM users WHERE username = 'sanduni.leaves')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'chathuri.hills' AND p.nickname = 'Windows' LIMIT 1), (SELECT id FROM users WHERE username = 'sanduni.leaves')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'dilini.stripes' AND p.nickname = 'Goldilocks' LIMIT 1), (SELECT id FROM users WHERE username = 'sanduni.leaves')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Stardust' LIMIT 1), (SELECT id FROM users WHERE username = 'farah.pots')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Swish' LIMIT 1), (SELECT id FROM users WHERE username = 'farah.pots')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'sanduni.leaves' AND p.nickname = 'Ruby' LIMIT 1), (SELECT id FROM users WHERE username = 'farah.pots')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'ishara.succulents' AND p.nickname = 'Pebble' LIMIT 1), (SELECT id FROM users WHERE username = 'farah.pots')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'chathuri.hills' AND p.nickname = 'Ribbons' LIMIT 1), (SELECT id FROM users WHERE username = 'farah.pots')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'arjun.rooftop' AND p.nickname = 'Cherry' LIMIT 1), (SELECT id FROM users WHERE username = 'ishara.succulents')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'arjun.rooftop' AND p.nickname = 'Kumari' LIMIT 1), (SELECT id FROM users WHERE username = 'ishara.succulents')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'dilini.stripes' AND p.nickname = 'Tiger' LIMIT 1), (SELECT id FROM users WHERE username = 'ishara.succulents')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'sanduni.leaves' AND p.nickname = 'Ruby' LIMIT 1), (SELECT id FROM users WHERE username = 'ishara.succulents')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'ishara.succulents' AND p.nickname = 'Rosette' LIMIT 1), (SELECT id FROM users WHERE username = 'arjun.rooftop')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'ishara.succulents' AND p.nickname = 'Spiky' LIMIT 1), (SELECT id FROM users WHERE username = 'arjun.rooftop')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'dilini.stripes' AND p.nickname = 'Zebra' LIMIT 1), (SELECT id FROM users WHERE username = 'arjun.rooftop')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Goliath' LIMIT 1), (SELECT id FROM users WHERE username = 'arjun.rooftop')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Goliath' LIMIT 1), (SELECT id FROM users WHERE username = 'chathuri.hills')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Swish' LIMIT 1), (SELECT id FROM users WHERE username = 'chathuri.hills')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'lahiru.wild' AND p.nickname = 'Heartbeat' LIMIT 1), (SELECT id FROM users WHERE username = 'chathuri.hills')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'sanduni.leaves' AND p.nickname = 'Moonlight' LIMIT 1), (SELECT id FROM users WHERE username = 'chathuri.hills')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'farah.pots' AND p.nickname = 'Coin' LIMIT 1), (SELECT id FROM users WHERE username = 'chathuri.hills')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Goliath' LIMIT 1), (SELECT id FROM users WHERE username = 'lahiru.wild')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'chathuri.hills' AND p.nickname = 'Climber' LIMIT 1), (SELECT id FROM users WHERE username = 'lahiru.wild')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'arjun.rooftop' AND p.nickname = 'Cherry' LIMIT 1), (SELECT id FROM users WHERE username = 'lahiru.wild')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'farah.pots' AND p.nickname = 'Lacy' LIMIT 1), (SELECT id FROM users WHERE username = 'lahiru.wild')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'arjun.rooftop' AND p.nickname = 'The Guards' LIMIT 1), (SELECT id FROM users WHERE username = 'dilini.stripes')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'farah.pots' AND p.nickname = 'Duchess' LIMIT 1), (SELECT id FROM users WHERE username = 'dilini.stripes')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'ishara.succulents' AND p.nickname = 'Rosette' LIMIT 1), (SELECT id FROM users WHERE username = 'dilini.stripes')),
    ((SELECT p.id FROM plants p JOIN users o ON o.id = p.user_id WHERE o.username = 'tharindu.monstera' AND p.nickname = 'Stardust' LIMIT 1), (SELECT id FROM users WHERE username = 'dilini.stripes'));

COMMIT;
