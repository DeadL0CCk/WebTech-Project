<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Staff');

$flash = consumeFlash();
$orders = $_SESSION['staff_status_orders'] ?? array();
$query = $_SESSION['staff_status_query'] ?? '';
$selected = $_SESSION['staff_status_selected'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>Order &amp; Pickup Status - Staff Panel</title>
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
                        <li><a href="../controllers/StaffBillSummaryIndexController.php">Final Invoice &amp; Slip</a></li>
                        <li class="active"><a href="../controllers/StaffOrderStatusIndexController.php">Order &amp; Pickup Status</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Order Confirmation, Pickup Notification &amp; Status Updates</h1>
                    <p id="statusMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="orderStatusForm" action="../controllers/StaffOrderStatusController.php" method="post">
                        <fieldset>
                            <legend>Order Status &amp; Customer Notification</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="order_code">Order ID <span class="required">*</span></label>
                                        <input type="text" id="order_code" name="order_code" class="form-control" value="<?= $selected ? e($selected['order_code']) : '' ?>" readonly required>
                                    </td>
                                    <td>
                                        <label class="form-label" for="outlet">Outlet / Location</label>
                                        <input type="text" id="outlet" class="form-control" value="<?= $selected ? e($selected['outlet']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="order_option">Order Option</label>
                                        <input type="text" id="order_option" class="form-control" value="<?= $selected ? e($selected['order_option']) : '' ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="current_status">Current Order Status</label>
                                        <input type="text" id="current_status" class="form-control" value="<?= $selected ? e($selected['order_status']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="new_status">New Order Status <span class="required">*</span></label>
                                        <select id="new_status" name="new_status" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_ORDER_STATUSES as $st): ?>
                                                <option value="<?= e($st) ?>"><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="updated_at">Last Updated Date &amp; Time</label>
                                        <input type="text" id="updated_at" class="form-control" value="<?= $selected ? e($selected['updated_at']) : '' ?>" readonly>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <label class="form-label" for="staff_note">Customer Notification / Staff Note</label>
                                        <input type="text" id="staff_note" name="staff_note" class="form-control" value="<?= $selected ? e($selected['staff_note']) : '' ?>" placeholder="e.g. Ready for collection at Dhanmondi outlet">
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" class="btn">Update Status</button></td>
                                <td><a href="../controllers/StaffOrderStatusIndexController.php" class="btn">Refresh Queue</a></td>
                            </tr>
                        </table>
                    </form>

                    <section>
                        <h2 class="list-section-title">Branch Order Queue (<?= count($orders) ?>)</h2>

                        <form action="../controllers/StaffOrderStatusIndexController.php" method="get">
                            <table class="search-table">
                                <tr>
                                    <td class="search-col-input">
                                        <label class="form-label" for="q">Search Order</label>
                                        <input type="text" id="q" name="q" class="form-control" data-ajax="orders" value="<?= e($query) ?>" placeholder="Search by Order ID, customer name, outlet, or status (AJAX live queue)">
                                    </td>
                                    <td class="search-col-btn">
                                        <button type="submit" class="search-btn">Search</button>
                                        <a href="../controllers/StaffOrderStatusIndexController.php" class="search-btn">All</a>
                                    </td>
                                </tr>
                            </table>
                        </form>
                        <p id="ajaxStatus" class="ajax-status">Queue auto-refreshes every 10 seconds via AJAX (no page reload).</p>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Outlet</th>
                                    <th>Option</th>
                                    <th>Order Status</th>
                                    <th>Notification / Staff Note</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="orderStatusTableBody">
                                <?php if (empty($orders)): ?>
                                    <tr><td colspan="7" class="empty-cell">No orders matched your search.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $o): ?>
                                        <tr class="<?= ($selected && $selected['order_code'] === $o['order_code']) ? 'selected-row' : '' ?>">
                                            <td><?= e($o['order_code']) ?></td>
                                            <td><?= e($o['customer_name']) ?></td>
                                            <td><?= e($o['outlet']) ?></td>
                                            <td><?= e($o['order_option']) ?></td>
                                            <td><?= e($o['order_status']) ?></td>
                                            <td><?= e($o['staff_note']) ?></td>
                                            <td><a href="../controllers/StaffOrderStatusIndexController.php?orderCode=<?= urlencode($o['order_code']) ?>" class="btn btn-sm">Select</a></td>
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
