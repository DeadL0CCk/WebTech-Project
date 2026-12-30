<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Staff');

$flash = consumeFlash();
$customers = $_SESSION['staff_customers_list'] ?? array();
$foods = $_SESSION['staff_foods_list'] ?? array();
$cart = $_SESSION['staff_cart'] ?? array();

$cartTotal = 0.0;
foreach ($cart as $item) {
    $cartTotal += (float)$item['line_total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>Create Order (Cart) - Staff Panel</title>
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
                        <li class="active"><a href="../controllers/StaffOrdersIndexController.php">Create Order (Cart)</a></li>
                        <li><a href="../controllers/StaffBillSummaryIndexController.php">Final Invoice &amp; Slip</a></li>
                        <li><a href="../controllers/StaffOrderStatusIndexController.php">Order &amp; Pickup Status</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Customer Order Creation (Server-Side Cart)</h1>
                    <p id="orderMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="staffAddItemForm" action="../controllers/StaffOrderController.php" method="post">
                        <fieldset>
                            <legend>Step 1: Add Food Items</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="food_item">Food Item (Prices Excl. Tax) <span class="required">*</span></label>
                                        <select id="food_item" name="food_item" class="form-control">
                                            <option value="" data-price="0">select</option>
                                            <?php foreach ($foods as $f): ?>
                                                <option value="<?= e($f['food_code']) ?>" data-price="<?= e(number_format((float)$f['price'], 2, '.', '')) ?>">
                                                    <?= e($f['name']) ?> - <?= e(number_format((float)$f['price'], 2)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="unit_price">Unit Price (Excl. Tax)</label>
                                        <input type="text" id="unit_price" class="form-control" value="0.00" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="quantity">Quantity <span class="required">*</span></label>
                                        <input type="number" id="quantity" name="quantity" class="form-control" min="1" max="100" value="1">
                                    </td>
                                    <td>
                                        <label class="form-label" for="subtotal">Line Subtotal (BDT)</label>
                                        <input type="text" id="subtotal" class="form-control" value="0.00" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <label class="form-label" for="special_note">Special Kitchen Note</label>
                                        <input type="text" id="special_note" name="special_note" class="form-control" placeholder="e.g. Extra salad, less oil">
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" name="action" value="add_item" class="btn">Add Item</button></td>
                                <td><button type="submit" name="action" value="remove_last" class="btn">Remove Last</button></td>
                                <td><button type="submit" name="action" value="clear_cart" class="btn">Clear Cart</button></td>
                            </tr>
                        </table>
                    </form>

                    <section>
                        <h2 class="list-section-title">Current Order Items (<?= count($cart) ?> <?= count($cart) === 1 ? 'item' : 'items' ?> | Indicative Total: <?= number_format($cartTotal, 2) ?> BDT)</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Food Item</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th>Special Note</th>
                                    <th>Line Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <?php if (empty($cart)): ?>
                                    <tr><td colspan="5" class="empty-cell">No items added yet. Select a dish above and click Add Item.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($cart as $item): ?>
                                        <tr>
                                            <td><?= e($item['food_item']) ?></td>
                                            <td><?= number_format((float)$item['unit_price'], 2) ?></td>
                                            <td><?= (int)$item['quantity'] ?></td>
                                            <td><?= e($item['special_note']) ?></td>
                                            <td><?= number_format((float)$item['line_total'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </section>

                    <form id="staffPlaceOrderForm" action="../controllers/StaffOrderController.php" method="post" class="section-gap">
                        <input type="hidden" name="action" value="place_order">
                        <fieldset>
                            <legend>Step 2: Assign Customer, Outlet &amp; Place Order</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="outlet">Outlet / Location <span class="required">*</span></label>
                                        <select id="outlet" name="outlet" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_OUTLETS as $o): ?>
                                                <option value="<?= e($o) ?>"<?= ($_SESSION['outlet'] ?? '') === $o ? ' selected' : '' ?>><?= e($o) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="customer_code">Customer <span class="required">*</span></label>
                                        <select id="customer_code" name="customer_code" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?= e($c['customer_code']) ?>">
                                                    <?= e($c['customer_code']) ?> - <?= e($c['full_name']) ?> (<?= e($c['outlet']) ?> - <?= e($c['order_option']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <label class="form-label" for="payment_option">Payment Option <span class="required">*</span></label>
                                        <select id="payment_option" name="payment_option" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_PAYMENTS as $p): ?>
                                                <option value="<?= e($p) ?>"><?= e($p) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr id="mockTrxRow" class="is-hidden">
                                    <td colspan="2">
                                        <label class="form-label" for="mock_trx_id">Mock Transaction ID (External Gateway) <span class="required">*</span></label>
                                        <input type="text" id="mock_trx_id" name="mock_trx_id" class="form-control" placeholder="e.g. TRX-BKH-9012 (Simulated ID only - never enter card/PIN)">
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" class="btn">Place Order</button></td>
                            </tr>
                        </table>
                    </form>
                </main>
            </td>
        </tr>
    </table>

    <script src="../assets/app.js"></script>
</body>
</html>
