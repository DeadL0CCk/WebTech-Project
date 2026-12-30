<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/User.php');
require_once(__DIR__ . '/../models/Customer.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid login request.');
    redirectTo('LoginIndexController.php');
}

$loginId = trim($_POST['login_id'] ?? '');
$password = (string)($_POST['password'] ?? '');
$outlet = trim($_POST['outlet'] ?? '');
$shift = trim($_POST['shift'] ?? 'Morning');

if ($loginId === '' || $password === '') {
    setFlash('error', 'Please enter both your ID/Phone/Email and password.');
    redirectTo('LoginIndexController.php');
}

$user = credentialsMatch($loginId, $password);
if (!$user) {
    setFlash('error', 'Invalid credentials or inactive account.');
    redirectTo('LoginIndexController.php');
}

if (!in_array($user['role'], array('Staff', 'Customer'), true)) {
    setFlash('error', 'This portal handles Staff and Customer logins only. Use admin_html for Admin.');
    redirectTo('LoginIndexController.php');
}

if ($outlet !== '' && !in_array($outlet, VALID_OUTLETS, true)) {
    setFlash('error', 'Invalid outlet selected.');
    redirectTo('LoginIndexController.php');
}

if ($user['role'] === 'Staff' && !in_array($shift, VALID_SHIFTS, true)) {
    $shift = 'Morning';
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_code'] = $user['user_code'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['phone'] = $user['phone'];
$_SESSION['role'] = $user['role'];
$_SESSION['outlet'] = $outlet !== '' ? $outlet : ($user['outlet'] ?? 'Gulshan');
$_SESSION['shift'] = $user['role'] === 'Staff' ? $shift : '';
$_SESSION['customer_code'] = $user['customer_code'] ?? '';

if ($user['role'] === 'Staff') {
    $_SESSION['staff_cart'] = $_SESSION['staff_cart'] ?? array();
    setFlash('ok', 'Welcome, ' . $user['full_name'] . ' (' . $_SESSION['outlet'] . ' - ' . $_SESSION['shift'] . ' Shift).');
    redirectTo('StaffCustomersIndexController.php');
}

$customerProfile = getCustomerByCode($user['customer_code'] ?? '');
if ($customerProfile) {
    $_SESSION['customer_profile'] = $customerProfile;
}
$_SESSION['customer_cart'] = $_SESSION['customer_cart'] ?? array();
setFlash('ok', 'Welcome, ' . $user['full_name'] . '!');
redirectTo('CustomerMenuIndexController.php');
?>
