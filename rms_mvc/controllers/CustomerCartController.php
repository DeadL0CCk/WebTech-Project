<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Food.php');
requireControllerRole('Customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('CustomerMenuIndexController.php');
}

$_SESSION['customer_cart'] = $_SESSION['customer_cart'] ?? array();
$action = trim($_POST['action'] ?? '');

if (isset($_POST['outlet']) && in_array(trim($_POST['outlet']), VALID_OUTLETS, true)) {
    $_SESSION['outlet'] = trim($_POST['outlet']);
}

if ($action === 'add_item') {
    $foodKey = trim($_POST['food_item'] ?? '');
    $qty = filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);
    $note = trim($_POST['special_note'] ?? '');

    $food = getFoodByCodeOrName($foodKey);
    if (!$food || ($food['availability'] ?? '') !== 'Available') {
        setFlash('error', 'Please select an available dish from the menu.');
        redirectTo('CustomerMenuIndexController.php');
    }
    if ($qty === false || $qty < 1 || $qty > 100) {
        setFlash('error', 'Quantity must be a whole number between 1 and 100.');
        redirectTo('CustomerMenuIndexController.php');
    }

    $unitPrice = (float)$food['price'];
    $_SESSION['customer_cart'][] = array(
        'food_code' => $food['food_code'],
        'food_item' => $food['name'],
        'unit_price' => $unitPrice,
        'quantity' => (int)$qty,
        'special_note' => $note !== '' ? $note : '-',
        'line_total' => round($unitPrice * $qty, 2)
    );
    setFlash('ok', 'Added ' . $qty . ' x ' . $food['name'] . ' to your cart.');
    redirectTo('CustomerMenuIndexController.php');
}

if ($action === 'remove_last') {
    if (empty($_SESSION['customer_cart'])) {
        setFlash('error', 'Your cart is already empty.');
    } else {
        $removed = array_pop($_SESSION['customer_cart']);
        setFlash('ok', 'Removed ' . $removed['food_item'] . ' from your cart.');
    }
    redirectTo('CustomerMenuIndexController.php');
}

if ($action === 'clear_cart') {
    $_SESSION['customer_cart'] = array();
    setFlash('ok', 'Cart cleared.');
    redirectTo('CustomerMenuIndexController.php');
}

if ($action === 'proceed_checkout') {
    if (!in_array($_SESSION['outlet'] ?? '', VALID_OUTLETS, true)) {
        setFlash('error', 'Please select a valid ordering outlet.');
        redirectTo('CustomerMenuIndexController.php');
    }
    if (empty($_SESSION['customer_cart'])) {
        setFlash('error', 'Add at least one item to your cart before proceeding to checkout.');
        redirectTo('CustomerMenuIndexController.php');
    }
    unset($_SESSION['last_receipt']);
    redirectTo('CustomerCheckoutIndexController.php');
}

redirectTo('CustomerMenuIndexController.php');
?>
