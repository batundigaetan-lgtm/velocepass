<?php
/**
 * Gestion du profil organisateur
 * Support: +243976704762
 */

require_once 'config/database.php';
session_start();

if (!isset($_SESSION['organisateur_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['organisateur_id'];
$db = Database::getInstance()->getConnection();

// Récupérer infos utilisateur
$sql = "SELECT * FROM organisateurs WHERE id_organisateur = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $nom = trim($_POST['nom_complet']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        
        $sql = "UPDATE organisateurs SET nom_complet = ?, email = ?, telephone = ? WHERE id_organisateur = ?";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$nom, $email, $telephone, $user_id])) {
            $_SESSION['organisateur_nom'] = $nom;
            $message = "Profil mis à jour avec succès";
            // Recharger les données
            $stmt = $db->prepare("SELECT * FROM organisateurs WHERE id_organisateur = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $error = "Erreur lors de la mise à jour";
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['mot_de_passe'])) {
            $error = "Mot de passe actuel incorrect";
        } elseif ($new !== $confirm) {
            $error = "Les nouveaux mots de passe ne correspondent pas";
        } elseif (strlen($new) < 8) {
            $error = "Le mot de passe doit contenir au moins 8 caractères";
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $sql = "UPDATE organisateurs SET mot_de_passe = ? WHERE id_organisateur = ?";
            $stmt = $db->prepare($sql);
            if ($stmt->execute([$hash, $user_id])) {
                $message = "Mot de passe modifié avec succès";
            } else {
                $error = "Erreur lors du changement de mot de passe";
            }
        }
    }
    
    if (isset($_POST['generate_api_key'])) {
        $api_key = 'VP_' . bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 year'));
        
        $sql = "UPDATE organisateurs SET api_key = ?, api_key_expires = ? WHERE id_organisateur = ?";
        $stmt = $db->prepare($sql);
        if ($stmt->execute([$api_key, $expires, $user_id])) {
            $message = "Nouvelle API Key générée: <code>{$api_key}</code>";
            $user['api_key'] = $api_key;
        }
    }
}

$page_title = 'Mon profil - VelocePass';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="profile-container">
        <h1 class="page-title">Mon profil</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="profile-grid">
            <!-- Informations personnelles -->
            <div class="card">
                <h2 class="card-title">Informations personnelles</h2>
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label class="form-label">Nom complet</label>
                        <input type="text" name="nom_complet" class="form-input" value="<?php echo htmlspecialchars($user['nom_complet']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-input" value="<?php echo htmlspecialchars($user['telephone']); ?>">
                        <small class="form-help">Support technique: +243976704762</small>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">Mettre à jour</button>
                </form>
            </div>
            
            <!-- Sécurité -->
            <div class="card">
                <h2 class="card-title">Sécurité</h2>
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label class="form-label">Mot de passe actuel</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nouveau mot de passe</label>
                        <input type="password" name="new_password" class="form-input" required>
                        <small>Minimum 8 caractères</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirmer nouveau mot de passe</label>
                        <input type="password" name="confirm_password" class="form-input" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">Changer le mot de passe</button>
                </form>
            </div>
            
            <!-- API Key -->
            <div class="card">
                <h2 class="card-title">API Key</h2>
                <p>Utilisez cette clé pour intégrer VelocePass à vos applications externes.</p>
                
                <?php if ($user['api_key']): ?>
                    <div class="api-key-display">
                        <code><?php echo htmlspecialchars($user['api_key']); ?></code>
                        <button onclick="copyToClipboard('<?php echo $user['api_key']; ?>')" class="btn btn-secondary btn-sm">Copier</button>
                    </div>
                    <small>Expire le: <?php echo date('d/m/Y', strtotime($user['api_key_expires'])); ?></small>
                <?php else: ?>
                    <p>Aucune API Key générée</p>
                <?php endif; ?>
                
                <form method="POST" class="mt-3">
                    <button type="submit" name="generate_api_key" class="btn btn-secondary">
                        <?php echo $user['api_key'] ? 'Régénérer' : 'Générer'; ?> une API Key
                    </button>
                </form>
            </div>
            
            <!-- Statistiques compte -->
            <div class="card">
                <h2 class="card-title">Informations compte</h2>
                <div class="info-row">
                    <span class="info-label">Membre depuis:</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Dernière connexion:</span>
                    <span class="info-value"><?php echo $user['last_login_at'] ? date('d/m/Y H:i', strtotime($user['last_login_at'])) : 'Jamais'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Statut:</span>
                    <span class="info-value badge badge-success">Actif</span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-container {
    max-width: 1200px;
    margin: 0 auto;
}

.page-title {
    font-size: 2rem;
    color: var(--gold);
    margin-bottom: 2rem;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 2rem;
}

.card-title {
    font-size: 1.25rem;
    margin-bottom: 1.5rem;
    color: var(--gold);
    border-bottom: 1px solid var(--border-light);
    padding-bottom: 0.5rem;
}

.profile-form .form-group {
    margin-bottom: 1rem;
}

.api-key-display {
    display: flex;
    gap: 1rem;
    align-items: center;
    margin: 1rem 0;
}

.api-key-display code {
    background: var(--bg-tertiary);
    padding: 0.5rem;
    border-radius: var(--radius-sm);
    font-family: monospace;
    flex: 1;
    word-break: break-all;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.info-label {
    color: var(--text-secondary);
}

.info-value {
    color: var(--text-primary);
    font-weight: 500;
}

.form-help {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.75rem;
    color: var(--text-muted);
}

.alert-success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid var(--emerald);
    color: var(--emerald);
    padding: 1rem;
    border-radius: var(--radius-md);
    margin-bottom: 1rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.75rem;
}

.mt-3 {
    margin-top: 1rem;
}

@media (max-width: 768px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
    
    .api-key-display {
        flex-direction: column;
    }
}
</style>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('API Key copiée dans le presse-papier', 'success');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>