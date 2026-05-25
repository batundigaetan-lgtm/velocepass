<?php
/**
 * API Analytics - Statistiques temps réel
 * Support technique: +243976704762
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once 'config/database.php';
session_start();

// Vérifier authentification
if (!isset($_SESSION['organisateur_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé', 'support' => '+243976704762']);
    exit;
}

$organisateur_id = $_SESSION['organisateur_id'];
$db = Database::getInstance()->getConnection();
$redis = Database::getInstance()->getCache();

$action = $_GET['action'] ?? 'dashboard';

switch($action) {
    case 'dashboard':
        getDashboardStats($db, $organisateur_id, $redis);
        break;
    case 'realtime':
        getRealtimeStats($db, $organisateur_id, $redis);
        break;
    case 'export':
        exportData($db, $organisateur_id);
        break;
    case 'heatmap':
        getHeatmapData($db, $organisateur_id);
        break;
    default:
        echo json_encode(['error' => 'Action invalide', 'support' => '+243976704762']);
}

function getDashboardStats($db, $organisateur_id, $redis) {
    // Statistiques mises en cache
    $cache_key = "dashboard_stats_{$organisateur_id}";
    
    if ($redis && $cached = $redis->get($cache_key)) {
        echo $cached;
        return;
    }
    
    // Ventes totales
    $sql = "SELECT 
                COUNT(DISTINCT t.id_ticket) as total_ventes,
                SUM(t.montant_paye) as chiffre_affaires,
                COUNT(DISTINCT CASE WHEN t.statut_utilisation = 1 THEN t.id_ticket END) as entrees,
                COUNT(DISTINCT t.email_acheteur) as clients_uniques
            FROM tickets t
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ? AND t.statut_paiement = 'paid'";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id]);
    $stats = $stmt->fetch();
    
    // Ventes par jour (30 derniers jours)
    $sql = "SELECT 
                DATE(t.date_achat) as jour,
                COUNT(*) as ventes,
                SUM(t.montant_paye) as revenus
            FROM tickets t
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ? 
                AND t.date_achat >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND t.statut_paiement = 'paid'
            GROUP BY DATE(t.date_achat)
            ORDER BY jour DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id]);
    $ventes_journalieres = $stmt->fetchAll();
    
    // Top événements
    $sql = "SELECT 
                e.titre,
                e.id_evenement,
                COUNT(t.id_ticket) as billets_vendus,
                SUM(t.montant_paye) as revenus,
                e.capacite_totale
            FROM evenements e
            LEFT JOIN categories_billets cb ON e.id_evenement = cb.id_evenement
            LEFT JOIN tickets t ON cb.id_categorie = t.id_categorie AND t.statut_paiement = 'paid'
            WHERE e.id_organisateur = ?
            GROUP BY e.id_evenement
            ORDER BY revenus DESC
            LIMIT 5";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id]);
    $top_events = $stmt->fetchAll();
    
    $result = [
        'success' => true,
        'stats' => $stats,
        'ventes_journalieres' => $ventes_journalieres,
        'top_events' => $top_events,
        'last_update' => date('Y-m-d H:i:s'),
        'support' => '+243976704762'
    ];
    
    $json = json_encode($result);
    
    if ($redis) {
        $redis->setex($cache_key, 300, $json); // Cache 5 minutes
    }
    
    echo $json;
}

function getRealtimeStats($db, $organisateur_id, $redis) {
    // Statistiques temps réel (moins de cache)
    $sql = "SELECT 
                COUNT(*) as scans_aujourdhui,
                COUNT(CASE WHEN statut_utilisation = 1 THEN 1 END) as entrees_aujourdhui
            FROM tickets t
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ? 
                AND DATE(t.date_scan) = CURDATE()";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id]);
    $today = $stmt->fetch();
    
    // Derniers scans (10 derniers)
    $sql = "SELECT 
                t.code_unique,
                t.nom_acheteur,
                t.date_scan,
                cb.nom_categorie,
                e.titre as event_titre
            FROM tickets t
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ? 
                AND t.date_scan IS NOT NULL
            ORDER BY t.date_scan DESC
            LIMIT 10";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id]);
    $derniers_scans = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'scans_aujourdhui' => $today['scans_aujourdhui'] ?? 0,
        'entrees_aujourdhui' => $today['entrees_aujourdhui'] ?? 0,
        'derniers_scans' => $derniers_scans,
        'timestamp' => time(),
        'support' => '+243976704762'
    ]);
}

function exportData($db, $organisateur_id) {
    $format = $_GET['format'] ?? 'csv';
    $event_id = $_GET['event_id'] ?? null;
    
    $sql = "SELECT 
                t.code_unique,
                t.nom_acheteur,
                t.email_acheteur,
                t.telephone_acheteur,
                t.date_achat,
                t.date_scan,
                t.statut_utilisation,
                t.montant_paye,
                cb.nom_categorie,
                e.titre as event_titre,
                e.date_evenement
            FROM tickets t
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ?";
    
    $params = [$organisateur_id];
    
    if ($event_id) {
        $sql .= " AND e.id_evenement = ?";
        $params[] = $event_id;
    }
    
    $sql .= " ORDER BY t.date_achat DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="export_velocepass_' . date('Ymd_His') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Code', 'Acheteur', 'Email', 'Téléphone', 'Date achat', 'Date scan', 'Statut', 'Montant', 'Catégorie', 'Événement', 'Date événement']);
        
        foreach ($data as $row) {
            fputcsv($output, [
                $row['code_unique'],
                $row['nom_acheteur'],
                $row['email_acheteur'],
                $row['telephone_acheteur'],
                $row['date_achat'],
                $row['date_scan'],
                $row['statut_utilisation'] ? 'Utilisé' : 'Valide',
                $row['montant_paye'] . ' €',
                $row['nom_categorie'],
                $row['event_titre'],
                $row['date_evenement']
            ]);
        }
        fclose($output);
    } elseif ($format === 'json') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $data, 'support' => '+243976704762']);
    }
}

function getHeatmapData($db, $organisateur_id) {
    $event_id = $_GET['event_id'] ?? null;
    
    if (!$event_id) {
        echo json_encode(['error' => 'Event ID required', 'support' => '+243976704762']);
        return;
    }
    
    $sql = "SELECT 
                ss.location_data,
                ss.date_scan,
                COUNT(*) as scan_count
            FROM sessions_scan ss
            JOIN tickets t ON ss.id_ticket = t.id_ticket
            JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE e.id_organisateur = ? AND e.id_evenement = ?
            AND ss.location_data IS NOT NULL
            GROUP BY ss.location_data
            ORDER BY scan_count DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$organisateur_id, $event_id]);
    $data = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'heatmap' => $data,
        'support' => '+243976704762'
    ]);
}