<?php
/**
 * Page d'affichage du ticket client avec QR Code - Supabase
 * Support: +243976704762
 */

require_once 'config/supabase.php';

// Vérifier le code du ticket
if (!isset($_GET['code'])) {
    header('Location: index.php');
    exit;
}

$code_unique = $_GET['code'];

// Récupérer les informations du ticket depuis Supabase
$tickets = $supabase->get('tickets', ['code_unique' => $code_unique], 1);

if (!$tickets || empty($tickets)) {
    header('Location: index.php');
    exit;
}

$ticket = $tickets[0];

// Récupérer les infos de catégorie et événement
$categorie = $supabase->get('categories_billets', ['id_categorie' => $ticket['id_categorie']], 1);
$categorie = $categorie ? $categorie[0] : null;

$evenement = null;
if ($categorie) {
    $events = $supabase->get('evenements', ['id_evenement' => $categorie['id_evenement']], 1);
    $evenement = $events ? $events[0] : null;
}

$page_title = 'Mon billet - ' . htmlspecialchars($evenement['titre'] ?? 'VelocePass');

// Générer l'URL du QR Code
$api_check_url = "https://" . $_SERVER['HTTP_HOST'] . "/velocepass/api_check.php?code=" . urlencode($code_unique);
$qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($api_check_url);

require_once 'includes/header.php';
?>

<div class="container ticket-container">
    <div class="ticket-card">
        <div class="ticket-header">
            <div class="ticket-icon">🎫</div>
            <h1 class="ticket-title">Veloce<span class="text-gold">Pass</span></h1>
            <div class="ticket-badge <?php echo $ticket['statut_utilisation'] ? 'badge-used' : 'badge-valid'; ?>">
                <?php echo $ticket['statut_utilisation'] ? 'DÉJÀ UTILISÉ' : 'VALIDE'; ?>
            </div>
        </div>
        
        <div class="ticket-content">
            <div class="event-info">
                <h2 class="event-name"><?php echo htmlspecialchars($evenement['titre'] ?? 'Événement'); ?></h2>
                <div class="event-details">
                    <div class="detail-row">
                        <span class="detail-label">📅 Date</span>
                        <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($evenement['date_evenement'] ?? 'now')); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">📍 Lieu</span>
                        <span class="detail-value"><?php echo htmlspecialchars($evenement['lieu'] ?? 'À confirmer'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">👤 Billet au nom de</span>
                        <span class="detail-value"><?php echo htmlspecialchars($ticket['nom_acheteur']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">⭐ Catégorie</span>
                        <span class="detail-value category-<?php echo strtolower(htmlspecialchars($categorie['nom_categorie'] ?? 'standard')); ?>">
                            <?php echo htmlspecialchars($categorie['nom_categorie'] ?? 'Standard'); ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">💰 Prix</span>
                        <span class="detail-value"><?php echo number_format($ticket['montant_paye'] ?? $categorie['prix_actuel'] ?? 0, 2, ',', ' '); ?> €</span>
                    </div>
                </div>
            </div>
            
            <div class="qr-code-section">
                <div class="qr-code">
                    <img src="<?php echo $qr_code_url; ?>" alt="QR Code d'accès">
                </div>
                <p class="qr-instruction">Présentez ce QR Code à l'entrée</p>
                <p class="ticket-number">N°: <?php echo htmlspecialchars(substr($code_unique, 0, 16)) . '...'; ?></p>
            </div>
        </div>
        
        <div class="ticket-footer <?php echo $ticket['statut_utilisation'] ? 'used' : 'valid'; ?>">
            <?php if ($ticket['statut_utilisation']): ?>
                <p>⚠️ Ce billet a déjà été utilisé le <?php echo date('d/m/Y H:i:s', strtotime($ticket['date_scan'] ?? 'now')); ?></p>
            <?php else: ?>
                <p>✓ Prêt pour l'événement</p>
            <?php endif; ?>
            <p class="support">📞 Support: +243976704762</p>
        </div>
    </div>
    
    <div class="actions">
        <button onclick="window.print()" class="btn btn-secondary">Imprimer / Sauvegarder</button>
        <a href="index.php" class="btn btn-primary">Découvrir d'autres événements</a>
    </div>
</div>

<style>
.ticket-container {
    max-width: 500px;
    margin: 0 auto;
}

.ticket-card {
    background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-card) 100%);
    border: 1px solid var(--gold);
    border-radius: var(--radius-xl);
    overflow: hidden;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-lg);
}

.ticket-header {
    background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
    padding: 1.5rem;
    text-align: center;
    position: relative;
}

.ticket-icon {
    font-size: 3rem;
    margin-bottom: 0.5rem;
}

.ticket-title {
    font-size: 1.5rem;
    color: var(--bg-primary);
    margin-bottom: 1rem;
}

.ticket-badge {
    display: inline-block;
    padding: 0.5rem 1rem;
    border-radius: var(--radius-md);
    font-weight: bold;
    font-size: 0.875rem;
}

.badge-valid {
    background: var(--emerald);
    color: white;
}

.badge-used {
    background: var(--red-electric);
    color: white;
}

.ticket-content {
    padding: 2rem;
}

.event-name {
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    text-align: center;
    color: var(--gold);
}

.event-details {
    margin-bottom: 2rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.detail-label {
    color: var(--text-secondary);
    font-weight: 500;
}

.detail-value {
    color: var(--text-primary);
    font-weight: 600;
}

.category-vip,
.category-vvip {
    color: var(--gold);
    font-weight: bold;
}

.category-standard {
    color: var(--text-primary);
}

.qr-code-section {
    text-align: center;
    padding: 1.5rem 0;
    border-top: 2px dashed var(--border-light);
    border-bottom: 2px dashed var(--border-light);
}

.qr-code {
    display: inline-block;
    background: white;
    padding: 1rem;
    border-radius: var(--radius-lg);
    margin-bottom: 1rem;
}

.qr-code img {
    width: 200px;
    height: 200px;
}

.qr-instruction {
    color: var(--text-secondary);
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.ticket-number {
    font-family: monospace;
    color: var(--text-muted);
    font-size: 0.75rem;
}

.ticket-footer {
    padding: 1rem;
    text-align: center;
    font-weight: 600;
}

.ticket-footer.valid {
    background: rgba(16, 185, 129, 0.1);
    color: var(--emerald);
}

.ticket-footer.used {
    background: rgba(239, 68, 68, 0.1);
    color: var(--red-electric);
}

.support {
    font-size: 0.75rem;
    margin-top: 0.5rem;
    opacity: 0.8;
}

.actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

@media print {
    .actions,
    .main-header,
    .main-footer {
        display: none;
    }
    
    .ticket-card {
        margin: 0;
        box-shadow: none;
    }
    
    body {
        background: white;
    }
}

@media (max-width: 768px) {
    .ticket-content {
        padding: 1.5rem;
    }
    
    .actions {
        flex-direction: column;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>