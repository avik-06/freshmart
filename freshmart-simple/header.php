<?php
/**
 * Shared top-of-page include. Every page ends its setup code with
 *     require 'header.php';
 * then prints its own <h1> and content, then closes with footer.php.
 * The nav links change based on current_user()['role'] so a
 * customer never sees staff links and vice versa.
 *
 * Layout matches the full freshmart/ project's look (navbar,
 * container, tables, forms) but with no framework at all — every
 * class below (navbar, table, btn, form-control, ...) is defined
 * by hand in style.css, so the page needs no internet access and
 * no vendored library to render.
 */
$me = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreshMart</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark fm-navbar mb-4">
    <div class="container">
        <a class="navbar-brand" href="products.php">FreshMart</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <?php if (!$me): ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                <?php elseif ($me['role'] === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link" href="products.php">Shop</a></li>
                    <li class="nav-item"><a class="nav-link" href="cart.php">Cart</a></li>
                    <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="addresses.php">My Addresses</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="staff_orders.php">Orders To Action</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_orders.php">All Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_products.php">Manage Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_settings.php">Store Settings</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_demand.php">Scheduled Demand</a></li>
                <?php endif; ?>
            </ul>
            <?php if ($me): ?>
            <ul class="navbar-nav">
                <li class="nav-item navbar-text text-light me-3">
                    <?= $me['role'] === 'customer' ? 'Hi, ' . h($me['name']) : 'Staff: ' . h($me['name']) ?>
                </li>
                <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container">
