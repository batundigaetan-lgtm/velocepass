<?php
/**
 * JWT Authentication pour API sécurisée
 * Support technique: +243976704762
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;

class JWTAuthenticator {
    private $secret_key;
    private $refresh_secret;
    private $algorithm = 'HS256';
    private $token_expiry = 3600; // 1 heure
    private $refresh_expiry = 604800; // 7 jours
    
    public function __construct() {
        $this->secret_key = getenv('JWT_SECRET_KEY') ?: 'CHANGE_THIS_TO_RANDOM_STRING_2025_VELOCEPASS';
        $this->refresh_secret = getenv('JWT_REFRESH_SECRET') ?: 'CHANGE_THIS_TO_ANOTHER_RANDOM_STRING';
    }
    
    public function generateTokens($user_id, $email, $role = 'user') {
        $issued_at = time();
        $token_id = bin2hex(random_bytes(16));
        
        // Access Token (court terme)
        $access_payload = [
            'iss' => 'velocepass.com',
            'aud' => 'velocepass-api',
            'iat' => $issued_at,
            'nbf' => $issued_at,
            'exp' => $issued_at + $this->token_expiry,
            'jti' => $token_id,
            'data' => [
                'user_id' => $user_id,
                'email' => $email,
                'role' => $role,
                'device_id' => $this->getDeviceId()
            ]
        ];
        
        // Refresh Token (long terme)
        $refresh_payload = [
            'iss' => 'velocepass.com',
            'aud' => 'velocepass-refresh',
            'iat' => $issued_at,
            'exp' => $issued_at + $this->refresh_expiry,
            'jti' => $token_id . '_refresh',
            'data' => [
                'user_id' => $user_id,
                'token_id' => $token_id
            ]
        ];
        
        return [
            'access_token' => JWT::encode($access_payload, $this->secret_key, $this->algorithm),
            'refresh_token' => JWT::encode($refresh_payload, $this->refresh_secret, $this->algorithm),
            'expires_in' => $this->token_expiry,
            'token_type' => 'Bearer'
        ];
    }
    
    public function validateAccessToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->secret_key, $this->algorithm));
            
            // Vérifier si token révoqué
            if ($this->isTokenRevoked($decoded->jti)) {
                return ['valid' => false, 'error' => 'Token revoked'];
            }
            
            return [
                'valid' => true,
                'data' => (array)$decoded->data,
                'jti' => $decoded->jti
            ];
            
        } catch (ExpiredException $e) {
            return ['valid' => false, 'error' => 'Token expired'];
        } catch (SignatureInvalidException $e) {
            return ['valid' => false, 'error' => 'Invalid signature'];
        } catch (Exception $e) {
            return ['valid' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function refreshAccessToken($refresh_token) {
        try {
            $decoded = JWT::decode($refresh_token, new Key($this->refresh_secret, $this->algorithm));
            
            // Vérifier si refresh token est valide
            $user_id = $decoded->data->user_id;
            
            // Générer nouveau token pair
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT email, role FROM organisateurs WHERE id_organisateur = ? AND status = 'active'";
            $stmt = $db->prepare($sql);
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found or inactive'];
            }
            
            // Révoquer l'ancien token
            $this->revokeToken($decoded->jti);
            
            // Générer nouveaux tokens
            $new_tokens = $this->generateTokens($user_id, $user['email'], $user['role']);
            
            return [
                'success' => true,
                'tokens' => $new_tokens
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function revokeToken($token_id) {
        // Stocker dans Redis ou base de données
        $redis = Database::getInstance()->getCache();
        if ($redis) {
            $redis->setex("revoked_token:{$token_id}", $this->token_expiry, 1);
        }
        
        // Aussi stocker en DB pour persistance
        $db = Database::getInstance()->getConnection();
        $sql = "INSERT INTO tokens_revoques (token_id, date_revocation) VALUES (?, NOW())
                ON DUPLICATE KEY UPDATE date_revocation = NOW()";
        $stmt = $db->prepare($sql);
        $stmt->execute([$token_id]);
    }
    
    private function isTokenRevoked($token_id) {
        // Vérifier Redis d'abord
        $redis = Database::getInstance()->getCache();
        if ($redis && $redis->exists("revoked_token:{$token_id}")) {
            return true;
        }
        
        // Vérifier base de données
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT 1 FROM tokens_revoques WHERE token_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$token_id]);
        
        return $stmt->fetch() !== false;
    }
    
    private function getDeviceId() {
        $fingerprint = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? ''
        ];
        return hash('sha256', implode('|', $fingerprint));
    }
    
    // Middleware pour routes protégées
    public static function authenticate($required_role = null) {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            self::sendUnauthorized('No authorization header');
        }
        
        $auth_header = $headers['Authorization'];
        
        if (!preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            self::sendUnauthorized('Invalid authorization format');
        }
        
        $token = $matches[1];
        $auth = new self();
        $validation = $auth->validateAccessToken($token);
        
        if (!$validation['valid']) {
            self::sendUnauthorized($validation['error']);
        }
        
        if ($required_role && $validation['data']['role'] !== $required_role && $validation['data']['role'] !== 'admin') {
            self::sendForbidden('Insufficient permissions');
        }
        
        return $validation['data'];
    }
    
    private static function sendUnauthorized($message) {
        header('HTTP/1.0 401 Unauthorized');
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message,
            'support' => '+243976704762'
        ]);
        exit;
    }
    
    private static function sendForbidden($message) {
        header('HTTP/1.0 403 Forbidden');
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message,
            'support' => '+243976704762'
        ]);
        exit;
    }
}