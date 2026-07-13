<?php

require __DIR__ . '/../config/database.php';

$pdo = db_connection();

$files = glob(__DIR__ . '/seeds/*.sql');
sort($files);

foreach ($files as $file) {
    $sql = file_get_contents($file);
    $pdo->exec($sql);
    echo 'seeded ' . basename($file) . "\n";
}

echo "Seeding complete.\n";
