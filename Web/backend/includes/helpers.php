<?php
declare(strict_types=1);

use Models\ReservationModel;

function sanitizeString(string $value): string
{
    return trim(filter_var($value, FILTER_SANITIZE_STRING));
}

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function generateReferenceCode(): string
{
    return strtoupper(bin2hex(random_bytes(4)));
}

function calculateEndTime(string $startTime, int $hours): string
{
    $start = new DateTime($startTime);
    $start->modify(sprintf('+%d hours', $hours));
    return $start->format('H:i:s');
}

function minutesSince(DateTime $time): int
{
    $now = new DateTimeImmutable('now', new DateTimeZone(TIMEZONE));
    $diff = $now->getTimestamp() - $time->getTimestamp();
    return (int) floor($diff / 60);
}

function validateOperatingHours(DateTimeInterface $start, DateTimeInterface $end): bool
{
    $opening = (clone $start)->setTime(OPERATING_OPEN_HOUR, 0);
    $closing = (clone $opening)->modify('+12 hours'); // 1 PM to 1 AM = 12 hours
    if ($end < $start) {
        $end = (clone $end)->modify('+1 day');
    }
    return $start >= $opening && $end <= $closing;
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'Invalid request method.'], 405);
    }
}

function requireOnline(): void
{
    if (!$GLOBALS['system_online']) {
        jsonResponse(['error' => 'Reservation system undergoing maintenance.'], 503);
    }
}

function saveUpload(array $file, string $targetDir): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    if ($ext && !in_array(strtolower($ext), $allowed, true)) {
        throw new RuntimeException('Invalid file type for payment proof.');
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $filename = sprintf('%s.%s', bin2hex(random_bytes(8)), $ext ?: 'jpg');
    $destination = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to store uploaded file.');
    }

    return $filename;
}

function requireLogin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

