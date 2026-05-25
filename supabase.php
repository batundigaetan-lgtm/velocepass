<?php
/**
 * Configuration Supabase pour VelocePass
 * Version: 2.0.0 - PostgreSQL Cloud
 * Support technique: +243976704762
 */

class SupabaseClient {
    private $url;
    private $anon_key;
    private $service_key;
    private $last_error;
    
    public function __construct() {
        // Vos identifiants Supabase
        $this->url = 'https://iipxigeqelgimrthktnk.supabase.co';
        $this->anon_key = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImlpcHhpZ2VxZWxnaW1ydGhrdG5rIiwicm9sZSI6ImFub24iLCJpYXQiOjE3Nzk3MDQwMzMsImV4cCI6MjA5NTI4MDAzM30.cihyR_7sxtRjf9ckbSj8BhSP62ykLnbqpquvFInbrQI';
        $this->service_key = ''; // AJOUTEZ VOTRE SERVICE KEY ICI (Settings > API > service_role key)
    }
    
    // Requête GET (lecture)
    public function get($table, $filters = [], $limit = 100, $order_by = null) {
        $url = $this->url . "/rest/v1/" . $table . "?limit=" . $limit;
        
        // Ajouter les filtres (WHERE)
        foreach ($filters as $key => $value) {
            if (is_array($value)) {
                // Pour les opérateurs comme 'gt', 'lt', 'like'
                foreach ($value as $op => $val) {
                    $url .= "&" . $key . "=" . $op . "." . urlencode($val);
                }
            } else {
                $url .= "&" . $key . "=eq." . urlencode($value);
            }
        }
        
        // Ajouter le tri
        if ($order_by) {
            $url .= "&order=" . $order_by;
        }
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->anon_key,
            'Authorization: Bearer ' . $this->anon_key,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            $this->last_error = $error;
            return false;
        }
        
        if ($httpcode == 200 || $httpcode == 206) {
            return json_decode($response, true);
        }
        
        $this->last_error = "HTTP $httpcode: $response";
        return false;
    }
    
    // Requête POST (insertion)
    public function post($table, $data) {
        $url = $this->url . "/rest/v1/" . $table;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->anon_key,
            'Authorization: Bearer ' . $this->anon_key,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpcode == 201 || $httpcode == 200) {
            $result = json_decode($response, true);
            return $result ? $result[0] ?? $result : true;
        }
        
        $this->last_error = "HTTP $httpcode: $response";
        return false;
    }
    
    // Requête UPDATE (modification)
    public function update($table, $data, $filters) {
        $url = $this->url . "/rest/v1/" . $table;
        
        // Construction des filtres
        $first = true;
        foreach ($filters as $key => $value) {
            $url .= ($first ? "?" : "&") . $key . "=eq." . urlencode($value);
            $first = false;
        }
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->service_key ?: $this->anon_key,
            'Authorization: Bearer ' . ($this->service_key ?: $this->anon_key),
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpcode == 200) {
            return json_decode($response, true);
        }
        
        $this->last_error = "HTTP $httpcode: $response";
        return false;
    }
    
    // Requête DELETE (suppression)
    public function delete($table, $filters) {
        $url = $this->url . "/rest/v1/" . $table;
        
        foreach ($filters as $key => $value) {
            $url .= "?" . $key . "=eq." . urlencode($value);
            break;
        }
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . ($this->service_key ?: $this->anon_key),
            'Authorization: Bearer ' . ($this->service_key ?: $this->anon_key)
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpcode == 204;
    }
    
    // Requête personnalisée (SQL direct)
    public function query($sql, $params = []) {
        $url = $this->url . "/rest/v1/rpc/exec_sql";
        
        $body = ['query' => $sql];
        if (!empty($params)) {
            $body['params'] = $params;
        }
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->service_key,
            'Authorization: Bearer ' . $this->service_key,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpcode == 200) {
            return json_decode($response, true);
        }
        
        $this->last_error = "HTTP $httpcode: $response";
        return false;
    }
    
    // Récupérer la dernière erreur
    public function getLastError() {
        return $this->last_error;
    }
    
    // Échapper pour sécurité
    public function escape($string) {
        return htmlspecialchars(strip_tags($string), ENT_QUOTES, 'UTF-8');
    }
    
    // Générer un code unique
    public function generateUniqueCode() {
        return bin2hex(random_bytes(16));
    }
}

// Instance globale pour faciliter l'utilisation
$supabase = new SupabaseClient();