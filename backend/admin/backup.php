<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$backupDir = __DIR__ . '/../../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$filename = sprintf('backup_%s.sql', date('Ymd_His'));
$filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;

$command = sprintf(
    'mysqldump --host=%s --user=%s --password=%s %s > %s',
    escapeshellarg(DB_HOST),
    escapeshellarg(DB_USER),
    escapeshellarg(DB_PASS),
    escapeshellarg(DB_NAME),
    escapeshellarg($filepath)
);

$success = false;
if (function_exists('shell_exec')) {
    shell_exec($command);
    $success = file_exists($filepath);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
</head>

<body>
    <main class="maintenance">
        <div class="maintenance-card">
            <h2>Database Backup</h2>
            <?php if ($success): ?>
                <p>Backup created successfully.</p>
                <p><a class="btn btn-outline" href="../../backups/<?php echo htmlspecialchars($filename, ENT_QUOTES, 'UTF-8'); ?>">Download Backup</a></p>
            <?php else: ?>
                <p>Unable to create backup. Please ensure mysqldump is installed and accessible.</p>
                <pre><?php echo htmlspecialchars($command, ENT_QUOTES, 'UTF-8'); ?></pre>
            <?php endif; ?>
            <p><a class="btn btn-primary" href="dashboard.php">Return to Dashboard</a></p>
        </div>
    </main>
</body>

</html>

