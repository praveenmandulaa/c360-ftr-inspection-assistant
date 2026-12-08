<?php

$ready = false;

$host = getenv('DB_HOST');
$user = getenv('DB_USERNAME');
$password = getenv('DB_PASSWORD');

$dsn = "sqlsrv:Server={$host},1433;Encrypt=yes;TrustServerCertificate=yes";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
];

for ($i = 1; $i <= 90; $i++) {
    try {
        $master = new PDO(
            $dsn . ';Database=master',
            $user,
            $password,
            $options
        );

        $master->exec(
            "IF DB_ID('c360_ftr') IS NULL
             CREATE DATABASE c360_ftr"
        );

        // Verify the application database is accessible.
        $database = new PDO(
            $dsn . ';Database=c360_ftr',
            $user,
            $password,
            $options
        );

        $database->query('SELECT 1');

        echo "SQL Server application database is ready.\n";

        $ready = true;
        break;

    } catch (PDOException $e) {
        echo "Waiting for SQL Server ({$i}/90)...\n";
        sleep(2);
    }
}

if (!$ready) {
    fwrite(STDERR, "SQL Server readiness timed out.\n");
    exit(1);
}

passthru('php artisan migrate --force', $code);

if ($code !== 0) {
    exit($code);
}

passthru('php artisan db:seed --force', $code);

exit($code);
