<?php
// CLI-only idempotent schema initializer & upgrade script.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require __DIR__ . '/../config/config.php';

$sqlFile = __DIR__ . '/smart_school.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "Missing schema file: $sqlFile\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
// Execute statement-by-statement for strict compatibility across MySQL/MariaDB drivers.
$statements = array_filter(
    array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $sql))),
    static fn($s) => $s !== ''
);

foreach ($statements as $stmt) {
    $db->exec($stmt);
}

// Safe upgrades for pre-existing older databases.
$hasBlood = $db->query("SHOW COLUMNS FROM `student` LIKE 's_blood_group'")->fetch();
if (!$hasBlood) {
    $db->exec("ALTER TABLE `student` ADD `s_blood_group` VARCHAR(5) NULL AFTER `s_contact_no`");
}

// Seed reference classes and subjects on a fresh database so registration dropdowns are populated.
$seedFile = __DIR__ . '/seed.sql';
$classCount = (int)$db->query('SELECT COUNT(*) FROM `class`')->fetchColumn();
if ($classCount === 0 && is_file($seedFile)) {
    $seedSql = file_get_contents($seedFile);
    $seedStatements = array_filter(
        array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $seedSql))),
        static fn($s) => $s !== ''
    );
    foreach ($seedStatements as $stmt) {
        $db->exec($stmt);
    }
    echo "Seeded reference classes and subjects.\n";
}

// Optional initial admin bootstrap when ADMIN_EMAIL and ADMIN_PASSWORD are provided.
$adminEmail = strtolower(trim(getenv('ADMIN_EMAIL') ?: ''));
$adminPass = (string)(getenv('ADMIN_PASSWORD') ?: '');
$adminName = trim(getenv('ADMIN_NAME') ?: 'School Admin');
if ($adminEmail !== '' && strlen($adminPass) >= 8) {
    $check = $db->prepare('SELECT st_id FROM staff WHERE st_email = ?');
    $check->execute([$adminEmail]);
    if (!$check->fetch()) {
        $ins = $db->prepare("INSERT INTO staff (st_name, st_email, st_address, st_contact_no, st_password, st_designation) VALUES (?, ?, '', '', ?, 'Admin')");
        $ins->execute([$adminName, $adminEmail, password_hash($adminPass, PASSWORD_DEFAULT)]);
        echo "Created initial admin account: $adminEmail\n";
    }
}

echo "Database schema initialized successfully.\n";
