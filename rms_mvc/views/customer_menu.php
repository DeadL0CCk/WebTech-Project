<?php
require_once(__DIR__ . '/../controllers/helpers.php');
requireRole('Customer');

$flash = consumeFlash();
$menuFoods = $_SESSION['customer_menu_foods'] ?? array();
$allFoods = $_SESSION['customer_all_available_foods'] ?? array();
$query = $_SESSION['customer_menu_query'] ?? '';
$cart = $_SESSION['customer_cart'] ?? array();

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
    <title>Browse Menu &amp; Cart - Customer Portal</title>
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
                        <li class="active"><a href="../controllers/CustomerMenuIndexController.php">Browse Menu &amp; Cart</a></li>
                        <li><a href="../controllers/CustomerCheckoutIndexController.php">Checkout &amp; Receipt</a></li>
                        <li><a href="../controllers/CustomerOrdersIndexController.php">My Orders &amp; Tracking</a></li>
                        <li><a href="../controllers/LogoutController.php">Logout</a></li>
                    </ul>
                </nav>
            </td>

            <td class="content-area">
                <main>
                    <h1 class="page-title">Browse Menu &amp; Indicative Cart</h1>
                    <p id="menuMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

                    <form id="menuCartForm" action="../controllers/CustomerCartController.php" method="post">
                        <fieldset>
                            <legend>Select Outlet &amp; Add Food Items</legend>
                            <table class="form-table">
                                <tr>
                                    <td>
                                        <label class="form-label" for="outlet">Ordering Outlet / Branch <span class="required">*</span></label>
                                        <select id="outlet" name="outlet" class="form-control" required>
                                            <?php foreach (VALID_OUTLETS as $o): ?>
                                                <option value="<?= e($o) ?>"<?= ($_SESSION['outlet'] ?? '') === $o ? ' selected' : '' ?>><?= e($o) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <label class="form-label" for="food_item">Food Item (Prices Excl. Tax) <span class="required">*</span></label>
                                        <select id="food_item" name="food_item" class="form-control">
                                            <option value="" data-price="0">select</option>
                                            <?php foreach ($allFoods as $f): ?>
                                                <option value="<?= e($f['food_code']) ?>" data-price="<?= e(number_format((float)$f['price'], 2, '.', '')) ?>">
                                                    <?= e($f['name']) ?> - <?= e(number_format((float)$f['price'], 2)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="unit_price">Unit Price (Excl. Tax)</label>
                                        <input type="text" id="unit_price" class="form-control" value="0.00" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="quantity">Quantity <span class="required">*</span></label>
                                        <input type="number" id="quantity" name="quantity" class="form-control" min="1" max="100" value="1">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <label class="form-label" for="line_subtotal">Line Subtotal (BDT)</label>
                                        <input type="text" id="line_subtotal" class="form-control" value="0.00" readonly>
                                    </td>
                                    <td>
                                        <label class="form-label" for="special_note">Special Kitchen Note</label>
                                        <input type="text" id="special_note" name="special_note" class="form-control" placeholder="e.g. Extra salad, less oil">
                                    </td>
                                </tr>
                            </table>
                        </fieldset>

                        <table class="button-table">
                            <tr>
                                <td><button type="submit" name="action" value="add_item" class="btn">Add to Cart</button></td>
                                <td><button type="submit" name="action" value="remove_last" class="btn">Remove Last</button></td>
                                <td><button type="submit" name="action" value="clear_cart" class="btn">Clear Cart</button></td>
                                <td><button type="submit" name="action" value="proceed_checkout" class="btn">Proceed to Checkout</button></td>
                            </tr>
                        </table>
                    </form>

                    <section>
                        <h2 id="cartTotalText" class="list-section-title">Current Cart (<?= count($cart) ?> <?= count($cart) === 1 ? 'item' : 'items' ?> | Indicative Total: <?= number_format($cartTotal, 2) ?> BDT)</h2>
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
                            <tbody id="customerCartBody">
                                <?php if (empty($cart)): ?>
                                    <tr><td colspan="5" class="empty-cell">Your cart is empty. Add items from the form above or quick-add below.</td></tr>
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

                    <section class="section-gap">
                        <h2 class="list-section-title">Outlet Menu Price List</h2>
                        <form action="../controllers/CustomerMenuIndexController.php" method="get">
                            <table class="search-table">
                                <tr>
                                    <td class="search-col-input">
                                        <label class="form-label" for="q">Search Menu</label>
                                        <input type="text" id="q" name="q" class="form-control" data-ajax="foods" value="<?= e($query) ?>" placeholder="Search dish name, category, or price (AJAX live search)">
                                    </td>
                                    <td class="search-col-btn">
                                        <button type="submit" class="search-btn">Search</button>
                                        <a href="../controllers/CustomerMenuIndexController.php" class="search-btn">All</a>
                                    </td>
                                </tr>
                            </table>
                        </form>
                        <p id="ajaxStatus" class="ajax-status">Type in Search Menu for AJAX live results (no page reload).</p>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item Code</th>
                                    <th>Dish Name</th>
                                    <th>Category</th>
                                    <th>Unit Price (Excl. Tax)</th>
                                    <th>Quick Add</th>
                                </tr>
                            </thead>
                            <tbody id="menuPriceTableBody">
                                <?php if (empty($menuFoods)): ?>
                                    <tr><td colspan="5" class="empty-cell">No available menu items match your search.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($menuFoods as $f): ?>
                                        <tr>
                                            <td><?= e($f['food_code']) ?></td>
                                            <td><?= e($f['name']) ?></td>
                                            <td><?= e($f['category']) ?></td>
                                            <td><?= number_format((float)$f['price'], 2) ?></td>
                                            <td>
                                                <form action="../controllers/CustomerCartController.php" method="post" class="inline-form">
                                                    <input type="hidden" name="action" value="add_item">
                                                    <input type="hidden" name="food_item" value="<?= e($f['food_code']) ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" class="btn btn-sm">+1 Add</button>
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
