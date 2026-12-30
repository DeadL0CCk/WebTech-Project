<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Customer.php');
requireControllerRole('Staff');

$query = trim($_GET['q'] ?? '');
$editId = isset($_GET['editId']) ? (int)$_GET['editId'] : 0;

$_SESSION['staff_customers'] = searchCustomers($query);
$_SESSION['staff_customers_query'] = $query;
$_SESSION['staff_edit_customer'] = $editId > 0 ? getCustomerById($editId) : null;

redirectTo('../views/staff_customers.php');
?>
