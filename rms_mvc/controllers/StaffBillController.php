<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('StaffBillSummaryIndexController.php');
}

$orderCode = strtoupper(trim($_POST['order_code'] ?? ''));
$action = trim($_POST['action'] ?? 'generate_invoice');
$orderOption = trim($_POST['order_option'] ?? '');
$paymentOption = trim($_POST['payment_option'] ?? '');
$mockTrxId = trim($_POST['mock_trx_id'] ?? '');
$settlementStatus = trim($_POST['settlement_status'] ?? '');
$discountRaw = trim($_POST['discount'] ?? '0');

$order = getOrderByCode($orderCode);
if (!$order) {
    setFlash('error', 'Please select a valid Order ID.');
    redirectTo('StaffBillSummaryIndexController.php');
}

if (!in_array($orderOption, VALID_ORDER_OPTIONS, true)) {
    setFlash('error', 'Please select a valid Order Option.');
    redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
}
if (!in_array($paymentOption, VALID_PAYMENTS, true)) {
    setFlash('error', 'Please select a valid Payment Option.');
    redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
}
if (isExternalGateway($paymentOption) && !isValidTrxId($mockTrxId)) {
    setFlash('error', 'Valid Mock Transaction ID (6-30 chars) is required for external gateway payments.');
    redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
}
if (!is_numeric($discountRaw) || (float)$discountRaw < 0 || (float)$discountRaw > 100) {
    setFlash('error', 'Discount must be between 0 and 100%.');
    redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
}

if ($action === 'mark_settled') {
    $settlementStatus = isExternalGateway($paymentOption)
        ? 'Pre-paid via External Gateway'
        : 'Settled on Delivery / Pickup';
} elseif (!in_array($settlementStatus, VALID_SETTLEMENTS, true)) {
    setFlash('error', 'Please select a valid Settlement Status.');
    redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
}

$totals = calculateInvoiceTotals($order['subtotal'], (float)$discountRaw);

$invoice = saveOrUpdateInvoice(array(
    'slip_id' => $order['slip_id'],
    'order_code' => $order['order_code'],
    'order_option' => $orderOption,
    'payment_option' => $paymentOption,
    'mock_trx_id' => $mockTrxId,
    'subtotal' => $totals['subtotal'],
    'discount' => $totals['discount'],
    'vat' => $totals['vat'],
    'total_amount' => $totals['total_amount'],
    'settlement_status' => $settlementStatus
));

syncOrderBilling(
    $order['order_code'],
    $paymentOption,
    $settlementStatus,
    $totals['discount'],
    $totals['vat'],
    $totals['total_amount'],
    $mockTrxId
);

if ($invoice) {
    $_SESSION['staff_print_ready_order'] = $order['order_code'];
    setFlash('ok', 'Invoice ' . $invoice['slip_id'] . ' saved (' . number_format($invoice['total_amount'], 2) . ' BDT, ' . $settlementStatus . ').');
} else {
    setFlash('error', 'Failed to save invoice.');
}

redirectTo('StaffBillSummaryIndexController.php?orderCode=' . urlencode($orderCode));
?>
