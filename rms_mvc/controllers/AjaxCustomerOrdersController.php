<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
requireAjaxRole('Customer');

$query = trim($_GET['q'] ?? '');
$orderCode = strtoupper(trim($_GET['orderCode'] ?? ''));

$myOrders = getOrdersByCustomer($_SESSION['customer_code'] ?? '', $_SESSION['phone'] ?? '');
$filtered = searchOrders($query, $myOrders);

$formatOrder = function ($o) {
    return array(
        'order_code' => $o['order_code'],
        'outlet' => $o['outlet'],
        'order_option' => $o['order_option'],
        'payment_option' => $o['payment_option'],
        'total_amount' => (float)$o['total_amount'],
        'order_status' => $o['order_status'],
        'settlement_status' => $o['settlement_status'],
        'fulfillment_detail' => $o['fulfillment_detail'],
        'updated_at' => $o['updated_at']
    );
};

$list = array();
foreach ($filtered as $o) {
    $list[] = $formatOrder($o);
}

$selected = null;
if ($orderCode !== '') {
    foreach ($myOrders as $o) {
        if (strcasecmp($o['order_code'], $orderCode) === 0) {
            $selected = $formatOrder($o);
            break;
        }
    }
}

jsonResponse(array(
    'ok' => true,
    'query' => $query,
    'count' => count($list),
    'orders' => $list,
    'selected' => $selected
));
?>
