<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Customer');

$profile = getCustomerByCode($_SESSION['customer_code'] ?? '');
if ($profile) {
    $_SESSION['customer_profile'] = $profile;
}

$cart = $_SESSION['customer_cart'] ?? array();
$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += (float)$item['line_total'];
}
if ($subtotal <= 0 && isset($_SESSION['last_receipt'])) {
    $subtotal = (float)$_SESSION['last_receipt']['subtotal'];
}

$_SESSION['checkout_next_order_code'] = nextOrderCode();
$_SESSION['checkout_next_slip_id'] = str_replace('ORD-', 'INV-', $_SESSION['checkout_next_order_code']);
$_SESSION['checkout_subtotal'] = round($subtotal, 2);

redirectTo('../views/customer_checkout.php');
?>
