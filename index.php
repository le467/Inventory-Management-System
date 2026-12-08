
<?php
require_once "database.php";

// TOTAL PRODUCTS
$product_result = $conn->query(
    "SELECT COUNT(*) AS total FROM products"
);
$total_products = $product_result->fetch_assoc()['total'];

// TOTAL CATEGORIES
$category_result = $conn->query(
    "SELECT COUNT(*) AS total FROM categories"
);
$total_categories = $category_result->fetch_assoc()['total'];

// TOTAL SUPPLIERS
$supplier_result = $conn->query(
    "SELECT COUNT(*) AS total FROM suppliers"
);
$total_suppliers = $supplier_result->fetch_assoc()['total'];

// TOTAL STOCK
$stock_result = $conn->query(
    "SELECT COALESCE(SUM(quantity), 0) AS total FROM products"
);
$total_stock = $stock_result->fetch_assoc()['total'];

// LOW STOCK PRODUCTS
$low_stock = $conn->query(
    "SELECT * FROM products
     WHERE quantity <= reorder_level
     ORDER BY quantity ASC"
);

// RECENT TRANSACTIONS
$recent_transactions = $conn->query(
    "SELECT st.*, p.product_name
     FROM stock_transactions st
     JOIN products p ON st.product_id = p.product_id
     ORDER BY st.transaction_id DESC
     LIMIT 5"
);

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Inventory Dashboard</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
}

.sidebar {
    width: 240px;
    height: 100vh;
    background: #1e293b;
    color: white;
    position: fixed;
    padding: 25px 15px;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 6px;
}

.sidebar a:hover {
    background: #334155;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    margin-bottom: 30px;
}

.header h1 {
    color: #1e293b;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #ddd;
}

.card h3 {
    color: #64748b;
    font-size: 15px;
}

.card h2 {
    color: #2563eb;
    font-size: 30px;
}

.section {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #ddd;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #1e293b;
    color: white;
}

.low {
    color: #dc2626;
    font-weight: bold;
}

.in {
    color: green;
    font-weight: bold;
}

.out {
    color: red;
    font-weight: bold;
}

@media(max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
    }
}

</style>

</head>

<body>

<div class="sidebar">

    <h2>INVENTORY</h2>

    <a href="index.php">Dashboard</a>
    <a href="products.php">Products</a>
    <a href="categories.php">Categories</a>
    <a href="suppliers.php">Suppliers</a>
    <a href="stock_transactions.php">Stock Transactions</a>

</div>

<div class="main">

    <div class="header">

        <h1>Dashboard</h1>

        <p>Welcome to your Inventory Management System.</p>

    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Products</h3>
            <h2><?= e($total_products) ?></h2>
        </div>

        <div class="card">
            <h3>Total Categories</h3>
            <h2><?= e($total_categories) ?></h2>
        </div>

        <div class="card">
            <h3>Total Suppliers</h3>
            <h2><?= e($total_suppliers) ?></h2>
        </div>

        <div class="card">
            <h3>Total Stock</h3>
            <h2><?= e($total_stock) ?></h2>
        </div>

    </div>

    <div class="section">

        <h2>Low Stock Alerts</h2>

        <table>

            <tr>
                <th>Product</th>
                <th>Available Quantity</th>
                <th>Reorder Level</th>
                <th>Status</th>
            </tr>

            <?php if ($low_stock && $low_stock->num_rows > 0): ?>

                <?php while ($row = $low_stock->fetch_assoc()): ?>

                    <tr>
                        <td><?= e($row['product_name']) ?></td>
                        <td><?= e($row['quantity']) ?></td>
                        <td><?= e($row['reorder_level']) ?></td>
                        <td class="low">Low Stock</td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">All products have sufficient stock.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <div class="section">

        <h2>Recent Stock Transactions</h2>

        <table>

            <tr>
                <th>Product</th>
                <th>Transaction Type</th>
                <th>Quantity</th>
                <th>Date</th>
            </tr>

            <?php if ($recent_transactions && $recent_transactions->num_rows > 0): ?>

                <?php while ($row = $recent_transactions->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($row['product_name']) ?></td>

                        <td class="<?= $row['transaction_type'] === 'IN' ? 'in' : 'out' ?>">
                            <?= e($row['transaction_type']) ?>
                        </td>

                        <td><?= e($row['quantity']) ?></td>

                        <td><?= e($row['transaction_date']) ?></td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No transactions available.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>

