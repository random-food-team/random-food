<?php
declare(strict_types=1);

require_once __DIR__ . '/models/FoodModel.php';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = (string)($_SERVER['HTTP_HOST'] ?? 'randomfood.freepage.cc');
$baseUrl = $protocol . '://' . $host;

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";

$urls = [
    '/' => '1.0',
    '/explore' => '0.9',
    '/random' => '0.8',
];

foreach ($urls as $path => $priority) {
    echo '  <url><loc>' . htmlspecialchars($baseUrl . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8')
        . '</loc><changefreq>weekly</changefreq><priority>' . $priority . '</priority></url>', "\n";
}

try {
    $meals = (new FoodModel())->meals();
    foreach ($meals as $meal) {
        $loc = $baseUrl . '/detail?id=' . rawurlencode((string)$meal['id']);
        echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>', "\n";
    }
} catch (Throwable $error) {
    error_log($error->getMessage());
}

echo '</urlset>';
