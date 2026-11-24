<?php
header('Content-Type: text/plain');
echo "PHP version: " . PHP_VERSION . "\n";
echo "pdo_sqlite: " . (extension_loaded('pdo_sqlite') ? 'ON' : 'OFF') . "\n";
echo "folder writable: " . (is_writable(__DIR__) ? 'yes' : 'NO') . "\n";
echo "php.ini: " . php_ini_loaded_file() . "\n";
?>
