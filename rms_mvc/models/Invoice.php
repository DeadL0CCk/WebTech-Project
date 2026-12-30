<?php
require_once(__DIR__ . '/DB.php');

function getAllInvoices() {
    return dbFetchAll("SELECT * FROM invoices ORDER BY id ASC");
}

function getInvoiceByOrderCode($orderCode) {
    $needle = dbEscape(strtoupper(trim($orderCode)));
    return dbFetchOne("SELECT * FROM invoices WHERE UPPER(order_code) = '$needle' LIMIT 1");
}

function calculateInvoiceTotals($subtotal, $discountPercent) {
    $sub = max(0, (float)$subtotal);
    $disc = max(0, min(100, (float)$discountPercent));
    $afterDisc = $sub * (1 - ($disc / 100));
    $vat = round($afterDisc * 0.05, 2);
    $total = round($afterDisc + $vat, 2);
    return array(
        'subtotal' => round($sub, 2),
        'discount' => round($disc, 2),
        'vat' => $vat,
        'total_amount' => $total
    );
}

function saveOrUpdateInvoice($data) {
    $orderCode = dbEscape(strtoupper(trim($data['order_code'])));
    $now = dbEscape(date('Y-m-d H:i:s'));
    $orderOption = dbEscape(trim($data['order_option']));
    $paymentOption = dbEscape(trim($data['payment_option']));
    $mockTrxId = dbEscape(trim($data['mock_trx_id'] ?? ''));
    $subtotal = number_format(round((float)$data['subtotal'], 2), 2, '.', '');
    $discount = number_format(round((float)$data['discount'], 2), 2, '.', '');
    $vat = number_format(round((float)$data['vat'], 2), 2, '.', '');
    $totalAmount = number_format(round((float)$data['total_amount'], 2), 2, '.', '');
    $settlementStatus = dbEscape(trim($data['settlement_status']));

    $existing = getInvoiceByOrderCode($orderCode);
    if ($existing) {
        $existingId = (int)$existing['id'];
        $sql = "UPDATE invoices SET order_option = '$orderOption', payment_option = '$paymentOption', mock_trx_id = '$mockTrxId', subtotal = $subtotal, discount = $discount, vat = $vat, total_amount = $totalAmount, settlement_status = '$settlementStatus', issued_at = '$now' WHERE id = $existingId";
        $res = dbExecute($sql);
        return $res !== false ? getInvoiceByOrderCode($orderCode) : null;
    }

    $slipId = trim($data['slip_id'] ?? '');
    if ($slipId === '') {
        $slipId = dbNextCode('invoices', 'slip_id', 'INV-', 501);
    }
    $slipIdSql = dbEscape($slipId);

    $id = dbInsert(
        "INSERT INTO invoices (slip_id, order_code, order_option, payment_option, mock_trx_id, subtotal, discount, vat, total_amount, settlement_status, issued_at)
         VALUES ('$slipIdSql', '$orderCode', '$orderOption', '$paymentOption', '$mockTrxId', $subtotal, $discount, $vat, $totalAmount, '$settlementStatus', '$now')"
    );
    return $id ? getInvoiceByOrderCode($orderCode) : null;
}
?>
