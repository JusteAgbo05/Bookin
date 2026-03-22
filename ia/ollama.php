<?php
// ia/ollama.php — Version production (Groq API)
// Remplace Ollama local par Groq (gratuit, fonctionne en ligne)

// ══════════════════════════════════════════════════════════
//  ⚙️  CONFIGURATION GROQ
// ══════════════════════════════════════════════════════════
define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: 'gsk_VOTRE_CLE_ICI');   // ← colle ta clé ici
define('GROQ_MODEL',   'mistral-saba-24b');           // Mistral gratuit via Groq
define('GROQ_URL',     'https://api.groq.com/openai/v1/chat/completions');
// ══════════════════════════════════════════════════════════

function ollamaChat(string $prompt, string $contexte = ''): string {
    $system = "Tu es l'assistant littéraire de la Bibliothèque en Ligne.
Tu aides les lecteurs à trouver des livres, donnes des résumés et recommandations.
Réponds toujours en français, de façon chaleureuse et concise."
    . ($contexte ? "\nContexte : $contexte" : '');

    $payload = json_encode([
        'model'       => GROQ_MODEL,
        'messages'    => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $prompt],
        ],
        'max_tokens'  => 500,
        'temperature' => 0.7,
    ]);

    $ch = curl_init(GROQ_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY,
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $errCurl  = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errCurl) return "Je suis temporairement indisponible.";
    if ($httpCode !== 200) return "Service IA temporairement indisponible.";

    $data = json_decode($response, true);
    return $data['choices'][0]['message']['content'] ?? "Réponse indisponible.";
}

function ollamaResume(array $livre): string {
    return ollamaChat(
        "Génère un résumé littéraire attrayant (3-4 phrases) du livre :
Titre : {$livre['titre']}
Auteur : {$livre['auteur']}
Genre : {$livre['genre']}
Description : {$livre['description']}
Donne envie de lire ce livre."
    );
}

function ollamaRecommandations(array $livresLus): string {
    $liste = implode(', ', array_column($livresLus, 'titre'));
    return ollamaChat(
        "Un lecteur a lu : $liste.
Recommande 3 livres qu'il aimerait avec une courte justification pour chacun."
    );
}