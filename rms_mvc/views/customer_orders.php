<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Customer');

$flash = consumeFlash();
$orders = $_SESSION['customer_orders'] ?? array();
$query = $_SESSION['customer_orders_query'] ?? '';
$selected = $_SESSION['customer_selected_order'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>My Orders &amp; Tracking - Customer Portal</title>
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
                        <li><a href="../controllers/CustomerCheckoutIndexController.php">Checkout &amp; Receipt</a></li>
                        <li class="active"><a href="../controllers/CustomerOrdersIndexController.php">My Orders &amp; Tracking</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">My Orders, Live Status &amp; Cancellation</h1>
                    <p id="ordersMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="orderTrackForm" action="../controllers/CustomerOrderCancelController.php" method="post">
                        <fieldset>
                            <legend>Selected Order Inspector (Cancellation Allowed Only Before Confirmation)</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="track_order_id">Order ID</label>
                                        <input type="text" id="track_order_id" name="order_code" class="form-control" value="<?= $selected ? e($selected['order_code']) : '' ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="track_outlet">Outlet / Branch</label>
                                        <input type="text" id="track_outlet" class="form-control" value="<?= $selected ? e($selected['outlet']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="track_option">Order Option</label>
                                        <input type="text" id="track_option" class="form-control" value="<?= $selected ? e($selected['order_option']) : '' ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="track_payment">Payment Method</label>
                                        <input type="text" id="track_payment" class="form-control" value="<?= $selected ? e($selected['payment_option']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="track_total">Final Invoice Total (BDT)</label>
                                        <input type="text" id="track_total" class="form-control" value="<?= $selected ? number_format((float)$selected['total_amount'], 2) : '' ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="track_status">Current Order Status</label>
                                        <input type="text" id="track_status" class="form-control" value="<?= $selected ? e($selected['order_status']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <label class="form-label" for="track_detail">Delivery Address / Pickup Token / Table</label>
                                        <input type="text" id="track_detail" class="form-control" value="<?= $selected ? e($selected['fulfillment_detail']) : '' ?>" readonly>
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" id="cancelOrderBtn" class="btn btn-danger"<?= $selected ? '' : ' disabled' ?>>Cancel Order</button></td>
                                <td><button type="button" id="ajaxRefreshTrack" class="btn">Refresh Status (AJAX)</button></td>
                                <td><a href="../controllers/CustomerOrdersIndexController.php" class="btn">Clear / Refresh</a></td>
                            </tr>
                        </table>
                    </form>

                    <section>
                        <h2 class="list-section-title">My Order History (<?= count($orders) ?>)</h2>

                        <form action="../controllers/CustomerOrdersIndexController.php" method="get">
                            <table class="search-table">
                                <tr>
                                    <td class="search-col-input">
                                        <label class="form-label" for="q">Search Order</label>
                                        <input type="text" id="q" name="q" class="form-control" data-ajax="myorders" value="<?= e($query) ?>" placeholder="Search by Order ID, outlet, payment, or status (AJAX live search)">
                                    </td>
                                    <td class="search-col-btn">
                                        <button type="submit" class="search-btn">Search</button>
                                        <a href="../controllers/CustomerOrdersIndexController.php" class="search-btn">All</a>
                                    </td>
                                </tr>
                            </table>
                        </form>
                        <p id="ajaxStatus" class="ajax-status">Type in Search Order for AJAX live results, or select an order and click Refresh Status (AJAX).</p>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Outlet</th>
                                    <th>Option</th>
                                    <th>Payment Option</th>
                                    <th>Final Total</th>
                                    <th>Order Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="customerOrdersBody">
                                <?php if (empty($orders)): ?>
                                    <tr><td colspan="7" class="empty-cell">No orders found for your account.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $o): ?>
                                        <tr class="<?= ($selected && $selected['order_code'] === $o['order_code']) ? 'selected-row' : '' ?>">
                                            <td><?= e($o['order_code']) ?></td>
                                            <td><?= e($o['outlet']) ?></td>
                                            <td><?= e($o['order_option']) ?></td>
                                            <td><?= e($o['payment_option']) ?></td>
                                            <td><?= number_format((float)$o['total_amount'], 2) ?></td>
                                            <td><?= e($o['order_status']) ?></td>
                                            <td><a href="../controllers/CustomerOrdersIndexController.php?orderCode=<?= urlencode($o['order_code']) ?>" class="btn btn-sm">Inspect</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </section>
                </main>
            </td>
        </tr>
    </table>

    <script src="../assets/app.js"></script>
    <script src="../assets/ajax.js"></script>
</body>
</html>
