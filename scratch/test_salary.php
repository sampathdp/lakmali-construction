<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['company_id'] = 1;

$_GET['action'] = 'generate_payroll';
$_GET['month'] = 7;
$_GET['year'] = 2026;

chdir('Ajax/php');
require 'salary.php';
?>
