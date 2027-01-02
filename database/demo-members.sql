-- Eight more demo members with 26 plants and real plant photos (CORE-02). Only ADDS rows; nothing existing is changed.
--
-- How to load: phpMyAdmin, open the database, Import, choose this file, Go. Load it once, after seed.sql (an older database
-- needs the files in migrations/ first). A second run stops at the first username and changes nothing.
--
-- These people are INVENTED for demonstrations: their addresses end in example.com and their phone numbers start with 000, so
-- nobody real can be contacted. They have no ratings, likes or listings. Their password is the demo password in seed.sql.
-- The photos are from Wikimedia Commons: photographers and licences are in includes/photo-credits.php, shown on about.php.
--
-- @u, @c1, @p … are MySQL variables. LAST_INSERT_ID() is the id of the row just added, so no id is written by hand and
-- the file works in any database, however many members it already has.

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- All or nothing: if one statement fails, none of the rows stay.
START TRANSACTION;


-- ── Sanduni Wickramasinghe, Galle ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('sanduni.leaves', 'Sanduni Wickramasinghe', 'sanduni.w@example.com', '+94 77 000 6101', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Shade-garden fan in Galle. I grow flowering plants on a covered veranda and write down everything they do.',
     (SELECT id FROM towns WHERE name = 'Galle'), 2, '2025-08-16 18:20:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Veranda', '2025-08-16 18:20:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Bedroom', '2025-08-16 18:20:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Anthurium andraeanum'), NULL, 'Ruby', 'mock/anthurium.jpg', '2025-08-20', 'thriving', '2025-08-20 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/anthurium.jpg', '2025-08-20 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Third flower of the season. The red is much deeper since I moved her out of the afternoon sun.', NULL, TIMESTAMP(CURDATE() - INTERVAL 24 DAY, '07:50:00')),
    (@p, 'care', 'fertilise', NULL, 'Half-strength orchid feed.', NULL, TIMESTAMP(CURDATE() - INTERVAL 13 DAY, '08:10:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '08:05:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 6, CURDATE() - INTERVAL 6 DAY, CURDATE()),
    (@p, 'fertilise', 30, CURDATE() - INTERVAL 13 DAY, CURDATE() + INTERVAL 17 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Spathiphyllum wallisii'), NULL, 'Moonlight', 'mock/peace-lily.jpg', '2025-10-04', 'stable', '2025-10-04 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/peace-lily.jpg', '2025-10-04 10:00:00'),
    (@p, 'note', NULL, 'stable', 'First white flower opened this evening.', NULL, TIMESTAMP(CURDATE() - INTERVAL 18 DAY, '20:15:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '07:30:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 4, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 2 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Aglaonema commutatum'), NULL, 'Silver', 'mock/aglaonema.jpg', '2026-01-11', 'thriving', '2026-01-11 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/aglaonema.jpg', '2026-01-11 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'So full now that I can no longer see the soil.', NULL, TIMESTAMP(CURDATE() - INTERVAL 33 DAY, '09:40:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '08:00:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 8, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 3 DAY);

-- ── Tharindu Bandara, Kandy ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('tharindu.monstera', 'Tharindu Bandara', 'tharindu.b@example.com', '+94 71 000 6202', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Kandy. If it has holes in its leaves, I want to grow it. Three monsteras so far, and one of them has taken over a wall.',
     (SELECT id FROM towns WHERE name = 'Kandy'), 4, '2025-02-09 20:05:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Garden wall', '2025-02-09 20:05:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Living room', '2025-02-09 20:05:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera deliciosa'), NULL, 'Goliath', 'mock/monstera-1.jpg', '2025-02-15', 'thriving', '2025-02-15 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO plant_photos (plant_id, path, created_at) VALUES
    (@p, 'mock/monstera-1.jpg', '2025-02-15 10:00:00'),
    (@p, 'mock/monstera-3.jpg', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '16:20:00'));
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/monstera-1.jpg', '2025-02-15 10:00:00'),
    (@p, 'milestone', NULL, 'thriving', 'Reached the top of the wall.', NULL, TIMESTAMP(CURDATE() - INTERVAL 210 DAY, '10:30:00')),
    (@p, 'photo', NULL, 'thriving', 'Close-up of the newest leaves. Nearly every one has splits.', 'mock/monstera-3.jpg', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '16:20:00')),
    (@p, 'care', 'prune', NULL, 'Cut back two stems that were growing into the gutter.', NULL, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '17:10:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 7, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 4 DAY),
    (@p, 'prune', 90, CURDATE() - INTERVAL 9 DAY, CURDATE() + INTERVAL 81 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera deliciosa'), NULL, 'Swish', 'mock/monstera-leaf.jpg', '2025-11-08', 'thriving', '2025-11-08 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/monstera-leaf.jpg', '2025-11-08 10:00:00'),
    (@p, 'photo', NULL, 'thriving', 'This leaf finished opening today. Two full rows of holes.', 'mock/monstera-leaf.jpg', TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '19:00:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:30:00')),
    (@p, 'care', 'rotate', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:40:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 7, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 3 DAY),
    (@p, 'rotate', 14, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 10 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera ''Thai Constellation'''), NULL, 'Stardust', 'mock/thai.jpg', '2026-05-23', 'stable', '2026-05-23 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/thai.jpg', '2026-05-23 10:00:00'),
    (@p, 'note', NULL, 'stable', 'One edge turned brown after I let it dry out too long. The new leaf looks fine.', NULL, TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '12:15:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '18:35:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 8, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 3 DAY);

-- ── Ishara Senanayake, Anuradhapura ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('ishara.succulents', 'Ishara Senanayake', 'ishara.s@example.com', NULL, '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Dry-zone gardener in Anuradhapura. Succulents suit the heat here, and they forgive me when I travel for work.',
     (SELECT id FROM towns WHERE name = 'Anuradhapura'), 6, '2025-06-01 07:40:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Gravel bed', '2025-06-01 07:40:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Steps', '2025-06-01 07:40:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Echeveria elegans'), NULL, 'Rosette', 'mock/echeveria-1.jpg', '2025-06-07', 'thriving', '2025-06-07 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/echeveria-1.jpg', '2025-06-07 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Counted eleven offsets around the mother plant.', NULL, TIMESTAMP(CURDATE() - INTERVAL 52 DAY, '06:50:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 11 DAY, '06:40:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 14, CURDATE() - INTERVAL 11 DAY, CURDATE() + INTERVAL 3 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Echeveria elegans'), NULL, 'Pebble', 'mock/echeveria-2.jpg', '2025-09-14', 'stable', '2025-09-14 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/echeveria-2.jpg', '2025-09-14 10:00:00'),
    (@p, 'milestone', NULL, 'stable', 'First flower stalk, pink with a darker tip.', NULL, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '17:20:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '06:45:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 12, CURDATE() - INTERVAL 8 DAY, CURDATE() + INTERVAL 4 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Aloe vera'), NULL, 'Spiky', 'mock/aloe-1.jpg', '2026-02-02', 'thriving', '2026-02-02 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/aloe-1.jpg', '2026-02-02 10:00:00'),
    (@p, 'care', 'repot', NULL, 'Moved into a clay pot, because the plastic one stayed wet.', NULL, TIMESTAMP(CURDATE() - INTERVAL 64 DAY, '09:10:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '06:45:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 16, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 6 DAY);

-- ── Farah Nazeer, Colombo ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('farah.pots', 'Farah Nazeer', 'farah.n@example.com', '+94 76 000 6303', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Small Colombo apartment, one good window, too many pots. I like small plants with interesting leaves.',
     (SELECT id FROM towns WHERE name = 'Colombo'), 3, '2025-10-19 21:30:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'By the window', '2025-10-19 21:30:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Work desk', '2025-10-19 21:30:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Pilea peperomioides'), NULL, 'Coin', 'mock/pilea-1.jpg', '2025-10-25', 'stable', '2025-10-25 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/pilea-1.jpg', '2025-10-25 10:00:00'),
    (@p, 'note', NULL, 'stable', 'Leaning towards the light again, so I turn the pot every week now.', NULL, TIMESTAMP(CURDATE() - INTERVAL 35 DAY, '08:20:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:00:00')),
    (@p, 'care', 'rotate', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:05:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 6, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 3 DAY),
    (@p, 'rotate', 7, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 4 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Pilea peperomioides'), NULL, 'Button', 'mock/pilea-2.jpg', '2026-03-08', 'needs_attention', '2026-03-08 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/pilea-2.jpg', '2026-03-08 10:00:00'),
    (@p, 'note', NULL, 'needs_attention', 'A few lower leaves are drooping and dull. I think I watered too soon after the last time.', NULL, TIMESTAMP(CURDATE() - INTERVAL 16 DAY, '10:45:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 9, CURDATE() - INTERVAL 8 DAY, CURDATE() + INTERVAL 1 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Epipremnum aureum'), NULL, 'Duchess', 'mock/marble-queen.jpg', '2026-01-30', 'thriving', '2026-01-30 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/marble-queen.jpg', '2026-01-30 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'The newest leaf is almost completely white.', NULL, TIMESTAMP(CURDATE() - INTERVAL 22 DAY, '17:45:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '08:10:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 7, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 3 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera adansonii'), NULL, 'Lacy', 'mock/adansonii-1.jpg', '2026-06-13', 'thriving', '2026-06-13 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/adansonii-1.jpg', '2026-06-13 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'The vines now hang over the edge of the pot on both sides.', NULL, TIMESTAMP(CURDATE() - INTERVAL 14 DAY, '19:20:00')),
    (@p, 'care', 'mist', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '08:15:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 6, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 4 DAY),
    (@p, 'mist', 5, CURDATE() - INTERVAL 5 DAY, CURDATE());

-- ── Arjun Sivakumar, Jaffna ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('arjun.rooftop', 'Arjun Sivakumar', 'arjun.s@example.com', '+94 75 000 6404', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Rooftop grower in Jaffna. Tomatoes for the kitchen, aloe for sunburn, snake plants because nothing kills them.',
     (SELECT id FROM towns WHERE name = 'Jaffna'), 1, '2025-04-27 06:55:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Rooftop', '2025-04-27 06:55:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Front door', '2025-04-27 06:55:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Solanum lycopersicum'), NULL, 'Cherry', 'mock/tomato.jpg', '2026-10-03', 'thriving', '2026-10-03 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/tomato.jpg', '2026-10-03 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'First green tomatoes on the lower branch.', NULL, TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '06:30:00')),
    (@p, 'milestone', NULL, 'thriving', 'The first ones are turning orange!', NULL, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '06:35:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '06:20:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 2, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 1 DAY),
    (@p, 'fertilise', 14, CURDATE() - INTERVAL 9 DAY, CURDATE() + INTERVAL 5 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Aloe vera'), NULL, 'Kumari', 'mock/aloe-2.jpg', '2025-05-03', 'stable', '2025-05-03 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/aloe-2.jpg', '2025-05-03 10:00:00'),
    (@p, 'note', NULL, 'stable', 'Some tips dried out in the strong wind. Moved the pot next to the railing.', NULL, TIMESTAMP(CURDATE() - INTERVAL 75 DAY, '17:00:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 12 DAY, '06:30:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 18, CURDATE() - INTERVAL 12 DAY, CURDATE() + INTERVAL 6 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Dracaena trifasciata'), NULL, 'The Guards', 'mock/snake-1.jpg', '2025-12-06', 'thriving', '2025-12-06 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/snake-1.jpg', '2025-12-06 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Lined the pots up beside the front door. They look like they are on duty.', NULL, TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '08:30:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '06:25:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 15, CURDATE() - INTERVAL 7 DAY, CURDATE() + INTERVAL 8 DAY);

-- ── Chathuri Ekanayake, Nuwara Eliya ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('chathuri.hills', 'Chathuri Ekanayake', 'chathuri.e@example.com', NULL, '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Growing in the cool air of Nuwara Eliya with a small greenhouse for the plants that want it warmer.',
     (SELECT id FROM towns WHERE name = 'Nuwara Eliya'), 5, '2024-12-29 10:15:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Greenhouse', '2024-12-29 10:15:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Garden path', '2024-12-29 10:15:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera deliciosa'), NULL, 'Climber', 'mock/monstera-2.jpg', '2025-01-04', 'thriving', '2025-01-04 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/monstera-2.jpg', '2025-01-04 10:00:00'),
    (@p, 'milestone', NULL, 'thriving', 'Two years of climbing, and the greenhouse wall is nearly covered.', NULL, TIMESTAMP(CURDATE() - INTERVAL 120 DAY, '11:00:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '07:45:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 8, CURDATE() - INTERVAL 6 DAY, CURDATE() + INTERVAL 2 DAY),
    (@p, 'fertilise', 45, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 25 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Monstera adansonii'), NULL, 'Windows', 'mock/adansonii-2.jpg', '2025-07-19', 'thriving', '2025-07-19 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/adansonii-2.jpg', '2025-07-19 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'It likes the greenhouse. New leaves come out larger than the old ones.', NULL, TIMESTAMP(CURDATE() - INTERVAL 44 DAY, '14:30:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '07:50:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 7, CURDATE() - INTERVAL 6 DAY, CURDATE() + INTERVAL 1 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, NULL, 'Chlorophytum comosum', 'Ribbons', 'mock/spider-plant.jpg', '2025-09-28', 'thriving', '2025-09-28 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/spider-plant.jpg', '2025-09-28 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Spread along the whole path edge. I should divide it soon.', NULL, TIMESTAMP(CURDATE() - INTERVAL 37 DAY, '09:15:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '07:40:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 10, CURDATE() - INTERVAL 9 DAY, CURDATE() + INTERVAL 1 DAY);

-- ── Lahiru Dissanayake, Ratnapura ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('lahiru.wild', 'Lahiru Dissanayake', 'lahiru.d@example.com', '+94 70 000 6505', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Ratnapura, next to the rainforest. I let my plants climb real trees and only step in when they need help.',
     (SELECT id FROM towns WHERE name = 'Ratnapura'), 8, '2025-07-05 17:50:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Under the trees', '2025-07-05 17:50:00');
SET @c1 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Philodendron hederaceum'), NULL, 'Heartbeat', 'mock/philodendron.jpg', '2025-07-12', 'thriving', '2025-07-12 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/philodendron.jpg', '2025-07-12 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Holding on to the bark by itself now. I removed the string.', NULL, TIMESTAMP(CURDATE() - INTERVAL 48 DAY, '16:10:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 9, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 4 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Epipremnum aureum'), NULL, 'Tarzan', 'mock/pothos.jpg', '2025-08-02', 'stable', '2025-08-02 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/pothos.jpg', '2025-08-02 10:00:00'),
    (@p, 'milestone', NULL, 'thriving', 'Climbed up to the second branch. The leaves get bigger the higher it goes.', NULL, TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '15:30:00')),
    (@p, 'note', NULL, 'stable', 'One old leaf turned yellow. Just age, the rest is healthy.', NULL, TIMESTAMP(CURDATE() - INTERVAL 12 DAY, '16:45:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'prune', 60, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 40 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Ficus lyrata'), NULL, 'Fiddler', 'mock/fiddle-leaf.jpg', '2026-04-11', 'thriving', '2026-04-11 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/fiddle-leaf.jpg', '2026-04-11 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'Fresh light-green leaves on almost every branch after the rain.', NULL, TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '07:20:00')),
    (@p, 'care', 'fertilise', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '16:50:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'fertilise', 40, CURDATE() - INTERVAL 8 DAY, CURDATE() + INTERVAL 32 DAY);

-- ── Dilini Fonseka, Negombo ──
INSERT INTO users (username, full_name, email, phone, password_hash, bio, town_id, km_from_town, created_at) VALUES
    ('dilini.stripes', 'Dilini Fonseka', 'dilini.f@example.com', '+94 78 000 6606', '$2y$10$FIlv17gVIH19XBZkjeJYmer3AvLRWHyqyPR5/Eifw8Geaf9sMPePG',
     'Snake plant collector in Negombo. People say they all look the same. They do not!',
     (SELECT id FROM towns WHERE name = 'Negombo'), 2, '2025-03-22 19:10:00');
SET @u = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Snake plants', '2025-03-22 19:10:00');
SET @c1 = LAST_INSERT_ID();
INSERT INTO collections (user_id, name, created_at) VALUES (@u, 'Kitchen', '2025-03-22 19:10:00');
SET @c2 = LAST_INSERT_ID();

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Dracaena trifasciata'), NULL, 'Tiger', 'mock/snake-2.jpg', '2025-03-29', 'thriving', '2025-03-29 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/snake-2.jpg', '2025-03-29 10:00:00'),
    (@p, 'milestone', NULL, 'thriving', 'Planted in the ground last year, and now it fills the whole corner.', NULL, TIMESTAMP(CURDATE() - INTERVAL 90 DAY, '17:40:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 13 DAY, '17:30:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 20, CURDATE() - INTERVAL 13 DAY, CURDATE() + INTERVAL 7 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Dracaena trifasciata'), NULL, 'Zebra', 'mock/snake-3.jpg', '2025-11-15', 'thriving', '2025-11-15 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/snake-3.jpg', '2025-11-15 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'The dark bands are very clear on the new leaves.', NULL, TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '12:30:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '17:35:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 14, CURDATE() - INTERVAL 6 DAY, CURDATE() + INTERVAL 8 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c1, (SELECT id FROM plant_species WHERE scientific_name = 'Dracaena trifasciata'), NULL, 'Sunny', 'mock/snake-4.jpg', '2026-02-21', 'stable', '2026-02-21 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/snake-4.jpg', '2026-02-21 10:00:00'),
    (@p, 'note', NULL, 'stable', 'Gets more sun than the others, and the yellow edges are wider. Watching that it does not burn.', NULL, TIMESTAMP(CURDATE() - INTERVAL 41 DAY, '16:00:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 14, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 4 DAY);

INSERT INTO plants (user_id, collection_id, species_id, custom_species, nickname, photo, acquired_on, health_status, created_at) VALUES
    (@u, @c2, (SELECT id FROM plant_species WHERE scientific_name = 'Epipremnum aureum'), NULL, 'Goldilocks', 'mock/pothos-pot.jpg', '2026-05-09', 'thriving', '2026-05-09 10:00:00');
SET @p = LAST_INSERT_ID();
INSERT INTO health_logs (plant_id, type, care_task, status, note, photo, logged_at) VALUES
    (@p, 'milestone', NULL, 'stable', 'Added to garden.', 'mock/pothos-pot.jpg', '2026-05-09 10:00:00'),
    (@p, 'note', NULL, 'thriving', 'One vine has reached the window frame.', NULL, TIMESTAMP(CURDATE() - INTERVAL 17 DAY, '19:30:00')),
    (@p, 'care', 'water', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '07:15:00'));
INSERT INTO care_reminders (plant_id, task, interval_days, last_done, next_due) VALUES
    (@p, 'water', 7, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 4 DAY);

COMMIT;

-- To remove these members again, with their plants, stories and reminders:
-- DELETE FROM users WHERE username IN ('sanduni.leaves', 'tharindu.monstera', 'ishara.succulents', 'farah.pots', 'arjun.rooftop', 'chathuri.hills', 'lahiru.wild', 'dilini.stripes');
