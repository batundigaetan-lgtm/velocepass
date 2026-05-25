<?php
/**
 * Configuration Stripe pour paiements sécurisés
 * Support: +243976704762
 */

require_once __DIR__ . '/vendor/autoload.php';

class StripePayment {
    private $stripe;
    private $webhook_secret;
    
    public function __construct() {
        // Mode production vs sandbox
        $is_production = getenv('STRIPE_MODE') === 'production';
        
        $this->stripe = new \Stripe\StripeClient(
            $is_production ? 
            getenv('STRIPE_SECRET_KEY_LIVE') : 
            getenv('STRIPE_SECRET_KEY_TEST')
        );
        
        $this->webhook_secret = $is_production ?
            getenv('STRIPE_WEBHOOK_SECRET_LIVE') :
            getenv('STRIPE_WEBHOOK_SECRET_TEST');
    }
    
    public function createPaymentIntent($amount, $currency = 'eur', $metadata = []) {
        try {
            $intent = $this->stripe->paymentIntents->create([
                'amount' => round($amount * 100), // Convertir en cents
                'currency' => $currency,
                'payment_method_types' => ['card', 'bancontact', 'ideal', 'sofort'],
                'metadata' => $metadata,
                'statement_descriptor' => 'VelocePass',
                'statement_descriptor_suffix' => substr($metadata['event_name'] ?? 'Ticket', 0, 12)
            ]);
            
            return [
                'success' => true,
                'client_secret' => $intent->client_secret,
                'payment_intent_id' => $intent->id
            ];
        } catch (Exception $e) {
            $this->logError($e);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function confirmPayment($payment_intent_id) {
        try {
            $intent = $this->stripe->paymentIntents->retrieve($payment_intent_id);
            
            return [
                'success' => true,
                'status' => $intent->status,
                'amount' => $intent->amount / 100,
                'currency' => $intent->currency
            ];
        } catch (Exception $e) {
            $this->logError($e);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function refundPayment($payment_intent_id, $amount = null) {
        try {
            $params = ['payment_intent' => $payment_intent_id];
            if ($amount) {
                $params['amount'] = round($amount * 100);
            }
            
            $refund = $this->stripe->refunds->create($params);
            
            return [
                'success' => true,
                'refund_id' => $refund->id,
                'status' => $refund->status
            ];
        } catch (Exception $e) {
            $this->logError($e);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function handleWebhook($payload, $sig_header) {
        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sig_header, $this->webhook_secret
            );
            
            switch ($event->type) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentSuccess($event->data->object);
                    break;
                case 'payment_intent.payment_failed':
                    $this->handlePaymentFailure($event->data->object);
                    break;
                case 'charge.refunded':
                    $this->handleRefund($event->data->object);
                    break;
            }
            
            return ['success' => true];
        } catch (Exception $e) {
            $this->logError($e);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function handlePaymentSuccess($payment_intent) {
        // Mettre à jour le ticket dans la base de données
        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE tickets SET statut_paiement = 'paid', transaction_id = ? 
                WHERE metadata->>'$.payment_intent' = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$payment_intent->id, $payment_intent->id]);
        
        // Envoyer email de confirmation
        $this->sendConfirmationEmail($payment_intent->metadata->ticket_id);
    }
    
    private function handlePaymentFailure($payment_intent) {
        // Log l'échec pour analyse
        error_log("Payment failed: " . json_encode($payment_intent));
        
        // Notification support
        $this->sendSupportAlert("Payment failed for ticket: " . ($payment_intent->metadata->ticket_id ?? 'unknown'));
    }
    
    private function handleRefund($charge) {
        // Traiter le remboursement
        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE tickets SET statut_paiement = 'refunded' WHERE transaction_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$charge->payment_intent]);
    }
    
    private function sendConfirmationEmail($ticket_id) {
        // Queue email dans la base
        $db = Database::getInstance()->getConnection();
        $sql = "INSERT INTO notifications (type, destinataire, sujet, contenu) 
                SELECT 'email', email_acheteur, 'Confirmation billet VelocePass', 
                CONCAT('Votre billet #', code_unique, ' est confirmé. Support: +243976704762')
                FROM tickets WHERE id_ticket = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$ticket_id]);
    }
    
    private function sendSupportAlert($message) {
        // Envoyer SMS au support
        error_log("SUPPORT ALERT: $message");
        // Intégration SMS API ici
    }
    
    private function logError($exception) {
        error_log("Stripe Error: " . $exception->getMessage());
        error_log("Stack trace: " . $exception->getTraceAsString());
    }
}