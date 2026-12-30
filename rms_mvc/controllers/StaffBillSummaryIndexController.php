<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Staff');

$orders = getAllOrders();
$selectedCode = trim($_GET['orderCode'] ?? '');
$selectedOrder = $selectedCode !== '' ? getOrderByCode($selectedCode) : ($orders[0] ?? null);
$selectedInvoice = $selectedOrder ? getInvoiceByOrderCode($selectedOrder['order_code']) : null;

$_SESSION['staff_all_orders'] = $orders;
$_SESSION['staff_invoices'] = getAllInvoices();
$_SESSION['staff_selected_order'] = $selectedOrder;
$_SESSION['staff_selected_invoice'] = $selectedInvoice;

redirectTo('../views/staff_bill_summary.php');
?>
