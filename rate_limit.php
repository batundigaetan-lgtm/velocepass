<?php
/**
 * Rate Limiting - Protection contre attaques par force brute
 * Support: +243976704762
 */

class RateLimiter {
    private $redis;
    private $limits = [
        'api' => ['requests' => 100, 'window' => 60],      // 100 requêtes/minute
        'auth' => ['requests' => 5, 'window' => 300],       // 5 tentatives/5 minutes
        'scan' => ['requests' => 30, 'window' => 60],       // 30 scans/minute
        'purchase' => ['requests' => 10, 'window' => 3600]   // 10 achats/heure
    ];
    
    public function __construct() {
        $this->redis = Database::getInstance()->getCache();
    }
    
    public function checkLimit($type, $identifier = null) {
        if (!$this->redis) {
            // Si Redis indisponible, on limite moins strictement mais on log
            error_log("Rate limiter unavailable for {$type}");
            return ['allowed' => true];
        }
        
        if (!isset($this->limits[$type])) {
            $type = 'api';
        }
        
        $identifier = $identifier ?: $this->getClientIdentifier();
        $key = "rate_limit:{$type}:{$identifier}";
        $limit = $this->limits[$type];
        
        $current = $this->redis->get($key);
        
        if ($current === false) {
            $this->redis->setex($key, $limit['window'], 1);
            return [
                'allowed' => true,
                'remaining' => $limit['requests'] - 1,
                'reset' => time() + $limit['window']
            ];
        }
        
        if ($current >= $limit['requests']) {
            $ttl = $this->redis->ttl($key);
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset' => time() + $ttl,
                'message' => "Rate limit exceeded. Max {$limit['requests']} requests per {$limit['window']} seconds. Support: +243976704762"
            ];
        }
        
        $this->redis->incr($key);
        
        return [
            'allowed' => true,
            'remaining' => $limit['requests'] - $current - 1,
            'reset' => time() + $this->redis->ttl($key)
        ];
    }
    
    private function getClientIdentifier() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Pour les utilisateurs authentifiés, on utilise leur ID
        if (isset($_SESSION['organisateur_id'])) {
            return 'user_' . $_SESSION['organisateur_id'];
        }
        
        // Sinon combinaison IP + User Agent partiel
        return hash('sha256', $ip . substr($user_agent, 0, 50));
    }
    
    // Middleware pour les routes
    public static function protect($type = 'api') {
        $limiter = new self();
        $result = $limiter->checkLimit($type);
        
        // Ajouter headers de rate limit
        header('X-RateLimit-Limit: ' . $limiter->limits[$type]['requests']);
        header('X-RateLimit-Remaining: ' . $result['remaining']);
        header('X-RateLimit-Reset: ' . $result['reset']);
        
        if (!$result['allowed']) {
            header('HTTP/1.1 429 Too Many Requests');
            header('Retry-After: ' . ($result['reset'] - time()));
            echo json_encode([
                'success' => false,
                'error' => $result['message'],
                'retry_after' => $result['reset'] - time(),
                'support' => '+243976704762'
            ]);
            exit;
        }
        
        return $result;
    }
}