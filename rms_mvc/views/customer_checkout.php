<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Customer');

$flash = consumeFlash();
$profile = $_SESSION['customer_profile'] ?? array();
$receipt = $_SESSION['last_receipt'] ?? null;
$cart = $_SESSION['customer_cart'] ?? array();

$orderId = $receipt ? $receipt['order_code'] : ($_SESSION['checkout_next_order_code'] ?? 'ORD-504');
$slipId = $receipt ? $receipt['slip_id'] : ($_SESSION['checkout_next_slip_id'] ?? 'INV-504');
$custName = $receipt ? $receipt['customer_name'] : ($profile['full_name'] ?? ($_SESSION['full_name'] ?? ''));
$phone = $receipt ? $receipt['phone'] : ($profile['phone'] ?? ($_SESSION['phone'] ?? ''));
$outlet = $receipt ? $receipt['outlet'] : ($_SESSION['outlet'] ?? ($profile['outlet'] ?? 'Gulshan'));
$orderOpt = $receipt ? $receipt['order_option'] : ($profile['order_option'] ?? 'Delivery');
$detail = $receipt ? $receipt['fulfillment_detail'] : ($profile['address_or_token'] ?? '');
$payOpt = $receipt ? $receipt['payment_option'] : ($orderOpt === 'Dine-in Reservation' ? 'Pay at Outlet (Dine-in)' : 'Cash on Delivery (COD)');
$trxId = $receipt ? ($receipt['mock_trx_id'] ?? '') : '';
$subtotal = $receipt ? (float)$receipt['subtotal'] : (float)($_SESSION['checkout_subtotal'] ?? 0);
$discount = $receipt ? (float)$receipt['discount'] : 0;
$afterDisc = $subtotal * (1 - $discount / 100);
$vat = $receipt ? (float)$receipt['vat'] : round($afterDisc * 0.05, 2);
$total = $receipt ? (float)$receipt['total_amount'] : round($afterDisc + $vat, 2);
$settlement = $receipt ? $receipt['settlement_status'] : (isExternalGateway($payOpt) ? 'Pre-paid via External Gateway' : 'Pending (COD / Pay at Outlet)');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>Checkout &amp; Order Receipt - Customer Portal</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

    <table class="main-layout">
        <tr>
            <td class="sidebar">
                <header class="sidebar-title">Customer Portal</header>
                <div class="sidebar-user">
                    <strong><?= e($_SESSION['full_name']) ?></strong> (<?= e($_SESSION['customer_code']) ?>)<br>
                    Outlet: <?= e($_SESSION['outlet']) ?>
                </div>
                <nav>
                    <ul class="sidebar-menu">
                        <li><a href="../controllers/CustomerMenuIndexController.php">Browse Menu &amp; Cart</a></li>
                        <li class="active"><a href="../controllers/CustomerCheckoutIndexController.php">Checkout &amp; Receipt</a></li>
                        <li><a href="../controllers/CustomerOrdersIndexController.php">My Orders &amp; Tracking</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Order Checkout &amp; Binding Receipt (No Internal Transaction)</h1>
                    <p id="checkoutMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="checkoutForm" action="../controllers/CustomerCheckoutController.php" method="post" onsubmit="return validateCheckoutForm()" novalidate>
                        <fieldset>
                            <legend>Delivery / Pickup Option &amp; Simulated Payment</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="order_id">Order Reference ID</label>
                                        <input type="text" id="order_id" class="form-control" value="<?= e($orderId) ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="slip_id">Receipt / Invoice ID</label>
                                        <input type="text" id="slip_id" class="form-control" value="<?= e($slipId) ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="customer_name">Customer Name <span class="required">*</span></label>
                                        <input type="text" id="customer_name" name="customer_name" class="form-control" maxlength="60" value="<?= e($custName) ?>" required>
                                    </td>
                                    <td>
                                        <label class="form-label" for="phone">Contact Phone <span class="required">*</span></label>
                                        <input type="tel" id="phone" name="phone" class="form-control" pattern="01[3-9][0-9]{8}" value="<?= e($phone) ?>" required>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="outlet">Outlet / Branch <span class="required">*</span></label>
                                        <select id="outlet" name="outlet" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_OUTLETS as $o): ?>
                                                <option value="<?= e($o) ?>"<?= $outlet === $o ? ' selected' : '' ?>><?= e($o) ?></option>
                                            <?php endforeach; ?>
                                        </select>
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
                                    <td colspan="2">
                                        <label id="fulfillmentLabel" class="form-label" for="fulfillment_detail">Delivery Address <span class="required">*</span></label>
                                        <input type="text" id="fulfillment_detail" name="fulfillment_detail" class="form-control" value="<?= e($detail) ?>" placeholder="e.g. House 12, Road 55, Gulshan 2" required>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="payment_option">Payment Option (No Card Details Stored) <span class="required">*</span></label>
                                        <select id="payment_option" name="payment_option" class="form-control" required>
                                            <?php foreach (VALID_PAYMENTS as $p): ?>
                                                <option value="<?= e($p) ?>"<?= $payOpt === $p ? ' selected' : '' ?>><?= e($p) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="discount">Promo Discount (%)</label>
                                        <input type="number" id="discount" name="discount" class="form-control" min="0" max="100" value="<?= e($discount) ?>">
                                    </td>
                                </tr>
                                <tr id="mockTrxRow" class="<?= isExternalGateway($payOpt) ? '' : 'is-hidden' ?>">
                                    <td colspan="2">
                                        <label class="form-label" for="mock_trx_id">External Gateway Mock Transaction ID <span class="required">*</span></label>
                                        <input type="text" id="mock_trx_id" name="mock_trx_id" class="form-control" value="<?= e($trxId) ?>" placeholder="e.g. TRX904512 (Simulated reference only — never enter card numbers or PINs)">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="subtotal">Cart Subtotal (Excl. Tax)</label>
                                        <input type="text" id="subtotal" class="form-control" value="<?= e(number_format($subtotal, 2, '.', '')) ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="vat">Applicable Tax / VAT (5%)</label>
                                        <input type="text" id="vat" class="form-control" value="<?= e(number_format($vat, 2, '.', '')) ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="total_amount">Final Payable Total (BDT)</label>
                                        <input type="text" id="total_amount" class="form-control" value="<?= e(number_format($total, 2, '.', '')) ?>" readonly>
                                    </td>
                                    <td></td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" class="btn"<?= empty($cart) ? ' disabled' : '' ?>>Place Order</button></td>
                                <td><button type="reset" class="btn">Reset</button></td>
                                <td><button type="button" id="printBtn" class="btn"<?= $receipt ? '' : ' disabled' ?>>Print Receipt</button></td>
                            </tr>
                        </table>
                    </form>

                    <section class="slip-box">
                        <div class="slip-header">Customer Binding Order Receipt (Non-Transactional Record)</div>
                        <p>
                            <strong>Receipt ID:</strong> <span id="p_slip"><?= e($slipId) ?></span> &nbsp;|&nbsp;
                            <strong>Order ID:</strong> <span id="p_order"><?= e($orderId) ?></span> &nbsp;|&nbsp;
                            <strong>Option:</strong> <span id="p_opt"><?= e($orderOpt) ?></span>
                        </p>
                        <p class="slip-line">
                            <strong>Payment Option:</strong> <span id="p_pay"><?= e($payOpt) ?></span> &nbsp;|&nbsp;
                            <strong>Settlement Status:</strong> <span id="p_status"><?= e($settlement) ?></span>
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
                </main>
            </td>
        </tr>
    </table>

    <script src="../assets/app.js"></script>
</body>
</html>
