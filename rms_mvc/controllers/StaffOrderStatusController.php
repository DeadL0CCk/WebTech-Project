<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('StaffOrderStatusIndexController.php');
}

$orderCode = strtoupper(trim($_POST['order_code'] ?? ''));
$newStatus = trim($_POST['new_status'] ?? '');
$staffNote = trim($_POST['staff_note'] ?? '');

$order = getOrderByCode($orderCode);
if (!$order) {
    setFlash('error', 'Order ID not found in Branch Order Queue.');
    redirectTo('StaffOrderStatusIndexController.php');
}
if (!in_array($newStatus, VALID_ORDER_STATUSES, true)) {
    setFlash('error', 'Please select a valid new order status.');
    redirectTo('StaffOrderStatusIndexController.php?orderCode=' . urlencode($orderCode));
}
if ($newStatus === 'Cancelled (Refund 7-10 Days)' && $staffNote === '') {
    setFlash('error', 'Enter a staff note / cancellation reason for refund status.');
    redirectTo('StaffOrderStatusIndexController.php?orderCode=' . urlencode($orderCode));
}

$updated = updateOrderStatus($orderCode, $newStatus, $staffNote);
if ($updated) {
    if ($newStatus === 'Cancelled (Refund 7-10 Days)') {
        $newSettlement = 'Refund Initiated (7-10 Working Days)';
    } elseif ($newStatus === 'Cancelled (No Charge - COD / Pay at Outlet)') {
        $newSettlement = 'No Charge (Cancelled)';
    } else {
        $newSettlement = null;
    }

    if ($newSettlement !== null) {
        syncOrderBilling(
            $orderCode,
            $order['payment_option'],
            $newSettlement,
            $order['discount'],
            $order['vat'],
            $order['total_amount'],
            $order['mock_trx_id'] ?? ''
        );
        saveOrUpdateInvoice(array(
            'slip_id' => $order['slip_id'],
            'order_code' => $orderCode,
            'order_option' => $order['order_option'],
            'payment_option' => $order['payment_option'],
            'mock_trx_id' => $order['mock_trx_id'] ?? '',
            'subtotal' => $order['subtotal'],
            'discount' => $order['discount'],
            'vat' => $order['vat'],
            'total_amount' => $order['total_amount'],
            'settlement_status' => $newSettlement
        ));
    }

    setFlash('ok', 'Order ' . $orderCode . ' updated to "' . $newStatus . '".');
} else {
    setFlash('error', 'Failed to update order status.');
}

redirectTo('StaffOrderStatusIndexController.php?orderCode=' . urlencode($orderCode));
?>
