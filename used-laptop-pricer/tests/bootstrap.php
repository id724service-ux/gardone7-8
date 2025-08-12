<?php
// Minimal bootstrap for unit-like tests of pure PHP classes.
require_once __DIR__ . '/../includes/class-ulp-calculator.php';
require_once __DIR__ . '/../includes/class-ulp-mapper.php';
require_once __DIR__ . '/../includes/class-ulp-importer.php';
require_once __DIR__ . '/../includes/class-ulp-bulk-edit.php';

// Define WP stubs for tests where needed
if (!function_exists('__')) { function __($t){ return $t; } }