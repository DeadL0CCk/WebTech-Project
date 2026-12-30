<?php
require_once(__DIR__ . '/DB.php');

function getAllCustomers() {
    return dbFetchAll("SELECT * FROM customers ORDER BY id ASC");
}

function getCustomerById($id) {
    $id = (int)$id;
    return dbFetchOne("SELECT * FROM customers WHERE id = $id");
}

function getCustomerByCode($code) {
    $needle = dbEscape(strtoupper(trim($code)));
    return dbFetchOne("SELECT * FROM customers WHERE UPPER(customer_code) = '$needle' LIMIT 1");
}

function getCustomerByPhoneOrEmail($value) {
    $needle = dbEscape(strtolower(trim($value)));
    return dbFetchOne("SELECT * FROM customers WHERE LOWER(phone) = '$needle' OR LOWER(email) = '$needle' LIMIT 1");
}

function searchCustomers($query) {
    $q = strtolower(trim($query));
    if ($q === '') {
        return getAllCustomers();
    }
    $like = dbLike($q);
    return dbFetchAll(
        "SELECT * FROM customers WHERE LOWER(CONCAT_WS(' ', customer_code, full_name, phone, email, outlet, order_option, address_or_token)) LIKE '$like' ORDER BY id ASC"
    );
}

function saveCustomer($data) {
    $code = dbEscape(dbNextCode('customers', 'customer_code', 'CUST-', 101));
    $fullName = dbEscape(trim($data['full_name']));
    $phone = dbEscape(trim($data['phone']));
    $email = dbEscape(trim($data['email'] ?? ''));
    $outlet = dbEscape(trim($data['outlet']));
    $orderOption = dbEscape(trim($data['order_option']));
    $addressOrToken = dbEscape(trim($data['address_or_token']));

    $id = dbInsert(
        "INSERT INTO customers (customer_code, full_name, phone, email, outlet, order_option, address_or_token) VALUES ('$code', '$fullName', '$phone', '$email', '$outlet', '$orderOption', '$addressOrToken')"
    );
    return $id ? getCustomerById($id) : null;
}

function updateCustomer($id, $data) {
    $existing = getCustomerById($id);
    if (!$existing) {
        return false;
    }
    $id = (int)$id;
    $fullName = dbEscape(trim($data['full_name']));
    $phone = dbEscape(trim($data['phone']));
    $email = dbEscape(trim($data['email'] ?? ($existing['email'] ?? '')));
    $outlet = dbEscape(trim($data['outlet']));
    $orderOption = dbEscape(trim($data['order_option']));
    $addressOrToken = dbEscape(trim($data['address_or_token']));

    $sql = "UPDATE customers SET full_name = '$fullName', phone = '$phone', email = '$email', outlet = '$outlet', order_option = '$orderOption', address_or_token = '$addressOrToken' WHERE id = $id";
    return dbExecute($sql) !== false;
}

function deleteCustomer($id) {
    $id = (int)$id;
    return dbExecute("DELETE FROM customers WHERE id = $id") !== false;
}
?>
