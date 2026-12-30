<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Staff');

$flash = consumeFlash();
$orders = $_SESSION['staff_all_orders'] ?? array();
$invoices = $_SESSION['staff_invoices'] ?? array();
$selOrder = $_SESSION['staff_selected_order'] ?? null;
$selInv = $_SESSION['staff_selected_invoice'] ?? null;

$slipId = $selInv['slip_id'] ?? ($selOrder['slip_id'] ?? 'INV-NEW');
$orderCode = $selOrder['order_code'] ?? '';
$orderOpt = $selInv['order_option'] ?? ($selOrder['order_option'] ?? '');
$payOpt = $selInv['payment_option'] ?? ($selOrder['payment_option'] ?? '');
$trxId = $selInv['mock_trx_id'] ?? ($selOrder['mock_trx_id'] ?? '');
$status = $selInv['settlement_status'] ?? ($selOrder['settlement_status'] ?? 'Pending (COD / Pay at Outlet)');
$subtotal = isset($selOrder['subtotal']) ? (float)$selOrder['subtotal'] : 0.0;
$discount = isset($selInv['discount']) ? (float)$selInv['discount'] : (isset($selOrder['discount']) ? (float)$selOrder['discount'] : 0.0);
$afterDisc = $subtotal * (1 - $discount / 100);
$vat = isset($selInv['vat']) ? (float)$selInv['vat'] : round($afterDisc * 0.05, 2);
$total = isset($selInv['total_amount']) ? (float)$selInv['total_amount'] : round($afterDisc + $vat, 2);
$printReady = $selInv !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>Final Invoice &amp; Slip - Staff Panel</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

    <table class="main-layout">
        <tr>
            <td class="sidebar">
                <header class="sidebar-title">Staff Panel</header>
                <div class="sidebar-user">
                    <strong><?= e($_SESSION['full_name']) ?></strong> (<?= e($_SESSION['user_code']) ?>)<br>
                    Outlet: <?= e($_SESSION['outlet']) ?><br>
                    Shift: <?= e($_SESSION['shift']) ?>
                </div>
                <nav>
                    <ul class="sidebar-menu">
                        <li><a href="../controllers/StaffCustomersIndexController.php">Customer &amp; Outlet Info</a></li>
                        <li><a href="../controllers/StaffOrdersIndexController.php">Create Order (Cart)</a></li>
                        <li class="active"><a href="../controllers/StaffBillSummaryIndexController.php">Final Invoice &amp; Slip</a></li>
                        <li><a href="../controllers/StaffOrderStatusIndexController.php">Order &amp; Pickup Status</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Final Invoice &amp; Order Slip (No Internal Transaction)</h1>
                    <p id="billMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form action="../controllers/StaffBillSummaryIndexController.php" method="get" class="no-print">
                        <table class="search-table">
                            <tr>
                                <td class="search-col-input">
                                    <label class="form-label" for="orderCode">Load Order</label>
                                    <select id="orderCode" name="orderCode" class="form-control">
                                        <?php foreach ($orders as $o): ?>
                                            <option value="<?= e($o['order_code']) ?>"<?= $orderCode === $o['order_code'] ? ' selected' : '' ?>>
                                                <?= e($o['order_code']) ?> - <?= e($o['customer_name']) ?> (<?= e($o['outlet']) ?> - <?= e($o['order_option']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="search-col-btn">
                                    <button type="submit" class="search-btn">Load</button>
                                </td>
                            </tr>
                        </table>
                    </form>

                    <form id="billForm" action="../controllers/StaffBillController.php" method="post">
                        <input type="hidden" name="order_code" value="<?= e($orderCode) ?>">
                        <fieldset>
                            <legend>Invoice Calculation &amp; Settlement Status</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="slip_id">Final Invoice / Slip ID</label>
                                        <input type="text" id="slip_id" class="form-control" value="<?= e($slipId) ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="order_option">Order Option <span class="required">*</span></label>
                                        <select id="order_option" name="order_option" class="form-control" required>
                                            <?php foreach (VALID_ORDER_OPTIONS as $opt): ?>
                                                <option value="<?= e($opt) ?>"<?= $orderOpt === $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="payment_option">Payment Option <span class="required">*</span></label>
                                        <select id="payment_option" name="payment_option" class="form-control" required>
                                            <?php foreach (VALID_PAYMENTS as $p): ?>
                                                <option value="<?= e($p) ?>"<?= $payOpt === $p ? ' selected' : '' ?>><?= e($p) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="settlement_status">Settlement Status <span class="required">*</span></label>
                                        <select id="settlement_status" name="settlement_status" class="form-control" required>
                                            <?php foreach (VALID_SETTLEMENTS as $s): ?>
                                                <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr id="billTrxRow" class="<?= isExternalGateway($payOpt) ? '' : 'is-hidden' ?>">
                                    <td colspan="2">
                                        <label class="form-label" for="mock_trx_id">Mock Transaction ID (External Gateway) <span class="required">*</span></label>
                                        <input type="text" id="mock_trx_id" name="mock_trx_id" class="form-control" value="<?= e($trxId) ?>" placeholder="e.g. TRX882910 (Simulated reference only)">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="subtotal">Subtotal (Excl. Tax)</label>
                                        <input type="number" id="subtotal" class="form-control" value="<?= e(number_format($subtotal, 2, '.', '')) ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="discount">Discount (%)</label>
                                        <input type="number" id="discount" name="discount" class="form-control" min="0" max="100" step="0.5" value="<?= e($discount) ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="vat">Applicable Tax / VAT (5%)</label>
                                        <input type="text" id="vat" class="form-control" value="<?= e(number_format($vat, 2, '.', '')) ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="total_amount">Final Binding Invoice Total (BDT)</label>
                                        <input type="text" id="total_amount" class="form-control" value="<?= e(number_format($total, 2, '.', '')) ?>" readonly>
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" name="action" value="mark_settled" class="btn">Mark Settled</button></td>
                                <td><button type="submit" name="action" value="generate_invoice" class="btn">Save / Generate Invoice</button></td>
                                <td><button type="button" id="printBtn" class="btn"<?= $printReady ? '' : ' disabled' ?>>Print Invoice</button></td>
                            </tr>
                        </table>
                    </form>

                    <section class="slip-box">
                        <div class="slip-header">Final Binding Order Invoice (Non-Transactional Record)</div>
                        <p>
                            <strong>Invoice ID:</strong> <span id="p_slip"><?= e($slipId) ?></span> &nbsp;|&nbsp;
                            <strong>Order ID:</strong> <span id="p_order"><?= e($orderCode ?: '-') ?></span> &nbsp;|&nbsp;
                            <strong>Option:</strong> <span id="p_opt"><?= e($orderOpt ?: '-') ?></span>
                        </p>
                        <p class="slip-line">
                            <strong>Payment Option:</strong> <span id="p_pay"><?= e($payOpt ?: '-') ?></span> &nbsp;|&nbsp;
                            <strong>Status:</strong> <span id="p_status"><?= e($status) ?></span>
                        </p>
                        <?php if ($trxId !== ''): ?>
                            <p class="slip-line"><strong>Mock Transaction Ref:</strong> <?= e($trxId) ?></p>
                        <?php endif; ?>
                        <p class="slip-line">
                            <strong>Subtotal:</strong> <span id="p_sub"><?= number_format($subtotal, 2) ?></span> &nbsp;|&nbsp;
                            <strong>Discount:</strong> <span id="p_disc"><?= e($discount) ?>%</span> &nbsp;|&nbsp;
                            <strong>Tax/VAT (5%):</strong> <span id="p_vat"><?= number_format($vat, 2) ?></span> &nbsp;|&nbsp;
                            <strong>Final Total:</strong> <span id="p_total"><?= number_format($total, 2) ?></span> BDT
                        </p>
                    </section>

                    <section class="no-print">
                        <h2 class="list-section-title">Issued Final Invoices (<?= count($invoices) ?>)</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Invoice ID</th>
                                    <th>Order ID</th>
                                    <th>Option</th>
                                    <th>Payment Option</th>
                                    <th>Final Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="invoiceTableBody">
                                <?php foreach ($invoices as $inv): ?>
                                    <tr class="<?= $orderCode === $inv['order_code'] ? 'selected-row' : '' ?>">
                                        <td><?= e($inv['slip_id']) ?></td>
                                        <td><?= e($inv['order_code']) ?></td>
                                        <td><?= e($inv['order_option']) ?></td>
                                        <td><?= e($inv['payment_option']) ?></td>
                                        <td><?= number_format((float)$inv['total_amount'], 2) ?></td>
                                        <td><?= e($inv['settlement_status']) ?></td>
                                        <td><a href="../controllers/StaffBillSummaryIndexController.php?orderCode=<?= urlencode($inv['order_code']) ?>" class="btn btn-sm">Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </section>
                </main>
            </td>
        </tr>
    </table>

    <script src="../assets/app.js"></script>
</body>
</html>
