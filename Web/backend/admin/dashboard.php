<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$controller = new Controllers\ReservationController(getConnection());

$filters = [
    'date' => $_GET['date'] ?? null,
    'purpose' => $_GET['purpose'] ?? null,
    'status' => $_GET['status'] ?? null,
];

$reservations = $controller->listReservations(array_filter($filters));
$reports = $controller->getReports();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Malvar Bat Cave Café</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <style>
        .dashboard {
            display: grid;
            grid-template-columns: 270px 1fr;
            min-height: 100vh;
        }

        .sidebar {
            background: rgba(18, 18, 26, 0.95);
            padding: 2rem 1.5rem;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar h2 {
            font-family: "Poppins", sans-serif;
            margin-top: 0;
        }

        .sidebar nav ul {
            list-style: none;
            padding: 0;
            margin: 2rem 0;
            display: grid;
            gap: 1rem;
        }

        .sidebar nav a {
            display: block;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            transition: var(--transition-base);
        }

        .sidebar nav a:hover {
            background: rgba(233, 69, 96, 0.2);
        }

        .content {
            padding: 2rem;
            background: rgba(13, 13, 13, 0.92);
        }

        .dashboard-cards {
            display: grid;
            gap: 1.5rem;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            margin-bottom: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            text-align: left;
            font-size: 0.9rem;
        }

        table th {
            font-family: "Poppins", sans-serif;
        }

        .actions button {
            margin-right: 0.35rem;
            margin-bottom: 0.35rem;
            border: none;
            border-radius: 10px;
            padding: 0.4rem 0.8rem;
            cursor: pointer;
            background: rgba(233, 69, 96, 0.25);
            color: var(--text-light);
        }
    </style>
    <script>
        function approve(id) {
            fetch('../controllers/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action: 'approve' })
            }).then(() => location.reload());
        }

        function reject(id) {
            const reason = prompt('Reason for rejection:');
            if (!reason) return;
            fetch('../controllers/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action: 'reject', reason })
            }).then(() => location.reload());
        }

        function cancel(id) {
            const reason = prompt('Reason for cancellation:');
            if (!reason) return;
            fetch('../controllers/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action: 'cancel', reason })
            }).then(() => location.reload());
        }

        function verifyPayment(id) {
            fetch('../controllers/update_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, status: 'verified' })
            }).then(() => location.reload());
        }
    </script>
</head>

<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2>Admin Panel</h2>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="#reservations">Reservations</a></li>
                    <li><a href="#reports">Reports</a></li>
                    <li><a href="backup.php">Database Backup</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="content">
            <section id="stats">
                <h2>Overview</h2>
                <div class="dashboard-cards">
                    <div class="card">
                        <h3>Total Income</h3>
                        <p>₱<?php echo number_format((float) $reports['total_income'], 2); ?></p>
                    </div>
                    <div class="card">
                        <h3>Peak Hours</h3>
                        <?php if (!empty($reports['peak_hours'])): ?>
                            <ul>
                                <?php foreach ($reports['peak_hours'] as $hour => $count): ?>
                                    <li><?php echo htmlspecialchars($hour, ENT_QUOTES, 'UTF-8'); ?> — <?php echo (int) $count; ?> bookings</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>No data yet.</p>
                        <?php endif; ?>
                    </div>
                    <div class="card">
                        <h3>Most Booked Days</h3>
                        <?php if (!empty($reports['most_booked_days'])): ?>
                            <ul>
                                <?php foreach ($reports['most_booked_days'] as $day => $count): ?>
                                    <li><?php echo htmlspecialchars($day, ENT_QUOTES, 'UTF-8'); ?> — <?php echo (int) $count; ?> bookings</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>No data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section id="reservations" class="card">
                <h2>Reservations</h2>
                <form method="get" style="display:flex; gap:1rem; flex-wrap:wrap; margin-bottom:1rem;">
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filters['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <select name="purpose">
                        <option value="">All Purposes</option>
                        <option value="Study" <?php echo ($filters['purpose'] ?? '') === 'Study' ? 'selected' : ''; ?>>Study</option>
                        <option value="Function" <?php echo ($filters['purpose'] ?? '') === 'Function' ? 'selected' : ''; ?>>Function</option>
                    </select>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (['pending', 'approved', 'rejected', 'cancelled', 'no-show'] as $status): ?>
                            <option value="<?php echo $status; ?>" <?php echo ($filters['status'] ?? '') === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline" type="submit">Filter</button>
                </form>

                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Persons</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $row): ?>
                                <?php
                                $conflictChip = '';
                                if ($row['purpose'] === 'Function' && $row['status'] === 'pending') {
                                    $conflictChip = 'data-conflict="danger"';
                                } elseif ($row['persons'] >= (MAX_PERSONS * 0.8)) {
                                    $conflictChip = 'data-conflict="warning"';
                                }
                                ?>
                                <tr <?php echo $conflictChip; ?>>
                                    <td><?php echo (int) $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['reservation_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['start_time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['purpose'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $row['persons']; ?></td>
                                    <td>₱<?php echo number_format((float) $row['total_cost'], 2); ?></td>
                                    <td>
                                        <span class="status-chip <?php echo htmlspecialchars($row['payment_status'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo ucfirst($row['payment_status']); ?>
                                        </span>
                                        <?php if ($row['payment_proof']): ?>
                                            <div><a href="../../uploads/<?php echo htmlspecialchars($row['payment_proof'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">View Proof</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="status-chip <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td class="actions">
                                        <button onclick="approve(<?php echo (int) $row['id']; ?>)">Approve</button>
                                        <button onclick="reject(<?php echo (int) $row['id']; ?>)">Reject</button>
                                        <button onclick="cancel(<?php echo (int) $row['id']; ?>)">Cancel</button>
                                        <?php if ($row['payment_status'] !== 'verified'): ?>
                                            <button onclick="verifyPayment(<?php echo (int) $row['id']; ?>)">Verify Payment</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="reports" class="card" style="margin-top:2rem;">
                <h2>Reports Snapshot</h2>
                <p>Monitor trends to optimize operations. Export full reports soon.</p>
            </section>
        </main>
    </div>
</body>

</html>

