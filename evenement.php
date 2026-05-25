<?php
/**
 * Fiche détaillée d'un événement et formulaire d'achat avec Supabase
 * Support: +243976704762
 */

require_once 'config/supabase.php';

// Vérifier l'ID de l'événement
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$event_id = (int)$_GET['id'];

// Récupérer l'événement depuis Supabase
$events = $supabase->get('evenements', ['id_evenement' => $event_id, 'status' => 'published'], 1);

if (!$events || empty($events)) {
    header('Location: index.php');
    exit;
}

$event = $events[0];

// Récupérer les catégories de billets
$categories = $supabase->get('categories_billets', ['id_evenement' => $event_id], 50, 'prix_actuel.asc');

if (!$categories) {
    $categories = [];
}

$page_title = htmlspecialchars($event['titre']) . ' - VelocePass';

// Traitement du formulaire d'achat
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acheter'])) {
    $categorie_id = (int)$_POST['categorie_id'];
    $nom_acheteur = trim($_POST['nom_acheteur']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($nom_acheteur)) $errors[] = 'Le nom est requis';
    if (empty($telephone)) $errors[] = 'Le téléphone est requis';
    
    // Vérifier la catégorie
    $categorie_check = $supabase->get('categories_billets', ['id_categorie' => $categorie_id, 'id_evenement' => $event_id], 1);
    
    if (!$categorie_check || empty($categorie_check)) {
        $errors[] = 'Catégorie invalide';
    } else {
        $categorie = $categorie_check[0];
        if ($categorie['quantite_vendue'] >= $categorie['quantite_max']) {
            $errors[] = 'Cette catégorie n\'est plus disponible';
        }
    }
    
    if (empty($errors)) {
        // Générer un code unique sécurisé
        $code_unique = $supabase->generateUniqueCode();
        
        // Insérer le ticket
        $ticket_data = [
            'id_categorie' => $categorie_id,
            'code_unique' => $code_unique,
            'nom_acheteur' => $nom_acheteur,
            'telephone_acheteur' => $telephone,
            'email_acheteur' => $email,
            'statut_utilisation' => 0,
            'statut_paiement' => 'paid',
            'montant_paye' => $categorie['prix_actuel'],
            'date_achat' => date('Y-m-d H:i:s')
        ];
        
        $new_ticket = $supabase->post('tickets', $ticket_data);
        
        if ($new_ticket) {
            // Mettre à jour le compteur des ventes
            $supabase->update('categories_billets', [
                'quantite_vendue' => $categorie['quantite_vendue'] + 1
            ], ['id_categorie' => $categorie_id]);
            
            // Rediriger vers la page du ticket
            header("Location: ticket.php?code=" . urlencode($code_unique));
            exit;
        } else {
            $error_message = 'Erreur lors de la réservation. Veuillez réessayer. Support: +243976704762';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="event-detail-page">
        <div class="event-header">
            <h1 class="event-title"><?php echo htmlspecialchars($event['titre']); ?></h1>
            
            <div class="event-info-grid">
                <div class="event-info-item">
                    <span class="info-icon">📅</span>
                    <div>
                        <strong>Date</strong><br>
                        <?php echo date('l d F Y', strtotime($event['date_evenement'])); ?><br>
                        <?php echo date('H:i', strtotime($event['date_evenement'])); ?>
                    </div>
                </div>
                <div class="event-info-item">
                    <span class="info-icon">📍</span>
                    <div>
                        <strong>Lieu</strong><br>
                        <?php echo htmlspecialchars($event['lieu']); ?>
                    </div>
                </div>
            </div>
            
            <div class="event-description-full">
                <strong>Description</strong>
                <p><?php echo nl2br(htmlspecialchars($event['description'] ?? '')); ?></p>
            </div>
        </div>
        
        <?php if (!empty($categories)): ?>
            <div class="booking-section">
                <h2 class="section-title">Réservez vos billets</h2>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-error">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="booking-form">
                    <div class="form-group">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="nom_acheteur" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" name="telephone" class="form-input" required>
                        <small>Support: +243976704762</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Catégorie de billet</label>
                        <select name="categorie_id" class="form-select" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id_categorie']; ?>">
                                    <?php echo htmlspecialchars($cat['nom_categorie']); ?> - 
                                    <?php echo number_format($cat['prix_actuel'], 2, ',', ' '); ?> €
                                    (<?php echo $cat['quantite_max'] - $cat['quantite_vendue']; ?> disponibles)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="acheter" class="btn btn-primary btn-large">
                        Acheter mon billet
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                Tous les billets pour cet événement sont épuisés.
                <br>Support: +243976704762
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.event-detail-page {
    max-width: 800px;
    margin: 0 auto;
}

.event-header {
    margin-bottom: 3rem;
}

.event-title {
    font-size: 2.5rem;
    color: var(--gold);
    margin-bottom: 1.5rem;
}

.event-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: var(--bg-secondary);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
}

.event-info-item {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.info-icon {
    font-size: 2rem;
}

.event-description-full {
    background: var(--bg-card);
    padding: 1.5rem;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
}

.booking-section {
    background: var(--bg-secondary);
    padding: 2rem;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
}

.section-title {
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    color: var(--gold);
}

.booking-form {
    max-width: 500px;
}

.btn-large {
    width: 100%;
    padding: 1rem;
    font-size: 1.125rem;
}

.alert {
    padding: 1rem;
    border-radius: var(--radius-md);
    margin-bottom: 1.5rem;
}

.alert-error {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid var(--red-electric);
    color: var(--red-electric);
}

.alert-info {
    background: rgba(212, 175, 55, 0.1);
    border: 1px solid var(--gold);
    color: var(--gold);
}

small {
    display: block;
    margin-top: 0.25rem;
    color: var(--text-muted);
}

@media (max-width: 768px) {
    .event-title {
        font-size: 1.75rem;
    }
    
    .booking-section {
        padding: 1.5rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>