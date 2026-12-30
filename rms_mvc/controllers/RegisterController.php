<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/User.php');
require_once(__DIR__ . '/../models/Customer.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid registration request.');
    redirectTo('RegisterIndexController.php');
}

$fullName = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$outlet = trim($_POST['default_outlet'] ?? '');
$orderOption = trim($_POST['default_order_option'] ?? '');
$address = trim($_POST['delivery_address'] ?? '');
$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');

if (!isValidName($fullName)) {
    setFlash('error', 'Enter a valid full name (letters and spaces, 2-60 chars).');
    redirectTo('RegisterIndexController.php');
}
if (!isValidBdPhone($phone)) {
    setFlash('error', 'Enter a valid 11-digit BD mobile number (01[3-9]XXXXXXXX).');
    redirectTo('RegisterIndexController.php');
}
if (!isValidEmail($email)) {
    setFlash('error', 'Enter a valid email address.');
    redirectTo('RegisterIndexController.php');
}
if (!in_array($outlet, VALID_OUTLETS, true)) {
    setFlash('error', 'Select a valid default outlet.');
    redirectTo('RegisterIndexController.php');
}
if (!in_array($orderOption, VALID_ORDER_OPTIONS, true)) {
    setFlash('error', 'Select a valid default order option.');
    redirectTo('RegisterIndexController.php');
}
if (strlen($address) < 3) {
    setFlash('error', 'Delivery address must be at least 3 characters.');
    redirectTo('RegisterIndexController.php');
}
if (strlen($password) < 6 || $password !== $confirmPassword) {
    setFlash('error', 'Password must be at least 6 characters and match Confirm Password.');
    redirectTo('RegisterIndexController.php');
}
if (findUserByLogin($phone) || findUserByLogin($email)) {
    setFlash('error', 'An account with this phone number or email already exists.');
    redirectTo('RegisterIndexController.php');
}

$customer = saveCustomer(array(
    'full_name' => $fullName,
    'phone' => $phone,
    'email' => $email,
    'outlet' => $outlet,
    'order_option' => $orderOption,
    'address_or_token' => $address
));

if (!$customer) {
    setFlash('error', 'Failed to create customer record.');
    redirectTo('RegisterIndexController.php');
}

$user = saveUser(array(
    'user_code' => $customer['customer_code'],
    'username' => $phone,
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'role' => 'Customer',
    'outlet' => $outlet,
    'status' => 'Active',
    'customer_code' => $customer['customer_code'],
    'password' => $password
));

if (!$user) {
    setFlash('error', 'Customer saved, but login account creation failed.');
    redirectTo('RegisterIndexController.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_code'] = $user['user_code'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['phone'] = $user['phone'];
$_SESSION['role'] = 'Customer';
$_SESSION['outlet'] = $outlet;
$_SESSION['shift'] = '';
$_SESSION['customer_code'] = $customer['customer_code'];
$_SESSION['customer_profile'] = $customer;
$_SESSION['customer_cart'] = array();

setFlash('ok', 'Account created! Your Customer ID is ' . $customer['customer_code'] . '.');
redirectTo('CustomerMenuIndexController.php');
?>
