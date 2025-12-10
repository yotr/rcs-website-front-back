<?php

declare(strict_types=1);

/**
 * Set CORS headers with origin validation.
 * Only allows requests from localhost or http://rcs.edu.eg/
 */
function setCorsHeaders(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    
    // Check if origin is allowed
    $allowedOrigin = null;
    
    if ($origin !== '') {
        // Parse the origin to get scheme, host, and port
        $parsed = parse_url($origin);
        $host = $parsed['host'] ?? '';
        $scheme = $parsed['scheme'] ?? '';
        $port = $parsed['port'] ?? null;
        
        // Check for localhost (any port)
        if ($host === 'localhost' || $host === '127.0.0.1') {
            $allowedOrigin = $origin;
        }
        // Check for rcs.edu.eg (http or https, any port)
        elseif ($host === 'rcs.edu.eg' || $host === 'www.rcs.edu.eg') {
            $allowedOrigin = $origin;
        }
    }
    
    // Set CORS headers
    if ($allowedOrigin !== null) {
        header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    }
    
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With');
    header('Access-Control-Max-Age: 3600');
    header('Access-Control-Allow-Credentials: false');
}

function sendJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    // CORS headers should be set before calling sendJson

    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
}

/**
 * Decode JSON request body.
 *
 * @return array<string, mixed>
 */
function jsonInput(): array
{
    $input = trim((string)file_get_contents('php://input'));
    if ($input === '') {
        return [];
    }

    try {
        /** @var array<string, mixed> */
        return json_decode($input, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        sendJson([
            'error' => 'Invalid JSON payload',
            'details' => $exception->getMessage(),
        ], 400);
    }
}

