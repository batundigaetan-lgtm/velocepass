<?php
$url = 'https://iipxigeqelgimrthktnk.supabase.co/rest/v1/';
$anon_key = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImlpcHhpZ2VxZWxnaW1ydGhrdG5rIiwicm9sZSI6ImFub24iLCJpYXQiOjE3Nzk3MDQwMzMsImV4cCI6MjA5NTI4MDAzM30.cihyR_7sxtRjf9ckbSj8BhSP62ykLnbqpquvFInbrQI';

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'apikey: ' . $anon_key,
    'Authorization: Bearer ' . $anon_key
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);

if($response !== false) {
    echo "✅ Connexion Supabase réussie !<br>";
    echo "📞 Support: +243976704762";
} else {
    echo "❌ Erreur de connexion : " . curl_error($ch);
}
curl_close($ch);
?>