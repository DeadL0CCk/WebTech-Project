<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
requireControllerRole('Customer');

$query = trim($_GET['q'] ?? '');
$orderCode = trim($_GET['orderCode'] ?? '');

$myOrders = getOrdersByCustomer($_SESSION['customer_code'] ?? '', $_SESSION['phone'] ?? '');
$filtered = searchOrders($query, $myOrders);

$selected = null;
if ($orderCode !== '') {
    foreach ($myOrders as $o) {
        if (strcasecmp($o['order_code'], $orderCode) === 0) {
            $selected = $o;
            break;
        }
    }
}

$_SESSION['customer_orders'] = $filtered;
$_SESSION['customer_orders_query'] = $query;
$_SESSION['customer_selected_order'] = $selected;

redirectTo('../views/customer_orders.php');
?>
