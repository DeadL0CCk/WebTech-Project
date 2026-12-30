<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(array(
        'httponly' => true,
        'samesite' => 'Lax'
    ));
    session_start();
}

const VALID_OUTLETS = array('Gulshan', 'Dhanmondi', 'Bailey Road');
const VALID_SHIFTS = array('Morning', 'Evening', 'Night');
const VALID_ORDER_OPTIONS = array('Delivery', 'Pre-order / Pickup', 'Dine-in Reservation');
const VALID_PAYMENTS = array(
    'Cash on Delivery (COD)',
    'bKash (External Gateway)',
    'Nagad (External Gateway)',
    'Visa / MasterCard (External Gateway)',
    'Pay at Outlet (Dine-in)'
);
const EXTERNAL_GATEWAYS = array(
    'bKash (External Gateway)',
    'Nagad (External Gateway)',
    'Visa / MasterCard (External Gateway)'
);
const VALID_ORDER_STATUSES = array(
    'Pending Confirmation',
    'Confirmed (Locked)',
    'Preparing',
    'Ready for Pickup / Dispatch',
    'Completed',
    'Cancelled (Refund 7-10 Days)',
    'Cancelled (No Charge - COD / Pay at Outlet)'
);
const VALID_SETTLEMENTS = array(
    'Pending (COD / Pay at Outlet)',
    'Pre-paid via External Gateway',
    'Settled on Delivery / Pickup',
    'Refund Initiated (7-10 Working Days)',
    'No Charge (Cancelled)'
);

function e($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function isExternalGateway($paymentOption) {
    return in_array($paymentOption, EXTERNAL_GATEWAYS, true);
}

function isValidBdPhone($phone) {
    return preg_match('/^01[3-9][0-9]{8}$/', trim($phone)) === 1;
}

function isValidEmail($email) {
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
}

function isValidName($name) {
    return preg_match("/^[A-Za-z][A-Za-z .'\-]{1,59}$/", trim($name)) === 1;
}

function isValidTrxId($trxId) {
    return preg_match('/^[A-Za-z0-9\-]{6,30}$/', trim($trxId)) === 1;
}

function setFlash($type, $text) {
    $_SESSION['flash'] = array(
        'type' => $type,
        'text' => $text
    );
}

function consumeFlash() {
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function requireRole($expectedRole) {
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        setFlash('error', 'Please log in to continue.');
        header('Location: ../controllers/LoginIndexController.php');
        exit();
    }
    if (strcasecmp($_SESSION['role'], $expectedRole) !== 0) {
        setFlash('error', 'Access denied for your current role.');
        header('Location: ../controllers/LoginIndexController.php');
        exit();
    }
}

function requireControllerRole($expectedRole) {
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        setFlash('error', 'Please log in to continue.');
        header('Location: LoginIndexController.php');
        exit();
    }
    if (strcasecmp($_SESSION['role'], $expectedRole) !== 0) {
        setFlash('error', 'Access denied for your current role.');
        header('Location: LoginIndexController.php');
        exit();
    }
}

function redirectTo($target) {
    header('Location: ' . $target);
    exit();
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit();
}

function requireAjaxRole($expectedRole) {
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        jsonResponse(array('ok' => false, 'message' => 'Please log in to continue.'), 401);
    }
    if (strcasecmp($_SESSION['role'], $expectedRole) !== 0) {
        jsonResponse(array('ok' => false, 'message' => 'Access denied for your current role.'), 403);
    }
}
?>
