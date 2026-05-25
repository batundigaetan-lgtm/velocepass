<?php
/**
 * Webhook pour paiements Stripe et PayPal
 * Support technique: +243976704762
 */

require_once 'config/database.php';
require_once 'config/stripe.php';

header('Content-Type: application/json');

$payload = file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

$stripe = new StripePayment();
$result = $stripe->handleWebhook($payload, $sig_header);

echo json_encode($result);