<?php
/**
 * Page d'accueil - Liste des événements avec Supabase
 * Support: +243976704762
 */

require_once 'config/supabase.php';

$page_title = 'VelocePass - Événements exclusifs';
require_once 'includes/header.php';

// Récupérer les événements à venir depuis Supabase
$evenements = $supabase->get('evenements', ['status' => 'published'], 50, 'date_evenement.asc');

if (!$evenements) {
    $evenements = [];
}
?>

<div class="container">
    <section class="hero-section text-center mb-4">
        <h1 class="hero-title">Événements <span class="text-gold">Exclusifs</span></h1>
        <p class="hero-subtitle">Découvrez les soirées les plus prestigieuses et réservez vos places VIP</p>
        <p class="support-text">📞 Support: +243976704762</p>
    </section>
    
    <?php if (empty($evenements)): ?>
        <div class="card text-center">
            <p>Aucun événement à venir pour le moment.</p>
            <p class="text-muted mt-2">Revenez bientôt pour découvrir nos prochaines soirées exclusives.</p>
            <p class="support">Support technique: +243976704762</p>
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($evenements as $event): ?>
                <div class="card event-card">
                    <?php if (!empty($event['affiche_url'])): ?>
                        <div class="event-image">
                            <img src="<?php echo htmlspecialchars($event['affiche_url']); ?>" alt="<?php echo htmlspecialchars($event['titre']); ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div class="event-content">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['titre']); ?></h3>
                        <div class="event-details">
                            <div class="event-detail">
                                <span class="detail-icon">📅</span>
                                <span><?php echo date('d/m/Y H:i', strtotime($event['date_evenement'])); ?></span>
                            </div>
                            <div class="event-detail">
                                <span class="detail-icon">📍</span>
                                <span><?php echo htmlspecialchars($event['lieu']); ?></span>
                            </div>
                        </div>
                        <p class="event-description"><?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 150)) . '...'; ?></p>
                        <a href="/velocepass/evenement.php?id=<?php echo $event['id_evenement']; ?>" class="btn btn-primary">
                            Réserver
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.hero-section {
    margin-bottom: 3rem;
    padding: 2rem 0;
}

.hero-title {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.hero-subtitle {
    font-size: 1.25rem;
    color: var(--text-secondary);
}

.support-text {
    margin-top: 1rem;
    color: var(--gold);
    font-size: 0.875rem;
}

.event-card {
    overflow: hidden;
}

.event-image {
    width: 100%;
    height: 200px;
    overflow: hidden;
    border-radius: var(--radius-md) var(--radius-md) 0 0;
    margin: -1.5rem -1.5rem 1rem -1.5rem;
}

.event-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.event-title {
    font-size: 1.5rem;
    margin-bottom: 1rem;
    color: var(--gold);
}

.event-details {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.event-detail {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.event-description {
    color: var(--text-secondary);
    margin-bottom: 1.5rem;
    line-height: 1.5;
}

.support {
    margin-top: 1rem;
    font-size: 0.75rem;
    color: var(--gold);
}

@media (max-width: 768px) {
    .hero-title {
        font-size: 2rem;
    }
    
    .hero-subtitle {
        font-size: 1rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>