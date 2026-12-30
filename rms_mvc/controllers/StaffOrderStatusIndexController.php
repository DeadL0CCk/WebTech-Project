<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
requireControllerRole('Staff');

$query = trim($_GET['q'] ?? '');
$orderCode = trim($_GET['orderCode'] ?? '');

$orders = searchOrders($query);
$selected = $orderCode !== '' ? getOrderByCode($orderCode) : ($orders[0] ?? null);

$_SESSION['staff_status_orders'] = $orders;
$_SESSION['staff_status_query'] = $query;
$_SESSION['staff_status_selected'] = $selected;

redirectTo('../views/staff_order_status.php');
?>
