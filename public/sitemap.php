<?php
// Sitemap: every page a search engine may show, from the database (CMIS 3124 lesson 11.07). Answered as /sitemap.xml by
// public/.htaccess. Only public things: open listings, public plants and members who have something public to see.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

$pages = [];
foreach (['', 'community.php', 'community.php?tab=plants', 'community.php?tab=people', 'about.php', 'privacy.php', 'terms.php'] as $path) {
    $pages[] = ['path' => $path, 'changed' => null];
}
foreach (db()->query("SELECT id, created_at FROM exchange_listings WHERE status = 'open' ORDER BY id")->fetchAll() as $row) {
    $pages[] = ['path' => 'listing.php?id=' . $row['id'], 'changed' => $row['created_at']];
}
$plants = db()->query(
    'SELECT p.id, COALESCE((SELECT MAX(h.logged_at) FROM health_logs h WHERE h.plant_id = p.id), p.created_at) AS changed
     FROM plants p WHERE p.is_public = 1 ORDER BY p.id'
);
foreach ($plants->fetchAll() as $row) {
    $pages[] = ['path' => 'plant.php?id=' . $row['id'], 'changed' => $row['changed']];
}
$members = db()->query(
    "SELECT u.username FROM users u
     WHERE EXISTS (SELECT 1 FROM plants p WHERE p.user_id = u.id AND p.is_public = 1)
        OR EXISTS (SELECT 1 FROM exchange_listings l WHERE l.user_id = u.id AND l.status = 'open')
     ORDER BY u.id"
);
foreach ($members->fetchAll() as $row) {
    $pages[] = ['path' => 'user.php?u=' . urlencode($row['username']), 'changed' => null];
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($pages as $page): ?>
  <url>
    <loc><?= e(url($page['path'])) ?></loc>
<?php if ($page['changed'] !== null): ?>
    <lastmod><?= e(substr($page['changed'], 0, 10)) ?></lastmod>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
