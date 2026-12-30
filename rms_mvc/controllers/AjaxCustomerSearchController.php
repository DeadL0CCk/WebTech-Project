<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
requireAjaxRole('Staff');

$query = trim($_GET['q'] ?? '');
$customers = searchCustomers($query);

$list = array();
foreach ($customers as $c) {
    $list[] = array(
        'id' => (int)$c['id'],
        'customer_code' => $c['customer_code'],
        'full_name' => $c['full_name'],
        'phone' => $c['phone'],
        'email' => $c['email'] ?? '',
        'outlet' => $c['outlet'],
        'order_option' => $c['order_option'],
        'address_or_token' => $c['address_or_token']
    );
}

jsonResponse(array(
    'ok' => true,
    'query' => $query,
    'count' => count($list),
    'customers' => $list
));
?>
