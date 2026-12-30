<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
require_once(__DIR__ . '/../models/Food.php');
requireControllerRole('Staff');

$_SESSION['staff_customers_list'] = getAllCustomers();
$_SESSION['staff_foods_list'] = getAvailableFoods();
$_SESSION['staff_cart'] = $_SESSION['staff_cart'] ?? array();

redirectTo('../views/staff_orders.php');
?>
