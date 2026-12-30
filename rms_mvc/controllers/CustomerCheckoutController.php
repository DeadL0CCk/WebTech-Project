<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('CustomerCheckoutIndexController.php');
}

$customerName = trim($_POST['customer_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$outlet = trim($_POST['outlet'] ?? '');
$orderOption = trim($_POST['order_option'] ?? '');
$detail = trim($_POST['fulfillment_detail'] ?? '');
$paymentOption = trim($_POST['payment_option'] ?? '');
$mockTrxId = trim($_POST['mock_trx_id'] ?? '');
$discountRaw = trim($_POST['discount'] ?? '0');

$cart = $_SESSION['customer_cart'] ?? array();
if (empty($cart)) {
    setFlash('error', 'Your cart is empty. Please add items on Browse Menu & Cart first.');
    redirectTo('CustomerMenuIndexController.php');
}

if (!isValidName($customerName)) {
    setFlash('error', 'Enter a valid customer name (letters and spaces, 2-60 chars).');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (!isValidBdPhone($phone)) {
    setFlash('error', 'Enter a valid 11-digit BD mobile number.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (!in_array($outlet, VALID_OUTLETS, true)) {
    setFlash('error', 'Select a valid outlet.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (!in_array($orderOption, VALID_ORDER_OPTIONS, true)) {
    setFlash('error', 'Select a valid order option.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (strlen($detail) < 3) {
    setFlash('error', 'Provide delivery address, pickup time, or dine-in guests & time.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (!in_array($paymentOption, VALID_PAYMENTS, true)) {
    setFlash('error', 'Select a valid payment option.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if ($orderOption === 'Dine-in Reservation' && $paymentOption !== 'Pay at Outlet (Dine-in)') {
    setFlash('error', 'Dine-in Reservation must use Pay at Outlet (Dine-in).');
    redirectTo('CustomerCheckoutIndexController.php');
}
if ($orderOption === 'Delivery' && $paymentOption === 'Pay at Outlet (Dine-in)') {
    setFlash('error', 'Delivery orders cannot use Pay at Outlet (Dine-in).');
    redirectTo('CustomerCheckoutIndexController.php');
}
if ($orderOption === 'Pre-order / Pickup' && $paymentOption === 'Cash on Delivery (COD)') {
    setFlash('error', 'Pre-order / Pickup orders cannot use Cash on Delivery (COD).');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (isExternalGateway($paymentOption) && !isValidTrxId($mockTrxId)) {
    setFlash('error', 'Valid Mock Transaction ID (6-30 alphanumeric/hyphen chars) is required for external gateway payments.');
    redirectTo('CustomerCheckoutIndexController.php');
}
if (!is_numeric($discountRaw) || (float)$discountRaw < 0 || (float)$discountRaw > 100) {
    setFlash('error', 'Promo discount must be between 0% and 100%.');
    redirectTo('CustomerCheckoutIndexController.php');
}

$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += (float)$item['line_total'];
}
$totals = calculateInvoiceTotals($subtotal, (float)$discountRaw);
$settlementStatus = isExternalGateway($paymentOption)
    ? 'Pre-paid via External Gateway'
    : 'Pending (COD / Pay at Outlet)';

$order = saveOrder(array(
    'customer_code' => $_SESSION['customer_code'] ?? '',
    'customer_name' => $customerName,
    'phone' => $phone,
    'outlet' => $outlet,
    'order_option' => $orderOption,
    'payment_option' => $paymentOption,
    'mock_trx_id' => $mockTrxId,
    'fulfillment_detail' => $detail,
    'items' => $cart,
    'subtotal' => $totals['subtotal'],
    'discount' => $totals['discount'],
    'vat' => $totals['vat'],
    'total_amount' => $totals['total_amount'],
    'settlement_status' => $settlementStatus,
    'order_status' => 'Pending Confirmation',
    'staff_note' => 'Order placed by customer (awaiting staff confirmation)'
));

if ($order) {
    saveOrUpdateInvoice(array(
        'slip_id' => $order['slip_id'],
        'order_code' => $order['order_code'],
        'order_option' => $order['order_option'],
        'payment_option' => $order['payment_option'],
        'mock_trx_id' => $mockTrxId,
        'subtotal' => $totals['subtotal'],
        'discount' => $totals['discount'],
        'vat' => $totals['vat'],
        'total_amount' => $totals['total_amount'],
        'settlement_status' => $settlementStatus
    ));
    $_SESSION['last_receipt'] = $order;
    $_SESSION['customer_cart'] = array();
    setFlash('ok', 'Order ' . $order['order_code'] . ' placed! Status: Pending Confirmation. You can print your receipt below.');
} else {
    setFlash('error', 'Failed to place order. Please try again.');
}

redirectTo('CustomerCheckoutIndexController.php');
?>
