<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Staff');

$flash = consumeFlash();
$customers = $_SESSION['staff_customers'] ?? array();
$query = $_SESSION['staff_customers_query'] ?? '';
$edit = $_SESSION['staff_edit_customer'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Sabit Hassan">
    <title>Customer &amp; Outlet Info - Staff Panel</title>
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
                        <li class="active"><a href="../controllers/StaffCustomersIndexController.php">Customer &amp; Outlet Info</a></li>
                        <li><a href="../controllers/StaffOrdersIndexController.php">Create Order (Cart)</a></li>
                        <li><a href="../controllers/StaffBillSummaryIndexController.php">Final Invoice &amp; Slip</a></li>
                        <li><a href="../controllers/StaffOrderStatusIndexController.php">Order &amp; Pickup Status</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Customer &amp; Order Option Management</h1>
                    <p id="custMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="customerForm" action="../controllers/StaffCustomerController.php" method="post">
                        <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
                        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
                        <fieldset>
                            <legend><?= $edit ? 'Edit Customer (' . e($edit['customer_code']) . ')' : 'Add New Customer' ?></legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="customer_id">Customer ID</label>
                                        <input type="text" id="customer_id" class="form-control" value="<?= $edit ? e($edit['customer_code']) : 'Auto Generate' ?>" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="customer_name">Customer Name <span class="required">*</span></label>
                                        <input type="text" id="customer_name" name="customer_name" class="form-control" maxlength="60" value="<?= $edit ? e($edit['full_name']) : '' ?>" required>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="phone">Phone Number <span class="required">*</span></label>
                                        <input type="tel" id="phone" name="phone" class="form-control" pattern="01[3-9][0-9]{8}" placeholder="01711000111" value="<?= $edit ? e($edit['phone']) : '' ?>" required>
                                    </td>
                                    <td>
                                        <label class="form-label" for="email">Email (Optional)</label>
                                        <input type="email" id="email" name="email" class="form-control" value="<?= $edit ? e($edit['email'] ?? '') : '' ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="outlet">Outlet / Location <span class="required">*</span></label>
                                        <select id="outlet" name="outlet" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_OUTLETS as $o): ?>
                                                <?php $sel = ($edit ? $edit['outlet'] : ($_SESSION['outlet'] ?? '')) === $o ? ' selected' : ''; ?>
                                                <option value="<?= e($o) ?>"<?= $sel ?>><?= e($o) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="order_option">Order Option <span class="required">*</span></label>
                                        <select id="order_option" name="order_option" class="form-control" required>
                                            <option value="">select</option>
                                            <?php foreach (VALID_ORDER_OPTIONS as $opt): ?>
                                                <?php $sel = ($edit && $edit['order_option'] === $opt) ? ' selected' : ''; ?>
                                                <option value="<?= e($opt) ?>"<?= $sel ?>><?= e($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <label class="form-label" for="address_or_token">Delivery Address / Pickup Token / Table <span class="required">*</span></label>
                                        <input type="text" id="address_or_token" name="address_or_token" class="form-control" placeholder="e.g. House 12, Road 55, Gulshan 2" value="<?= $edit ? e($edit['address_or_token']) : '' ?>" required>
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" class="btn"><?= $edit ? 'Update Customer' : 'Add Customer' ?></button></td>
                                <td><a href="../controllers/StaffCustomersIndexController.php" class="btn">Clear / New</a></td>
                            </tr>
                        </table>
                    </form>

                    <section>
                        <h2 class="list-section-title">Customer &amp; Reservation List (<?= count($customers) ?>)</h2>

                        <form action="../controllers/StaffCustomersIndexController.php" method="get">
                            <table class="search-table">
                                <tr>
                                    <td class="search-col-input">
                                        <label class="form-label" for="q">Search Customer</label>
                                        <input type="text" id="q" name="q" class="form-control" data-ajax="customers" value="<?= e($query) ?>" placeholder="Search by ID, name, phone, outlet, or address (AJAX live search)">
                                    </td>
                                    <td class="search-col-btn">
                                        <button type="submit" class="search-btn">Search</button>
                                        <a href="../controllers/StaffCustomersIndexController.php" class="search-btn">All</a>
                                    </td>
                                </tr>
                            </table>
                        </form>
                        <p id="ajaxStatus" class="ajax-status">Type in Search Customer for AJAX live results (no page reload).</p>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Customer ID</th>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th>Outlet</th>
                                    <th>Order Option</th>
                                    <th>Address / Token / Table</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="customerTableBody">
                                <?php if (empty($customers)): ?>
                                    <tr><td colspan="7" class="empty-cell">No matching customer records found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($customers as $c): ?>
                                        <tr class="<?= ($edit && (int)$edit['id'] === (int)$c['id']) ? 'selected-row' : '' ?>">
                                            <td><?= e($c['customer_code']) ?></td>
                                            <td><?= e($c['full_name']) ?></td>
                                            <td><?= e($c['phone']) ?></td>
                                            <td><?= e($c['outlet']) ?></td>
                                            <td><?= e($c['order_option']) ?></td>
                                            <td><?= e($c['address_or_token']) ?></td>
                                            <td>
                                                <a href="../controllers/StaffCustomersIndexController.php?editId=<?= (int)$c['id'] ?>" class="btn btn-sm">Edit</a>
                                                <form action="../controllers/StaffCustomerController.php" method="post" class="inline-form" onsubmit="return confirm('Delete <?= e($c['customer_code']) ?>?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </td>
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
