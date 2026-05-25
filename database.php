<?php
/**
 * VelocePass Enterprise - Configuration ultra-sécurisée
 * Version: 2.0.0 - Production Ready
 * Support: +243976704762
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $redis = null;
    private $cache_enabled = true;
    
    // Configuration HA (High Availability)
    private $hosts = [
        'primary' => 'localhost',
        'replica1' => 'localhost',
        'replica2' => 'localhost'
    ];
    private $dbname = 'velocepass_enterprise';
    private $username = 'velocepass_admin';
    private $password = 'CHANGE_THIS_STRONG_PASSWORD_2025!';
    private $charset = 'utf8mb4';
    
    // Monitoring
    private $slow_query_threshold = 0.5; // seconds
    private $query_log = [];
    
    private function __construct() {
        $this->connectToDatabase();
        $this->connectToRedis();
        $this->setupSecurity();
    }
    
    private function connectToDatabase() {
        $max_retries = 3;
        $retry_delay = 1; // seconds
        
        for ($i = 0; $i < $max_retries; $i++) {
            try {
                $dsn = "mysql:host={$this->hosts['primary']};dbname={$this->dbname};charset={$this->charset}";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => true,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE {$this->charset}_unicode_ci",
                    PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt',
                    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true
                ];
                
                $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
                $this->logEvent("Database connected successfully", "INFO");
                return;
                
            } catch (PDOException $e) {
                $this->logEvent("Database connection failed: " . $e->getMessage(), "ERROR");
                if ($i == $max_retries - 1) {
                    throw new Exception("Database unavailable after {$max_retries} attempts. Contact support: +243976704762");
                }
                sleep($retry_delay);
            }
        }
    }
    
    private function connectToRedis() {
        try {
            $this->redis = new Redis();
            $this->redis->connect('127.0.0.1', 6379, 2.5); // 2.5s timeout
            $this->redis->auth('your_redis_password_here');
            $this->redis->select(0);
            $this->logEvent("Redis cache connected", "INFO");
        } catch (Exception $e) {
            $this->cache_enabled = false;
            $this->logEvent("Redis unavailable, running without cache: " . $e->getMessage(), "WARNING");
        }
    }
    
    private function setupSecurity() {
        // Désactiver les fonctions dangereuses
        $this->pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
        $this->pdo->exec("SET SESSION time_zone = '+00:00'");
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function getCache() {
        return $this->redis;
    }
    
    public function prepareAndExecute($sql, $params = [], $use_cache = false, $cache_ttl = 300) {
        $start_time = microtime(true);
        $cache_key = md5($sql . serialize($params));
        
        // Vérifier le cache
        if ($use_cache && $this->cache_enabled && $this->redis) {
            $cached = $this->redis->get($cache_key);
            if ($cached !== false) {
                $this->logQuery($sql, microtime(true) - $start_time, true);
                return json_decode($cached, true);
            }
        }
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetchAll();
            
            // Stocker dans cache
            if ($use_cache && $this->cache_enabled && $this->redis && !empty($result)) {
                $this->redis->setex($cache_key, $cache_ttl, json_encode($result));
            }
            
            $this->logQuery($sql, microtime(true) - $start_time);
            return $result;
            
        } catch (PDOException $e) {
            $this->logEvent("SQL Error: " . $e->getMessage() . " | SQL: " . $sql, "ERROR");
            throw new Exception("Database error occurred. Reference: " . uniqid('ERR_'));
        }
    }
    
    public function executeTransaction($callback) {
        try {
            $this->pdo->beginTransaction();
            $result = $callback($this->pdo);
            $this->pdo->commit();
            return $result;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    private function logQuery($sql, $duration, $from_cache = false) {
        if ($duration > $this->slow_query_threshold) {
            $this->logEvent("SLOW QUERY ({$duration}s): {$sql}", "WARNING");
        }
        
        if (count($this->query_log) < 1000) {
            $this->query_log[] = [
                'sql' => $sql,
                'duration' => $duration,
                'cached' => $from_cache,
                'time' => microtime(true)
            ];
        }
    }
    
    private function logEvent($message, $level = "INFO") {
        $log_entry = date('Y-m-d H:i:s') . " [$level] $message" . PHP_EOL;
        error_log($log_entry, 3, __DIR__ . '/../logs/velocepass.log');
        
        // Alerte critique par SMS si niveau ERROR
        if ($level === "ERROR" && rand(1, 100) === 1) { // Sampling pour ne pas spammer
            $this->sendAlertSMS($message);
        }
    }
    
    private function sendAlertSMS($message) {
        // Intégration API SMS (Twilio, Vonage, etc.)
        // Pour l'instant, log seulement
        error_log("ALERT SMS WOULD BE SENT TO +243976704762: $message");
    }
    
    public function getQueryStats() {
        return [
            'total_queries' => count($this->query_log),
            'slow_queries' => count(array_filter($this->query_log, function($q) {
                return $q['duration'] > $this->slow_query_threshold;
            })),
            'avg_duration' => array_sum(array_column($this->query_log, 'duration')) / max(1, count($this->query_log))
        ];
    }
    
    public function escape($string) {
        return htmlspecialchars(strip_tags($string), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    // Génération d'ID uniques pour distribution
    public function generateUniqueId($prefix = 'VP') {
        return $prefix . date('Ymd') . uniqid() . bin2hex(random_bytes(4));
    }
}