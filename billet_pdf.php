<?php
/**
 * Génération PDF des billets
 * Support: +243976704762
 * Nécessite: composer require tecnickcom/tcpdf
 */

require_once 'config/database.php';
require_once 'vendor/autoload.php';

use TCPDF;

// Vérifier le code du billet
$code = $_GET['code'] ?? '';

if (empty($code)) {
    die('Code billet manquant');
}

$db = Database::getInstance()->getConnection();

$sql = "SELECT 
            t.*, 
            cb.nom_categorie, 
            cb.prix, 
            e.titre as event_titre, 
            e.date_evenement, 
            e.lieu,
            e.description
        FROM tickets t
        JOIN categories_billets cb ON t.id_categorie = cb.id_categorie
        JOIN evenements e ON cb.id_evenement = e.id_evenement
        WHERE t.code_unique = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$code]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die('Billet introuvable');
}

// Générer QR Code
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode("https://{$_SERVER['HTTP_HOST']}/velocepass/api_check.php?code={$code}");

// Créer PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('VelocePass');
$pdf->SetAuthor('VelocePass');
$pdf->SetTitle('Billet - ' . $ticket['event_titre']);
$pdf->SetSubject('Billet d\'entrée');
$pdf->SetKeywords('Billet, QR Code, Événement');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();

// Style
$html = '
<style>
    .ticket {
        font-family: Arial, sans-serif;
        max-width: 500px;
        margin: 0 auto;
        border: 2px solid #D4AF37;
        border-radius: 10px;
        padding: 20px;
    }
    .header {
        text-align: center;
        border-bottom: 1px solid #ccc;
        padding-bottom: 15px;
        margin-bottom: 15px;
    }
    .logo {
        font-size: 24px;
        font-weight: bold;
        color: #D4AF37;
    }
    .event-title {
        font-size: 20px;
        font-weight: bold;
        margin: 15px 0;
        color: #333;
    }
    .details {
        margin: 15px 0;
    }
    .detail-row {
        margin: 8px 0;
    }
    .detail-label {
        font-weight: bold;
        display: inline-block;
        width: 100px;
    }
    .qrcode {
        text-align: center;
        margin: 20px 0;
    }
    .footer {
        text-align: center;
        font-size: 10px;
        color: #666;
        margin-top: 20px;
        padding-top: 10px;
        border-top: 1px solid #ccc;
    }
    .support {
        color: #D4AF37;
        font-weight: bold;
    }
</style>

<div class="ticket">
    <div class="header">
        <div class="logo">VELOCEPASS</div>
        <div>Billet d\'entrée</div>
    </div>
    
    <div class="event-title">' . htmlspecialchars($ticket['event_titre']) . '</div>
    
    <div class="details">
        <div class="detail-row">
            <span class="detail-label">Date:</span>
            <span>' . date('d/m/Y H:i', strtotime($ticket['date_evenement'])) . '</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Lieu:</span>
            <span>' . htmlspecialchars($ticket['lieu']) . '</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Catégorie:</span>
            <span>' . htmlspecialchars($ticket['nom_categorie']) . '</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Acheteur:</span>
            <span>' . htmlspecialchars($ticket['nom_acheteur']) . '</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Prix:</span>
            <span>' . number_format($ticket['prix'], 2, ',', ' ') . ' €</span>
        </div>
    </div>
    
    <div class="qrcode">
        <img src="' . $qr_url . '" width="150" height="150">
    </div>
    
    <div class="footer">
        <p>Présentez ce billet à l\'entrée<br>
        Support technique: <span class="support">+243976704762</span></p>
        <p>Code: ' . substr($ticket['code_unique'], 0, 16) . '...' . '</p>
    </div>
</div>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('billet_' . $ticket['code_unique'] . '.pdf', 'I');