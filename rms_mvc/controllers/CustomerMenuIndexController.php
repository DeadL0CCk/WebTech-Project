<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Food.php');
requireControllerRole('Customer');

$query = trim($_GET['q'] ?? '');
$_SESSION['customer_menu_foods'] = searchFoods($query, true);
$_SESSION['customer_menu_query'] = $query;
$_SESSION['customer_all_available_foods'] = getAvailableFoods();
$_SESSION['customer_cart'] = $_SESSION['customer_cart'] ?? array();

redirectTo('../views/customer_menu.php');
?>
