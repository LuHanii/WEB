<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();
requireOnline();

$required = ['full_name', 'reservation_date', 'start_time', 'duration', 'purpose', 'persons', 'student_id', 'email', 'phone', 'captcha_answer'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        jsonResponse(['error' => 'Please complete all required fields.'], 422);
    }
}

$namePattern = "/^[A-Za-zÀ-ÿ\s'.-]+$/u";
if (!preg_match($namePattern, $_POST['full_name'])) {
    jsonResponse(['error' => 'Full name must contain letters and spaces only.'], 422);
}

if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Invalid email address.'], 422);
}

if (!preg_match('/^[0-9]{7,15}$/', $_POST['phone'])) {
    jsonResponse(['error' => 'Phone number must contain digits only.'], 422);
}

if ((int) $_POST['persons'] > MAX_PERSONS) {
    jsonResponse(['error' => 'Maximum capacity is 20 persons.'], 422);
}

try {
    $db = getConnection();
    $db->beginTransaction();

    $controller = new ReservationController($db);
    $reservation = $controller->createReservation($_POST);

    $db->commit();

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $baseUrl = $scheme . '://' . $host;

    $emailBody = sprintf(
        '<p>Hi %s,</p>
        <p>Thanks for reserving a slot at Malvar Bat Cave Café. Your reservation is pending admin approval.</p>
        <p><strong>Details</strong><br>
        Date: %s<br>
        Start Time: %s<br>
        Reference Code: %s<br>
        Downpayment Due: ₱%0.2f</p>
        <p>Please pay 50%% of the total via GCash 09XX-XXX-XXXX and upload your proof using the link below:</p>
        <p><a href="%s">Upload Payment Proof</a></p>
        <p>Arrive within 30 minutes of your start time to avoid no-show status.</p>
        <p>— Malvar Bat Cave Café Team</p>',
        htmlspecialchars($_POST['full_name'], ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($reservation['reservation_date'], ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($reservation['start_time'], ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($reservation['reference_code'], ENT_QUOTES, 'UTF-8'),
        $reservation['downpayment_amount'],
        sprintf('%s/check_reservation.php?email=%s&reference=%s', $baseUrl, rawurlencode($_POST['email']), rawurlencode($reservation['reference_code']))
    );

    sendEmail($_POST['email'], 'Reservation Received', $emailBody);

    jsonResponse([
        'message' => 'Reservation submitted. Status: Pending Admin Approval.',
        'reference_code' => $reservation['reference_code'],
    ]);
} catch (Throwable $throwable) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

