<?php
require __DIR__.'/vendor/autoload.php';

use Symfony\Component\HttpClient\HttpClient;

$httpClient = HttpClient::create();

$apiUrl = 'https://docmanager.ddev.site/api/clients';

echo "Testing API endpoint: $apiUrl\n";
echo "============================\n";

try {
    echo "1. Testing GET request...\n";
    $response = $httpClient->request('GET', $apiUrl, [
        'verify_peer' => false,
        'verify_host' => false,
    ]);

    $statusCode = $response->getStatusCode();
    echo "   Status code: $statusCode\n";

    $contentType = $response->getHeaders()['content-type'][0] ?? 'unknown';
    echo "   Content type: $contentType\n";

    $content = $response->getContent();
    echo "   Response length: " . strlen($content) . " bytes\n";

    if ($statusCode === 200) {
        $data = $response->toArray();
        echo "   Response is valid JSON\n";
        
        if (isset($data['hydra:member']) || isset($data['member'])) {
            $clients = isset($data['hydra:member']) ? $data['hydra:member'] : $data['member'];
            echo "   Number of clients: " . count($clients) . "\n";
        }
    }

    echo "\n2. Testing POST request...\n";
    $testData = [
        'firstName' => 'Test',
        'lastName' => 'Client ' . time(),
        'email' => 'test' . time() . '@example.com',
        'phone' => '+1234567890',
        'address' => '123 Test Street, Test City'
    ];
    
    $response = $httpClient->request('POST', $apiUrl, [
        'headers' => [
            'Content-Type' => 'application/ld+json',
            'Accept' => 'application/ld+json',
        ],
        'body' => json_encode($testData),
        'verify_peer' => false,
        'verify_host' => false,
    ]);

    $statusCode = $response->getStatusCode();
    echo "   Status code: $statusCode\n";

    $contentType = $response->getHeaders()['content-type'][0] ?? 'unknown';
    echo "   Content type: $contentType\n";

    $content = $response->getContent();
    echo "   Response: $content\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
