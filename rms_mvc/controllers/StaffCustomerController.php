<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
requireControllerRole('Staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request.');
    redirectTo('StaffCustomersIndexController.php');
}

$action = trim($_POST['action'] ?? 'add');

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0 && deleteCustomer($id)) {
        setFlash('ok', 'Customer record deleted successfully.');
    } else {
        setFlash('error', 'Could not delete customer record.');
    }
    redirectTo('StaffCustomersIndexController.php');
}

$id = (int)($_POST['id'] ?? 0);
$fullName = trim($_POST['customer_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$outlet = trim($_POST['outlet'] ?? '');
$orderOption = trim($_POST['order_option'] ?? '');
$address = trim($_POST['address_or_token'] ?? '');

if (!isValidName($fullName)) {
    setFlash('error', 'Customer name must contain letters/spaces (2-60 chars).');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}
if (!isValidBdPhone($phone)) {
    setFlash('error', 'Enter a valid 11-digit BD mobile number (01[3-9]XXXXXXXX).');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}
if ($email !== '' && !isValidEmail($email)) {
    setFlash('error', 'Enter a valid email address or leave it blank.');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}
if (!in_array($outlet, VALID_OUTLETS, true)) {
    setFlash('error', 'Select a valid outlet.');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}
if (!in_array($orderOption, VALID_ORDER_OPTIONS, true)) {
    setFlash('error', 'Select a valid order option.');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}
if (strlen($address) < 3) {
    setFlash('error', 'Address, pickup token, or table must be at least 3 characters.');
    redirectTo('StaffCustomersIndexController.php' . ($id > 0 ? '?editId=' . $id : ''));
}

$payload = array(
    'full_name' => $fullName,
    'phone' => $phone,
    'email' => $email,
    'outlet' => $outlet,
    'order_option' => $orderOption,
    'address_or_token' => $address
);

if ($action === 'update' && $id > 0) {
    if (updateCustomer($id, $payload)) {
        setFlash('ok', 'Customer record updated successfully.');
    } else {
        setFlash('error', 'Failed to update customer record.');
    }
} else {
    $created = saveCustomer($payload);
    if ($created) {
        setFlash('ok', 'Customer ' . $created['customer_code'] . ' added successfully.');
    } else {
        setFlash('error', 'Failed to add customer record.');
    }
}

redirectTo('StaffCustomersIndexController.php');
?>
