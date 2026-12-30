<?php
require_once(__DIR__ . '/../controllers/helpers.php');
$flash = consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CSC 3215 Web Technologies - Restaurant Management System (Staff &amp; Customer MVC)">
    <meta name="author" content="Sabit Hassan">
    <title>Login - Restaurant Management System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

    <main class="login-wrapper">
        <h1 class="page-title">Restaurant Management System — Login</h1>
        <p id="loginMsg" class="msg<?= $flash ? ' ' . e($flash['type']) : '' ?>"><?= $flash ? e($flash['text']) : '' ?></p>

        <form id="loginForm" action="../controllers/LoginController.php" method="post" onsubmit="return validateLoginForm()" novalidate>
            <fieldset>
                <legend>Staff &amp; Customer Authentication</legend>
                <table class="form-table">
                    <tr>
                        <td colspan="2">
                            <label class="form-label" for="login_id">Staff ID / Phone / Email <span class="required">*</span></label>
                            <input type="text" id="login_id" name="login_id" class="form-control" placeholder="STF-101, 01711000111, or email" required>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <label class="form-label" for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <label class="form-label" for="outlet">Outlet / Branch</label>
                            <select id="outlet" name="outlet" class="form-control">
                                <option value="">Auto (Default)</option>
                                <?php foreach (VALID_OUTLETS as $o): ?>
                                    <option value="<?= e($o) ?>"><?= e($o) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <label class="form-label" for="shift">Shift (Staff Only)</label>
                            <select id="shift" name="shift" class="form-control">
                                <?php foreach (VALID_SHIFTS as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>
            </fieldset>

            <table class="button-table">
                <tr>
                    <td><button type="submit" class="btn">Login</button></td>
                    <td><button type="reset" class="btn">Reset</button></td>
                </tr>
            </table>
        </form>

        <p class="auth-switch">New customer? <a href="../controllers/RegisterIndexController.php">Create a Customer Account</a></p>

        <div class="demo-box">
            <strong>Demo Accounts (MySQLi Database — Bcrypt Hashed):</strong>
            <table>
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Login ID / Email</th>
                        <th>Password</th>
                        <th>Outlet</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Staff</td>
                        <td>STF-101 / staff@aiub.edu</td>
                        <td>staff123</td>
                        <td>Gulshan</td>
                    </tr>
                    <tr>
                        <td>Customer</td>
                        <td>01711000111 / rahim@example.com</td>
                        <td>cust123</td>
                        <td>Gulshan</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>

    <script src="../assets/app.js"></script>
</body>
</html>
