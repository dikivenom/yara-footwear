<?php
$start = microtime(true);
require "vendor/autoload.php";
$autoload_time = microtime(true) - $start;

$start = microtime(true);
$app = require_once 'bootstrap/app.php';
$bootstrap_time = microtime(true) - $start;

echo "Autoload: " . number_format($autoload_time * 1000, 2) . "ms\n";
echo "Bootstrap: " . number_format($bootstrap_time * 1000, 2) . "ms\n";
echo "Total: " . number_format(($autoload_time + $bootstrap_time) * 1000, 2) . "ms\n";
