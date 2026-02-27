<?php
require __DIR__.'/vendor/autoload.php';
use Symfony\Component\HttpClient\HttpClient;

echo '=== Testing front-end route ===' . PHP_EOL;
$client = HttpClient::create();
$response = $client->request('GET', 'https://docmanager.ddev.site/clients', [
    'verify_peer' => false,
    'verify_host' => false,
]);
echo 'Status code: ' . $response->getStatusCode() . PHP_EOL;
echo 'Content type: ' . ($response->getHeaders()['content-type'][0] ?? 'unknown') . PHP_EOL;
echo 'Response (first 300 chars): ' . substr($response->getContent(), 0, 300) . PHP_EOL;

echo PHP_EOL . '=== Testing API route ===' . PHP_EOL;
$response = $client->request('GET', 'https://docmanager.ddev.site/api/clients', [
    'verify_peer' => false,
    'verify_host' => false,
]);
echo 'Status code: ' . $response->getStatusCode() . PHP_EOL;
echo 'Content type: ' . ($response->getHeaders()['content-type'][0] ?? 'unknown') . PHP_EOL;
echo 'Response (first 300 chars): ' . substr($response->getContent(), 0, 300) . PHP_EOL;
