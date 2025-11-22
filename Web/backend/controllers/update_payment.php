<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Invalid request method.'], 405);
}

$payload = json_decode(file_get_contents('php://input'), true);

$id = (int) ($payload['id'] ?? 0);
$status = $payload['status'] ?? '';

if (!$id || !$status) {
    jsonResponse(['error' => 'Invalid payload.'], 422);
}

$allowed = ['unpaid', 'pending', 'verified', 'refunded', 'forfeited'];
if (!in_array($status, $allowed, true)) {
    jsonResponse(['error' => 'Invalid payment status.'], 422);
}

try {
    $controller = new ReservationController(getConnection());
    $controller->updatePayment($id, $status);
    jsonResponse(['message' => 'Payment status updated.']);
} catch (Throwable $throwable) {
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

