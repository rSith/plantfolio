<?php
// robots.txt: tells search engines where not to look and where the sitemap is (CMIS 3124 lesson 11.07). A PHP file
// because the sitemap's full address depends on base_url; public/.htaccess answers /robots.txt with it. Search engines
// read robots.txt only at the top of a domain, so it has an effect on a hosted copy, not on localhost/plantfolio.
// It is a request to polite robots, not protection: private pages are protected by require_login().

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: text/plain; charset=utf-8');

$private = ['dashboard.php', 'garden.php', 'plant-form.php', 'identify.php', 'health-check.php', 'listing-form.php',
            'my-exchanges.php', 'messages.php', 'settings.php', 'logout.php', 'api/', 'uploads/scans/'];
$folder  = rtrim((string) parse_url(url(), PHP_URL_PATH), '/');

echo "User-agent: *\n";
foreach ($private as $path) {
    echo 'Disallow: ' . $folder . '/' . $path . "\n";
}
echo "\nSitemap: " . url('sitemap.xml') . "\n";
