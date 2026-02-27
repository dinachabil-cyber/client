<?php
require __DIR__.'/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Create kernel
$kernel = new Kernel('dev', true);
$kernel->boot();

// Create request
$request = Request::create('/clients', 'GET');

// Handle request
$response = $kernel->handle($request);

// Check response
echo "Response status: " . $response->getStatusCode() . "\n";
echo "Response headers: " . json_encode($response->headers->all(), JSON_PRETTY_PRINT) . "\n";
echo "Response content (first 500 characters): " . substr($response->getContent(), 0, 500) . "\n";

// Shutdown kernel
$kernel->shutdown();
