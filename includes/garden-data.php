<?php
// A member's garden read from the database: plants, collections, reminders, species, likes (CORE-14, CORE-15, CORE-24).
// Each function is one prepared statement returning rows shaped exactly like the stage F mock arrays (same keys, the
// joined columns included), so the pages that read those arrays did not have to change. mock-data.php fills the old
// array names from these functions; later each page will call them itself and mock-data.php goes.

require_once __DIR__ . '/db.php';

/**
 * The member's own plants, private ones included, in the shape of $mock_plants:
 * every plants column, plus scientific_name and common_name (plant_species; a typed custom_species stands in for
 * common_name), collection_name (collections), the soonest reminder's task, interval_days and next_due
 * (care_reminders), and last_logged_at, the newest story entry (or the day the plant was added).
 */
function garden_plants(int $user_id): array
{
    // ROW_NUMBER() numbers each plant's reminders from the soonest; rn = 1 keeps one per plant (MariaDB 10.2+).
    $stmt = db()->prepare(
        'SELECT p.id, p.user_id, p.collection_id, p.species_id, p.custom_species, p.nickname, p.photo, p.acquired_on,
                p.health_status, p.is_public, p.created_at,
                s.scientific_name, COALESCE(s.common_name, p.custom_species) AS common_name,
                c.name AS collection_name,
                r.task, r.interval_days, r.next_due,
                COALESCE((SELECT MAX(h.logged_at) FROM health_logs h WHERE h.plant_id = p.id), p.created_at) AS last_logged_at
         FROM plants p
         LEFT JOIN plant_species s ON s.id = p.species_id
         LEFT JOIN collections c   ON c.id = p.collection_id
         LEFT JOIN (SELECT plant_id, task, interval_days, next_due,
                           ROW_NUMBER() OVER (PARTITION BY plant_id ORDER BY next_due, id) AS rn
                    FROM care_reminders) r ON r.plant_id = p.id AND r.rn = 1
         WHERE p.user_id = :user_id
         ORDER BY p.created_at, p.id'
    );
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * Other members' PUBLIC plants, in the shape of $mock_community_plants (no reminders: those are the owner's business).
 * $user_id is the viewer, whose own plants are in garden_plants() instead; null for a visitor, who sees every public
 * plant. A private plant is never returned to anyone but its owner (security rules, CLAUDE.md).
 */
function other_public_plants(?int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.user_id, p.collection_id, p.species_id, p.custom_species, p.nickname, p.photo, p.acquired_on,
                p.health_status, p.is_public, p.created_at,
                s.scientific_name, COALESCE(s.common_name, p.custom_species) AS common_name,
                c.name AS collection_name,
                COALESCE((SELECT MAX(h.logged_at) FROM health_logs h WHERE h.plant_id = p.id), p.created_at) AS last_logged_at
         FROM plants p
         LEFT JOIN plant_species s ON s.id = p.species_id
         LEFT JOIN collections c   ON c.id = p.collection_id
         WHERE p.is_public = 1 AND (:user_id IS NULL OR p.user_id <> :user_id2)
         ORDER BY p.created_at, p.id'
    );
    $stmt->execute(['user_id' => $user_id, 'user_id2' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * The member's collections in the shape of $mock_collections: every column, plus plant_count and cover_photos (up to
 * three photos, most liked plant first) for the member's own pages, and public_plant_count and public_cover_photos
 * for their Public Profile, which must not count or show private plants.
 */
function garden_collections(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.user_id, c.name, c.is_public, c.created_at,
                COUNT(p.id) AS plant_count,
                COALESCE(SUM(p.is_public), 0) AS public_plant_count,
                GROUP_CONCAT(p.photo ORDER BY (SELECT COUNT(*) FROM plant_likes l WHERE l.plant_id = p.id) DESC, p.id SEPARATOR "\n") AS photos,
                GROUP_CONCAT(IF(p.is_public = 1, p.photo, NULL) ORDER BY (SELECT COUNT(*) FROM plant_likes l WHERE l.plant_id = p.id) DESC, p.id SEPARATOR "\n") AS public_photos
         FROM collections c
         LEFT JOIN plants p ON p.collection_id = c.id
         WHERE c.user_id = :user_id
         GROUP BY c.id
         ORDER BY c.created_at, c.id'
    );
    $stmt->execute(['user_id' => $user_id]);

    $collections = [];
    foreach ($stmt->fetchAll() as $row) {
        // GROUP_CONCAT gives one text with a line break between photos (or NULL): split it, keep the first three
        $row['cover_photos']        = array_slice(array_filter(explode("\n", (string) $row['photos'])), 0, 3);
        $row['public_cover_photos'] = array_slice(array_filter(explode("\n", (string) $row['public_photos'])), 0, 3);
        $row['plant_count']         = (int) $row['plant_count'];
        $row['public_plant_count']  = (int) $row['public_plant_count'];
        unset($row['photos'], $row['public_photos']);
        $collections[] = $row;
    }
    return $collections;
}

/** Every reminder of the member's plants, soonest first, in the shape of $mock_plant_reminders (every column). */
function garden_reminders(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT r.id, r.plant_id, r.task, r.remind_time, r.repeat_type, r.repeat_days, r.interval_days, r.last_done, r.next_due
         FROM care_reminders r
         JOIN plants p ON p.id = r.plant_id
         WHERE p.user_id = :user_id
         ORDER BY r.next_due, r.remind_time, r.id'
    );
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * Today's care: the member's reminders due today or overdue, in the shape of $mock_reminders: the reminder, plus the
 * plant's nickname and photo and the species' common name. CURDATE() agrees with PHP's today (db.php sets the zone).
 */
function due_reminders(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT r.id, r.plant_id, r.task, r.remind_time, r.repeat_type, r.repeat_days, r.interval_days, r.last_done, r.next_due,
                p.nickname, p.photo, COALESCE(s.common_name, p.custom_species) AS common_name
         FROM care_reminders r
         JOIN plants p ON p.id = r.plant_id
         LEFT JOIN plant_species s ON s.id = p.species_id
         WHERE p.user_id = :user_id AND r.next_due <= CURDATE()
         ORDER BY r.next_due, p.nickname'
    );
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}

/** Every species, keyed by id, in the shape of $mock_species (so a plant finds its row with $species[$species_id]). */
function species_list(): array
{
    $rows = db()->query(
        'SELECT id, common_name, scientific_name, photo, light, water, humidity, pet_safe,
                water_interval_days, fertilise_interval_days, notes
         FROM plant_species ORDER BY id'
    )->fetchAll();
    return array_column($rows, null, 'id');
}

/** Likes per plant, as plant id => count, in the shape of $mock_like_counts. Plants without likes are left out. */
function like_counts(): array
{
    return db()->query('SELECT plant_id, COUNT(*) AS likes FROM plant_likes GROUP BY plant_id')
               ->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Every member as other people see them, keyed by id, in the shape of $mock_users: public columns only (never email or
 * phone), the town as location, and plant_count and collection_count of PUBLIC plants and collections only, because
 * these numbers are shown to other people. (Swaps and ratings join in Phase 4, with the exchange.)
 */
function public_members(): array
{
    $rows = db()->query(
        'SELECT u.id, u.username, u.full_name, u.avatar, u.bio, t.name AS location, u.created_at,
                (SELECT COUNT(*) FROM plants p WHERE p.user_id = u.id AND p.is_public = 1)      AS plant_count,
                (SELECT COUNT(*) FROM collections c WHERE c.user_id = u.id AND c.is_public = 1) AS collection_count
         FROM users u LEFT JOIN towns t ON t.id = u.town_id
         ORDER BY u.id'
    )->fetchAll();
    return array_column($rows, null, 'id');
}

// ── Collections: saving (CORE-13) ────────────────────────────────────────────
// Every statement carries "AND user_id = :user_id": that is the ownership check. A hand-made request with another
// member's collection or plant id changes nothing, because no row matches.

/**
 * Move some of the member's plants into one of their collections. Only plants that are theirs and in no collection
 * yet move. Returns how many moved. Placeholders are built one per id (:p0, :p1 …): a list cannot be one parameter.
 */
function move_plants_into_collection(int $user_id, int $collection_id, array $plant_ids): int
{
    if (!$plant_ids) {
        return 0;
    }
    $params = ['collection_id' => $collection_id, 'user_id' => $user_id];
    $marks  = [];
    foreach (array_values($plant_ids) as $index => $plant_id) {
        $marks[]              = ':p' . $index;
        $params['p' . $index] = (int) $plant_id;
    }
    $stmt = db()->prepare(
        'UPDATE plants SET collection_id = :collection_id
         WHERE id IN (' . implode(', ', $marks) . ') AND user_id = :user_id AND collection_id IS NULL'
    );
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Create a collection and move the chosen plants into it, in one transaction: both happen, or neither.
 * Returns the new id. A name the member already uses throws PDOException 23000 (UNIQUE (user_id, name)).
 */
function create_collection(int $user_id, string $name, bool $is_public, array $plant_ids): int
{
    db()->beginTransaction();
    try {
        $stmt = db()->prepare('INSERT INTO collections (user_id, name, is_public) VALUES (:user_id, :name, :is_public)');
        $stmt->execute(['user_id' => $user_id, 'name' => $name, 'is_public' => $is_public ? 1 : 0]);
        $collection_id = (int) db()->lastInsertId();
        move_plants_into_collection($user_id, $collection_id, $plant_ids);
        db()->commit();
        return $collection_id;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/** Delete one of the member's collections. Its plants stay, with no collection (plants.collection_id ON DELETE SET NULL). */
function delete_collection(int $user_id, int $collection_id): bool
{
    $stmt = db()->prepare('DELETE FROM collections WHERE id = :id AND user_id = :user_id');
    $stmt->execute(['id' => $collection_id, 'user_id' => $user_id]);
    return $stmt->rowCount() === 1;
}

/** How many plants and collections the member has, private ones included: their own pages show these totals. */
function garden_counts(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT (SELECT COUNT(*) FROM plants WHERE user_id = :user_id) AS plant_count,
                (SELECT COUNT(*) FROM collections WHERE user_id = :user_id2) AS collection_count'
    );
    $stmt->execute(['user_id' => $user_id, 'user_id2' => $user_id]);
    return $stmt->fetch();
}
