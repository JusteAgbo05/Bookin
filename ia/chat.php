<?php
require_once '../config/session.php';
require_once '../ia/ollama.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['erreur' => 'Méthode non autorisée']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? '');

if (empty($message)) {
    echo json_encode(['erreur' => 'Message vide']);
    exit;
}

// Test cURL disponible
if (!function_exists('curl_init')) {
    echo json_encode(['erreur' => 'cURL non disponible sur ce serveur.']);
    exit;
}

$ch = curl_init(GROQ_URL);
$payload = json_encode([
    'model'    => GROQ_MODEL,
    'messages' => [
        ['role' => 'system', 'content' => 'Tu es un assistant littéraire. Réponds en français.'],
        ['role' => 'user',   'content' => $message],
    ],
    'max_tokens' => 300,
]);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROQ_API_KEY,
    ],
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$response = curl_exec($ch);
$errCurl  = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($errCurl) {
    echo json_encode(['erreur' => 'Erreur cURL : ' . $errCurl]);
    exit;
}

$data = json_decode($response, true);

if ($httpCode !== 200) {
    echo json_encode([
        'erreur' => 'Erreur API HTTP ' . $httpCode . ' : ' . ($data['error']['message'] ?? $response)
    ]);
    exit;
}

$reponse = $data['choices'][0]['message']['content'] ?? 'Réponse vide';
echo json_encode(['reponse' => $reponse]);