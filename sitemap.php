<?php
/**
 * Génération automatique du sitemap XML
 * Support: +243976704762
 */

require_once 'config/database.php';

header('Content-Type: application/xml');

$db = Database::getInstance()->getConnection();

// Récupérer tous les événements publiés
$sql = "SELECT id_evenement, titre, slug, date_modification FROM evenements WHERE status = 'published'";
$stmt = $db->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll();

$xml = '<?xml version="1.0" encoding="UTF-8"?>';
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

// Page d'accueil
$xml .= '
<url>
    <loc>https://' . $_SERVER['HTTP_HOST'] . '/velocepass/</loc>
    <lastmod>' . date('Y-m-d') . '</lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
</url>';

// Événements
foreach ($events as $event) {
    $xml .= '
<url>
    <loc>https://' . $_SERVER['HTTP_HOST'] . '/velocepass/evenement.php?id=' . $event['id_evenement'] . '</loc>
    <lastmod>' . date('Y-m-d', strtotime($event['date_modification'])) . '</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
</url>';
}

$xml .= '</urlset>';

echo $xml;