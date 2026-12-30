<?php
require_once(__DIR__ . '/../controllers/helpers.php');
$flash = consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CSC 3215 Web Technologies - Customer Registration">
    <meta name="author" content="Sabit Hassan">
    <title>Customer Registration - Restaurant Management System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

    <main class="login-wrapper">
        <h1 class="page-title">Customer Registration</h1>
        <p id="registerMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

        <form id="registerForm" action="../controllers/RegisterController.php" method="post" onsubmit="return validateRegisterForm()" novalidate>
            <fieldset>
                <legend>Personal &amp; Delivery Profile</legend>
                <table class="form-table">
                    <tr>
                        <td>
                            <label class="form-label" for="full_name">Full Name <span class="required">*</span></label>
                            <input type="text" id="full_name" name="full_name" class="form-control" maxlength="60" placeholder="Enter Full Name" required>
                        </td>
                        <td>
                            <label class="form-label" for="phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" id="phone" name="phone" class="form-control" pattern="01[3-9][0-9]{8}" placeholder="01711000111" required>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="customer@example.com" required>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <label class="form-label" for="default_outlet">Default Outlet <span class="required">*</span></label>
                            <select id="default_outlet" name="default_outlet" class="form-control" required>
                                <option value="">select</option>
                                <?php foreach (VALID_OUTLETS as $o): ?>
                                    <option value="<?= e($o) ?>"><?= e($o) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <label class="form-label" for="default_order_option">Default Order Option <span class="required">*</span></label>
                            <select id="default_order_option" name="default_order_option" class="form-control" required>
                                <option value="">select</option>
                                <?php foreach (VALID_ORDER_OPTIONS as $opt): ?>
                                    <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <label class="form-label" for="delivery_address">Default Delivery Address <span class="required">*</span></label>
                            <input type="text" id="delivery_address" name="delivery_address" class="form-control" placeholder="e.g. House 12, Road 55, Gulshan 2" required>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <label class="form-label" for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="Min 6 characters" required>
                        </td>
                        <td>
                            <label class="form-label" for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" placeholder="Re-enter Password" required>
                        </td>
                    </tr>
                </table>
            </fieldset>

            <table class="button-table">
                <tr>
                    <td><button type="submit" class="btn">Register</button></td>
                    <td><button type="reset" class="btn">Reset</button></td>
                </tr>
            </table>
        </form>

        <p class="auth-switch">Already registered? <a href="../controllers/LoginIndexController.php">Back to Login</a></p>
    </main>

    <script src="../assets/app.js"></script>
</body>
</html>
