<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
requireAjaxRole('Staff');

$query = trim($_GET['q'] ?? '');
$orders = searchOrders($query);

$list = array();
foreach ($orders as $o) {
    $list[] = array(
        'order_code' => $o['order_code'],
        'customer_name' => $o['customer_name'],
        'outlet' => $o['outlet'],
        'order_option' => $o['order_option'],
        'order_status' => $o['order_status'],
        'staff_note' => $o['staff_note'],
        'updated_at' => $o['updated_at']
    );
}

jsonResponse(array(
    'ok' => true,
    'query' => $query,
    'count' => count($list),
    'orders' => $list
));
?>
