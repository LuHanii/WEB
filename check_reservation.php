<?php
require_once __DIR__ . '/backend/includes/bootstrap.php';

$reservation = null;
$error = null;

if (!empty($_GET['email']) && !empty($_GET['reference'])) {
    try {
        $controller = new Controllers\ReservationController(getConnection());
        $reservation = $controller->getReservationStatus($_GET['email'], $_GET['reference']);
        if (!$reservation) {
            $error = 'No reservation found for the provided details.';
        }
    } catch (Throwable $throwable) {
        $error = $throwable->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Reservation | Malvar Bat Cave Café</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body>
    <main class="wrapper">
        <section class="sections">
            <div class="card">
                <h3>Lookup Reservation</h3>
                <form class="form-inline" method="get">
                    <input type="email" name="email" placeholder="you@studentmail.com" value="<?php echo htmlspecialchars($_GET['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                    <input type="text" name="reference" placeholder="Reference Code" value="<?php echo htmlspecialchars($_GET['reference'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                    <button class="btn btn-outline" type="submit">Check Status</button>
                </form>
            </div>

<?php if (isset($_GET['status'])): ?>
                <?php if ($_GET['status'] === 'uploaded'): ?>
                    <div class="alert alert-success show">Payment proof uploaded. We’ll notify you once verified.</div>
                <?php elseif ($_GET['status'] === 'cancelled'): ?>
                    <div class="alert alert-success show">Reservation cancelled. Downpayment refund will be processed within 3-5 business days.</div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error show"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php elseif ($reservation): ?>
                <div class="card">
                    <h3>Status: <span class="status-chip <?php echo htmlspecialchars($reservation['status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo ucfirst($reservation['status']); ?></span></h3>
                    <p><strong>Reference:</strong> <?php echo htmlspecialchars($reservation['reference_code'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Date:</strong> <?php echo htmlspecialchars($reservation['reservation_date'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Start Time:</strong> <?php echo htmlspecialchars($reservation['start_time'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Persons:</strong> <?php echo (int) $reservation['persons']; ?></p>
                    <p><strong>Total Cost:</strong> ₱<?php echo number_format((float) $reservation['total_cost'], 2); ?></p>
                    <p><strong>Downpayment:</strong> ₱<?php echo number_format((float) $reservation['downpayment_amount'], 2); ?></p>

                    <h4>Payment Status: <span class="status-chip <?php echo htmlspecialchars($reservation['payment_status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo ucfirst($reservation['payment_status']); ?></span></h4>

                    <?php if ($reservation['payment_status'] !== 'verified'): ?>
                        <form action="backend/admin/upload_payment.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="reservation_id" value="<?php echo (int) $reservation['id']; ?>">
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($reservation['contact_email'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="reference" value="<?php echo htmlspecialchars($reservation['reference_code'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="form-group full">
                                <label for="payment_proof">Upload Payment Proof</label>
                                <input type="file" name="payment_proof" id="payment_proof" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" required>
                            </div>
                            <button class="btn btn-primary" type="submit">Submit Proof</button>
                        </form>
                    <?php endif; ?>

                    <?php
                    $now = new DateTime('now', new DateTimeZone(TIMEZONE));
                    $start = new DateTime($reservation['reservation_date'] . ' ' . $reservation['start_time'], new DateTimeZone(TIMEZONE));
                    $diffHours = ($start->getTimestamp() - $now->getTimestamp()) / 3600;
                    ?>

                    <?php if ($diffHours > 0 && $diffHours < 0.5 && $reservation['status'] === 'approved'): ?>
                        <div class="alert alert-warning show">Arrived early, please wait while we prepare your pod. Admin will allow early check-in if the slot is clear.</div>
                    <?php endif; ?>

                    <?php if ($diffHours >= 24 && !in_array($reservation['status'], ['cancelled', 'rejected'], true)): ?>
                        <form action="backend/controllers/cancel_reservation.php" method="post" class="form-inline" style="margin-top: 1.5rem;">
                            <input type="hidden" name="reservation_id" value="<?php echo (int) $reservation['id']; ?>">
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($reservation['contact_email'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="reference" value="<?php echo htmlspecialchars($reservation['reference_code'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="text" name="reason" placeholder="Reason for cancellation" required>
                            <button class="btn btn-outline" type="submit">Cancel Reservation (Full Refund)</button>
                        </form>
                    <?php elseif ($diffHours >= 3 && $diffHours < 24 && !in_array($reservation['status'], ['cancelled', 'rejected'], true)): ?>
                        <div class="alert alert-warning show">Cancellation allowed but downpayment is forfeited (3–24 hours before start). Please contact admin for processing.</div>
                    <?php elseif ($diffHours < 3 && $diffHours > 0 && !in_array($reservation['status'], ['cancelled', 'rejected'], true)): ?>
                        <div class="alert alert-error show">Cancellation disabled within 3 hours of start time.</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>

