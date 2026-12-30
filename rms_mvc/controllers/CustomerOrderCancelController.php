<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('CustomerOrdersIndexController.php');
}

$orderCode = strtoupper(trim($_POST['order_code'] ?? ''));
if ($orderCode === '') {
    setFlash('error', 'Please select an order from your history first.');
    redirectTo('CustomerOrdersIndexController.php');
}

$myOrders = getOrdersByCustomer($_SESSION['customer_code'] ?? '', $_SESSION['phone'] ?? '');
$target = null;
foreach ($myOrders as $o) {
    if (strtoupper($o['order_code']) === $orderCode) {
        $target = $o;
        break;
    }
}

if (!$target) {
    setFlash('error', 'Order not found under your account.');
    redirectTo('CustomerOrdersIndexController.php');
}

if ($target['order_status'] !== 'Pending Confirmation') {
    setFlash('error', 'Cannot cancel ' . $orderCode . ': order is already "' . $target['order_status'] . '" (locked after confirmation).');
    redirectTo('CustomerOrdersIndexController.php?orderCode=' . urlencode($orderCode));
}

$isPrepaid = isExternalGateway($target['payment_option']);
$newStatus = $isPrepaid
    ? 'Cancelled (Refund 7-10 Days)'
    : 'Cancelled (No Charge - COD / Pay at Outlet)';
$newSettlement = $isPrepaid
    ? 'Refund Initiated (7-10 Working Days)'
    : 'No Charge (Cancelled)';
$note = $isPrepaid
    ? 'Cancelled by customer prior to confirmation (refund in 7-10 working days)'
    : 'Cancelled by customer prior to confirmation (no charge)';

$updated = updateOrderStatus($orderCode, $newStatus, $note);
if ($updated) {
    syncOrderBilling($orderCode, $target['payment_option'], $newSettlement, $target['discount'], $target['vat'], $target['total_amount'], $target['mock_trx_id'] ?? '');
    saveOrUpdateInvoice(array(
        'slip_id' => $target['slip_id'],
        'order_code' => $orderCode,
        'order_option' => $target['order_option'],
        'payment_option' => $target['payment_option'],
        'mock_trx_id' => $target['mock_trx_id'] ?? '',
        'subtotal' => $target['subtotal'],
        'discount' => $target['discount'],
        'vat' => $target['vat'],
        'total_amount' => $target['total_amount'],
        'settlement_status' => $newSettlement
    ));
    setFlash('ok', 'Order ' . $orderCode . ' cancelled. Status: ' . $newStatus . '.');
} else {
    setFlash('error', 'Failed to cancel order.');
}

redirectTo('CustomerOrdersIndexController.php?orderCode=' . urlencode($orderCode));
?>
