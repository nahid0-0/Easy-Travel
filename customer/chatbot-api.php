<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Load config file if exists
$configFile = __DIR__ . '/../config.local.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

// Hugging Face API configuration - Using OpenAI-compatible endpoint
$API_KEY = defined('HUGGINGFACE_API_KEY') ? HUGGINGFACE_API_KEY : getenv('HUGGINGFACE_API_KEY');
$API_URL = 'https://router.huggingface.co/v1/chat/completions';

if (!$API_KEY || $API_KEY === 'your_huggingface_api_key_here') {
    http_response_code(500);
    echo json_encode(['error' => 'Chatbot API key not configured. Please set up config.local.php']);
    exit;
}

// Get the request body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Message is required']);
    exit;
}

$message = $input['message'];
$conversationHistory = $input['conversation_history'] ?? [];

// Build messages array with conversation history
$messages = [
    [
        'role' => 'system',
        'content' => 'You are a helpful travel assistant for Easy Travel, a tour booking website. Help customers with booking tours, destinations, pricing, and travel questions. Be friendly, concise, and helpful.'
    ]
];

// Add conversation history
foreach ($conversationHistory as $msg) {
    $messages[] = $msg;
}

// Add current user message
$messages[] = [
    'role' => 'user',
    'content' => $message
];

// Prepare the request to Hugging Face (OpenAI-compatible format)
$requestData = [
    'model' => 'meta-llama/Llama-3.2-3B-Instruct',
    'messages' => $messages,
    'max_tokens' => 200,
    'temperature' => 0.7,
    'stream' => false
];

// Initialize cURL
$ch = curl_init($API_URL);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($requestData),
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $API_KEY,
        'Content-Type: application/json'
    ],
    CURLOPT_TIMEOUT => 60
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to connect to AI service: ' . $curlError]);
    exit;
}

$responseData = json_decode($response, true);

// Format response for frontend
if ($httpCode === 200 && isset($responseData['choices'][0]['message']['content'])) {
    echo json_encode([
        'generated_text' => $responseData['choices'][0]['message']['content']
    ]);
} else {
    http_response_code($httpCode);
    echo $response;
}
?>
