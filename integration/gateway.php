<?php
// Local test double for the external payment processor only.
if (getenv('APP_ENV') !== 'testing' || !in_array($_SERVER['REQUEST_URI'], ['/transaction/initialize', '/refund'], true)
    || $_SERVER['REQUEST_METHOD'] !== 'POST'
    || $_SERVER['HTTP_AUTHORIZATION'] !== 'Bearer local-test-only') {
    http_response_code(404);
    exit;
}
$input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
if ($_SERVER['REQUEST_URI'] === '/refund') {
    if (!str_starts_with($input['transaction'] ?? '', 'EB360-')) {
        http_response_code(422);
        exit;
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => true, 'data' => ['status' => 'pending']]);
    exit;
}
if (empty($input['reference']) || $input['amount'] <= 0) {
    http_response_code(422);
    exit;
}
header('Content-Type: application/json');
echo json_encode(['data' => ['authorization_url' => 'https://checkout.paystack.co/test/' . rawurlencode($input['reference'])]]);
