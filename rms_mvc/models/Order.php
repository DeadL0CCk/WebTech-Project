<?php
require_once(__DIR__ . '/DB.php');

function decodeOrderRow($row) {
    if ($row === null) {
        return null;
    }
    $items = json_decode($row['items'] ?? '[]', true);
    $row['items'] = is_array($items) ? $items : array();
    return $row;
}

function getAllOrders() {
    $rows = dbFetchAll("SELECT * FROM orders ORDER BY id ASC");
    return array_map('decodeOrderRow', $rows);
}

function getOrderByCode($orderCode) {
    $needle = dbEscape(strtoupper(trim($orderCode)));
    $row = dbFetchOne("SELECT * FROM orders WHERE UPPER(order_code) = '$needle' LIMIT 1");
    return decodeOrderRow($row);
}

function getOrdersByCustomer($customerCode, $phone = '') {
    $codeNeedle = strtoupper(trim($customerCode));
    $phoneNeedle = trim($phone);
    if ($codeNeedle === '' && $phoneNeedle === '') {
        return array();
    }

    $conds = array();
    if ($codeNeedle !== '') {
        $codeSql = dbEscape($codeNeedle);
        $conds[] = "UPPER(customer_code) = '$codeSql'";
    }
    if ($phoneNeedle !== '') {
        $phoneSql = dbEscape($phoneNeedle);
        $conds[] = "phone = '$phoneSql'";
    }

    $rows = dbFetchAll("SELECT * FROM orders WHERE " . implode(' OR ', $conds) . " ORDER BY id ASC");
    return array_map('decodeOrderRow', $rows);
}

function searchOrders($query, $subset = null) {
    $q = strtolower(trim($query));

    if (is_array($subset)) {
        if ($q === '') {
            return $subset;
        }
        $out = array();
        foreach ($subset as $o) {
            $hay = strtolower(
                $o['order_code'] . ' ' .
                ($o['slip_id'] ?? '') . ' ' .
                ($o['customer_name'] ?? '') . ' ' .
                ($o['outlet'] ?? '') . ' ' .
                ($o['order_option'] ?? '') . ' ' .
                ($o['payment_option'] ?? '') . ' ' .
                ($o['order_status'] ?? '') . ' ' .
                ($o['staff_note'] ?? '')
            );
            if (strpos($hay, $q) !== false) {
                $out[] = $o;
            }
        }
        return $out;
    }

    if ($q === '') {
        return getAllOrders();
    }
    $like = dbLike($q);
    $rows = dbFetchAll(
        "SELECT * FROM orders WHERE LOWER(CONCAT_WS(' ', order_code, slip_id, customer_name, outlet, order_option, payment_option, order_status, staff_note)) LIKE '$like' ORDER BY id ASC"
    );
    return array_map('decodeOrderRow', $rows);
}

function nextOrderCode() {
    return dbNextCode('orders', 'order_code', 'ORD-', 501);
}

function saveOrder($data) {
    $orderCode = dbEscape(nextOrderCode());
    $slipId = dbEscape(str_replace('ORD-', 'INV-', $orderCode));
    $now = dbEscape(date('Y-m-d H:i:s'));

    $customerCode = trim($data['customer_code'] ?? '');
    $customerCodeSql = $customerCode === '' ? 'NULL' : "'" . dbEscape($customerCode) . "'";
    $customerName = dbEscape(trim($data['customer_name']));
    $phone = dbEscape(trim($data['phone']));
    $outlet = dbEscape(trim($data['outlet']));
    $orderOption = dbEscape(trim($data['order_option']));
    $paymentOption = dbEscape(trim($data['payment_option']));
    $mockTrxId = dbEscape(trim($data['mock_trx_id'] ?? ''));
    $fulfillmentDetail = dbEscape(trim($data['fulfillment_detail'] ?? ''));
    $itemsJson = dbEscape(json_encode(array_values($data['items'] ?? array()), JSON_UNESCAPED_UNICODE));
    $subtotal = number_format(round((float)$data['subtotal'], 2), 2, '.', '');
    $discount = number_format(round((float)($data['discount'] ?? 0), 2), 2, '.', '');
    $vat = number_format(round((float)$data['vat'], 2), 2, '.', '');
    $totalAmount = number_format(round((float)$data['total_amount'], 2), 2, '.', '');
    $settlementStatus = dbEscape(trim($data['settlement_status']));
    $orderStatus = dbEscape(trim($data['order_status'] ?? 'Pending Confirmation'));
    $staffNote = dbEscape(trim($data['staff_note'] ?? 'Order received and awaiting confirmation'));

    $id = dbInsert(
        "INSERT INTO orders (order_code, slip_id, customer_code, customer_name, phone, outlet, order_option, payment_option, mock_trx_id, fulfillment_detail, items, subtotal, discount, vat, total_amount, settlement_status, order_status, staff_note, created_at, updated_at)
         VALUES ('$orderCode', '$slipId', $customerCodeSql, '$customerName', '$phone', '$outlet', '$orderOption', '$paymentOption', '$mockTrxId', '$fulfillmentDetail', '$itemsJson', $subtotal, $discount, $vat, $totalAmount, '$settlementStatus', '$orderStatus', '$staffNote', '$now', '$now')"
    );
    return $id ? getOrderByCode($orderCode) : null;
}

function updateOrderStatus($orderCode, $newStatus, $staffNote) {
    $needle = dbEscape(strtoupper(trim($orderCode)));
    $statusSql = dbEscape($newStatus);
    $note = trim($staffNote);
    $now = dbEscape(date('Y-m-d H:i:s'));

    if ($note !== '') {
        $noteSql = dbEscape($note);
        $res = dbExecute(
            "UPDATE orders SET order_status = '$statusSql', staff_note = '$noteSql', updated_at = '$now' WHERE UPPER(order_code) = '$needle'"
        );
    } else {
        $res = dbExecute(
            "UPDATE orders SET order_status = '$statusSql', updated_at = '$now' WHERE UPPER(order_code) = '$needle'"
        );
    }
    return $res !== false ? getOrderByCode($needle) : null;
}

function syncOrderBilling($orderCode, $paymentOption, $settlementStatus, $discount, $vat, $totalAmount, $mockTrxId = '') {
    $needle = dbEscape(strtoupper(trim($orderCode)));
    $payment = dbEscape(trim($paymentOption));
    $settlement = dbEscape(trim($settlementStatus));
    $discountSql = number_format(round((float)$discount, 2), 2, '.', '');
    $vatSql = number_format(round((float)$vat, 2), 2, '.', '');
    $totalSql = number_format(round((float)$totalAmount, 2), 2, '.', '');
    $trx = dbEscape(trim($mockTrxId));
    $now = dbEscape(date('Y-m-d H:i:s'));

    $res = dbExecute(
        "UPDATE orders SET payment_option = '$payment', settlement_status = '$settlement', discount = $discountSql, vat = $vatSql, total_amount = $totalSql, mock_trx_id = '$trx', updated_at = '$now' WHERE UPPER(order_code) = '$needle'"
    );
    return $res !== false ? getOrderByCode($needle) : null;
}

function countOrders() {
    $row = dbFetchOne("SELECT COUNT(*) AS total FROM orders");
    return $row ? (int)$row['total'] : 0;
}

function countPendingOrders() {
    $row = dbFetchOne("SELECT COUNT(*) AS total FROM orders WHERE order_status = 'Pending Confirmation'");
    return $row ? (int)$row['total'] : 0;
}
?>
