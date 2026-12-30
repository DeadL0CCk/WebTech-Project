<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
require_once(__DIR__ . '/../models/Food.php');
require_once(__DIR__ . '/../models/Order.php');
require_once(__DIR__ . '/../models/Invoice.php');
requireControllerRole('Staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('StaffOrdersIndexController.php');
}

$_SESSION['staff_cart'] = $_SESSION['staff_cart'] ?? array();
$action = trim($_POST['action'] ?? '');

if ($action === 'add_item') {
    $foodKey = trim($_POST['food_item'] ?? '');
    $qty = filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);
    $note = trim($_POST['special_note'] ?? '');

    $food = getFoodByCodeOrName($foodKey);
    if (!$food || ($food['availability'] ?? '') !== 'Available') {
        setFlash('error', 'Please select an available food item.');
        redirectTo('StaffOrdersIndexController.php');
    }
    if ($qty === false || $qty < 1 || $qty > 100) {
        setFlash('error', 'Quantity must be a whole number between 1 and 100.');
        redirectTo('StaffOrdersIndexController.php');
    }

    $unitPrice = (float)$food['price'];
    $_SESSION['staff_cart'][] = array(
        'food_code' => $food['food_code'],
        'food_item' => $food['name'],
        'unit_price' => $unitPrice,
        'quantity' => (int)$qty,
        'special_note' => $note !== '' ? $note : '-',
        'line_total' => round($unitPrice * $qty, 2)
    );
    setFlash('ok', 'Added ' . $qty . ' x ' . $food['name'] . ' to order cart.');
    redirectTo('StaffOrdersIndexController.php');
}

if ($action === 'remove_last') {
    if (empty($_SESSION['staff_cart'])) {
        setFlash('error', 'The order cart is already empty.');
    } else {
        $removed = array_pop($_SESSION['staff_cart']);
        setFlash('ok', 'Removed ' . $removed['food_item'] . ' from cart.');
    }
    redirectTo('StaffOrdersIndexController.php');
}

if ($action === 'clear_cart') {
    $_SESSION['staff_cart'] = array();
    setFlash('ok', 'Order cart cleared.');
    redirectTo('StaffOrdersIndexController.php');
}

if ($action === 'place_order') {
    $outlet = trim($_POST['outlet'] ?? '');
    $customerCode = trim($_POST['customer_code'] ?? '');
    $paymentOption = trim($_POST['payment_option'] ?? '');
    $mockTrxId = trim($_POST['mock_trx_id'] ?? '');

    if (!in_array($outlet, VALID_OUTLETS, true)) {
        setFlash('error', 'Please select a valid outlet.');
        redirectTo('StaffOrdersIndexController.php');
    }
    $customer = getCustomerByCode($customerCode);
    if (!$customer) {
        setFlash('error', 'Please select a valid customer.');
        redirectTo('StaffOrdersIndexController.php');
    }
    if (!in_array($paymentOption, VALID_PAYMENTS, true)) {
        setFlash('error', 'Please select a valid payment option.');
        redirectTo('StaffOrdersIndexController.php');
    }
    if (isExternalGateway($paymentOption) && !isValidTrxId($mockTrxId)) {
        setFlash('error', 'Valid Mock Transaction ID (6-30 alphanumeric/hyphen chars) is required for external gateway payments.');
        redirectTo('StaffOrdersIndexController.php');
    }
    if (empty($_SESSION['staff_cart'])) {
        setFlash('error', 'Add at least one food item to the cart before placing the order.');
        redirectTo('StaffOrdersIndexController.php');
    }

    $subtotal = 0.0;
    foreach ($_SESSION['staff_cart'] as $item) {
        $subtotal += (float)$item['line_total'];
    }
    $totals = calculateInvoiceTotals($subtotal, 0);
    $settlementStatus = isExternalGateway($paymentOption)
        ? 'Pre-paid via External Gateway'
        : 'Pending (COD / Pay at Outlet)';

    $order = saveOrder(array(
        'customer_code' => $customer['customer_code'],
        'customer_name' => $customer['full_name'],
        'phone' => $customer['phone'],
        'outlet' => $outlet,
        'order_option' => $customer['order_option'],
        'payment_option' => $paymentOption,
        'mock_trx_id' => $mockTrxId,
        'fulfillment_detail' => $customer['address_or_token'],
        'items' => $_SESSION['staff_cart'],
        'subtotal' => $totals['subtotal'],
        'discount' => 0,
        'vat' => $totals['vat'],
        'total_amount' => $totals['total_amount'],
        'settlement_status' => $settlementStatus,
        'order_status' => 'Confirmed (Locked)',
        'staff_note' => 'Created by staff ' . ($_SESSION['user_code'] ?? '')
    ));

    if ($order) {
        saveOrUpdateInvoice(array(
            'slip_id' => $order['slip_id'],
            'order_code' => $order['order_code'],
            'order_option' => $order['order_option'],
            'payment_option' => $order['payment_option'],
            'mock_trx_id' => $mockTrxId,
            'subtotal' => $totals['subtotal'],
            'discount' => 0,
            'vat' => $totals['vat'],
            'total_amount' => $totals['total_amount'],
            'settlement_status' => $settlementStatus
        ));
        $_SESSION['staff_cart'] = array();
        setFlash('ok', 'Order ' . $order['order_code'] . ' placed (' . number_format($order['total_amount'], 2) . ' BDT incl. 5% VAT).');
    } else {
        setFlash('error', 'Failed to save order.');
    }
}

redirectTo('StaffOrdersIndexController.php');
?>
