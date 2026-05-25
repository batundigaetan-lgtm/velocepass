<?php
/**
 * API de validation des QR Codes avec Supabase
 * Support technique: +243976704762
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once 'config/supabase.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée', 'support' => '+243976704762']);
    exit;
}

// Récupérer et nettoyer le code
$code = isset($_POST['code']) ? trim($_POST['code']) : '';

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Code QR invalide', 'support' => '+243976704762']);
    exit;
}

try {
    // Chercher le ticket dans Supabase
    $tickets = $supabase->get('tickets', ['code_unique' => $code], 1);
    
    // Cas 1: Billet inexistant
    if (!$tickets || empty($tickets)) {
        echo json_encode([
            'success' => false,
            'message' => '❌ Billet Invalide / Faux',
            'code' => 'INVALID',
            'support' => '+243976704762'
        ]);
        exit;
    }
    
    $ticket = $tickets[0];
    
    // Cas 2: Billet déjà utilisé
    if ($ticket['statut_utilisation'] == 1) {
        $date_scan = date('d/m/Y H:i:s', strtotime($ticket['date_scan']));
        echo json_encode([
            'success' => false,
            'message' => "⚠️ ALERTE : Billet déjà scanné le {$date_scan}",
            'code' => 'ALREADY_USED',
            'scan_date' => $date_scan,
            'support' => '+243976704762'
        ]);
        exit;
    }
    
    // Cas 3: Billet valide - Mise à jour
    $update = $supabase->update('tickets', [
        'statut_utilisation' => 1,
        'date_scan' => date('Y-m-d H:i:s')
    ], ['id_ticket' => $ticket['id_ticket']]);
    
    if ($update) {
        echo json_encode([
            'success' => true,
            'message' => "✅ Entrée Autorisée - {$ticket['nom_acheteur']}",
            'code' => 'VALID',
            'ticket_info' => [
                'buyer' => $ticket['nom_acheteur'],
                'phone' => $ticket['telephone_acheteur']
            ],
            'support' => '+243976704762'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur technique, veuillez réessayer',
            'support' => '+243976704762'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur API check Supabase: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur technique, support: +243976704762',
        'support' => '+243976704762'
    ]);
}