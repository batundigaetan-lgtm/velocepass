<?php
/**
 * Tâches planifiées pour VelocePass
 * Support: +243976704762
 * À exécuter: * * * * * php /path/to/cron_jobs.php
 */

require_once 'config/database.php';

$action = $argv[1] ?? 'all';

switch($action) {
    case 'clean_sessions':
        cleanExpiredSessions();
        break;
    case 'send_notifications':
        sendPendingNotifications();
        break;
    case 'backup_db':
        backupDatabase();
        break;
    case 'clean_logs':
        cleanOldLogs();
        break;
    case 'sync_waiting_list':
        syncWaitingList();
        break;
    case 'all':
        cleanExpiredSessions();
        sendPendingNotifications();
        cleanOldLogs();
        syncWaitingList();
        break;
}

function cleanExpiredSessions() {
    $db = Database::getInstance()->getConnection();
    
    // Nettoyer tokens expirés
    $sql = "DELETE FROM organisateurs WHERE locked_until < NOW() AND locked_until IS NOT NULL";
    $db->exec($sql);
    
    // Nettoyer sessions PHP
    $session_path = session_save_path();
    if ($session_path && is_dir($session_path)) {
        $files = glob($session_path . '/sess_*');
        $now = time();
        foreach ($files as $file) {
            if ($now - filemtime($file) > 86400) { // 24h
                unlink($file);
            }
        }
    }
    
    error_log("[CRON] Cleaned expired sessions at " . date('Y-m-d H:i:s'));
}

function sendPendingNotifications() {
    $db = Database::getInstance()->getConnection();
    
    $sql = "SELECT * FROM notifications WHERE status = 'pending' AND tentative < 3";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $notifications = $stmt->fetchAll();
    
    foreach ($notifications as $notif) {
        if ($notif['type'] === 'email') {
            // Envoyer email
            $sent = mail($notif['destinataire'], $notif['sujet'], $notif['contenu']);
        } elseif ($notif['type'] === 'sms') {
            // Intégration SMS API
            $sent = true; // Simulé
        } else {
            $sent = true;
        }
        
        $status = $sent ? 'sent' : 'failed';
        $tentative = $notif['tentative'] + 1;
        
        $sql = "UPDATE notifications SET status = ?, tentative = ?, date_envoi = NOW() WHERE id_notification = ?";
        $stmt2 = $db->prepare($sql);
        $stmt2->execute([$status, $tentative, $notif['id_notification']]);
    }
    
    error_log("[CRON] Sent " . count($notifications) . " notifications at " . date('Y-m-d H:i:s'));
}

function backupDatabase() {
    $db_config = [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'name' => 'velocepass_enterprise'
    ];
    
    $backup_file = __DIR__ . '/backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
    $command = "mysqldump --host={$db_config['host']} --user={$db_config['user']} --password={$db_config['pass']} {$db_config['name']} > {$backup_file}";
    
    exec($command);
    
    // Supprimer backups plus vieux que 30 jours
    $files = glob(__DIR__ . '/backups/backup_*.sql');
    foreach ($files as $file) {
        if (filemtime($file) < strtotime('-30 days')) {
            unlink($file);
        }
    }
    
    error_log("[CRON] Database backup created at " . date('Y-m-d H:i:s'));
}

function cleanOldLogs() {
    $db = Database::getInstance()->getConnection();
    
    // Supprimer logs plus vieux que 90 jours
    $sql = "DELETE FROM logs_audit WHERE date_action < DATE_SUB(NOW(), INTERVAL 90 DAY)";
    $db->exec($sql);
    
    $sql = "DELETE FROM sessions_scan WHERE date_scan < DATE_SUB(NOW(), INTERVAL 180 DAY)";
    $db->exec($sql);
    
    error_log("[CRON] Cleaned old logs at " . date('Y-m-d H:i:s'));
}

function syncWaitingList() {
    $db = Database::getInstance()->getConnection();
    
    // Vérifier les événements avec des places libérées
    $sql = "SELECT wl.*, cb.id_categorie, cb.quantite_max, cb.quantite_vendue 
            FROM waiting_list wl
            JOIN categories_billets cb ON wl.categorie_souhaitee = cb.nom_categorie
            JOIN evenements e ON cb.id_evenement = e.id_evenement
            WHERE wl.notification_envoyee = 0 
            AND cb.quantite_vendue < cb.quantite_max
            AND e.date_evenement > NOW()";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $waiting = $stmt->fetchAll();
    
    foreach ($waiting as $item) {
        // Envoyer notification
        $sql = "INSERT INTO notifications (type, destinataire, sujet, contenu) VALUES (?, ?, ?, ?)";
        $stmt2 = $db->prepare($sql);
        $stmt2->execute([
            'email',
            $item['email'],
            'Des places sont disponibles !',
            "Des places se sont libérées pour l'événement. Réservez vite sur VelocePass. Support: +243976704762"
        ]);
        
        // Marquer notification envoyée
        $sql = "UPDATE waiting_list SET notification_envoyee = 1, date_notification = NOW() WHERE id_waiting = ?";
        $stmt2 = $db->prepare($sql);
        $stmt2->execute([$item['id_waiting']]);
    }
    
    error_log("[CRON] Processed " . count($waiting) . " waiting list entries at " . date('Y-m-d H:i:s'));
}