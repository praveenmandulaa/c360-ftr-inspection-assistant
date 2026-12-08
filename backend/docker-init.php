<?php
for ($i=0;$i<90;$i++) {
 try {
  $pdo=new PDO('sqlsrv:Server='.getenv('DB_HOST').',1433;Database=master;Encrypt=yes;TrustServerCertificate=yes',getenv('DB_USERNAME'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $pdo->exec("IF DB_ID('c360_ftr') IS NULL CREATE DATABASE c360_ftr");
  passthru('php artisan migrate --force', $code); if ($code) exit($code);
  passthru('php artisan db:seed --force', $code); exit($code);
 } catch (PDOException $e) { sleep(2); }
}
fwrite(STDERR,"SQL Server readiness timed out\n"); exit(1);
