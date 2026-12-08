
<?php
require_once "database.php";

$message = "";
$message_type = "success";

// PROCESS STOCK TRANSACTION
if (isset($_POST['record_transaction'])) {

    $product_id = (int)$_POST['product_id'];
    $type = $_POST['transaction_type'];
    $quantity = (int)$_POST['quantity'];
    $notes = trim($_POST['notes']);

    if ($product_id < 1 || $quantity < 1 ||
        !in_array($type, ['IN', 'OUT'], true)) {

        $message = "Please enter valid transaction details.";
        $message_type = "error";

    } else {

        try {

            // Start database transaction
            $conn->begin_transaction();

            // Lock selected product while updating stock
            $stmt = $conn->prepare(
                "SELECT quantity FROM products
                 WHERE product_id = ? FOR UPDATE"
            );

            $stmt->bind_param("i", $product_id);
            $stmt->execute();

            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $current_stock = (int)$product['quantity'];

            // Calculate new stock
            if ($type === 'IN') {

                $new_stock = $current_stock + $quantity;

            } else {

                if ($quantity > $current_stock) {
                    throw new Exception(
                        "Insufficient stock! Available quantity: "
                        . $current_stock
                    );
                }

                $new_stock = $current_stock - $quantity;
            }

            // Record transaction history
            $stmt = $conn->prepare(
                "INSERT INTO stock_transactions
                 (product_id, transaction_type, quantity, notes)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isis",
                $product_id,
                $type,
                $quantity,
                $notes
            );

            $stmt->execute();
            $stmt->close();

            // Update product quantity
            $stmt = $conn->prepare(
                "UPDATE products
                 SET quantity = ?
                 WHERE product_id = ?"
            );

            $stmt->bind_param("ii", $new_stock, $product_id);
            $stmt->execute();
            $stmt->close();

            // Save both changes together
            $conn->commit();

            $message = "Stock transaction recorded successfully! New stock: "
                       . $new_stock;

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $message_type = "error";
        }
    }
}

// GET PRODUCTS
$products = $conn->query(
    "SELECT product_id, product_name, quantity
     FROM products ORDER BY product_name"
);

// GET TRANSACTION HISTORY
$transactions = $conn->query(
    "SELECT
        st.transaction_id,
        p.product_name,
        st.transaction_type,
        st.quantity,
        st.transaction_date,
        st.notes
     FROM stock_transactions st
     INNER JOIN products p
        ON st.product_id = p.product_id
     ORDER BY st.transaction_id DESC"
);

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Stock Transactions</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #263445;
        }

        .box {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #ddd;
        }

        input, select, textarea {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        button {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #263445;
            color: white;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .in {
            color: green;
            font-weight: bold;
        }

        .out {
            color: red;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Inventory Management System</h1>

    <p>
        <a href="index.php">← Back to Dashboard</a>
    </p>

    <div class="box">

        <h2>Record Stock Transaction</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= e($message_type) ?>">
                <?= e($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Select Product</label>

            <select name="product_id" required>

                <option value="">Select Product</option>

                <?php while ($p = $products->fetch_assoc()): ?>

                    <option value="<?= e($p['product_id']) ?>">
                        <?= e($p['product_name']) ?>
                        (Available: <?= e($p['quantity']) ?>)
                    </option>

                <?php endwhile; ?>

            </select>

            <label>Transaction Type</label>

            <select name="transaction_type" required>

                <option value="">Select Transaction</option>
                <option value="IN">Stock IN</option>
                <option value="OUT">Stock OUT</option>

            </select>

            <label>Quantity</label>

            <input
                type="number"
                name="quantity"
                min="1"
                required
                placeholder="Enter quantity"
            >

            <label>Notes</label>

            <textarea
                name="notes"
                rows="3"
                placeholder="Enter transaction details"
            ></textarea>

            <button type="submit" name="record_transaction">
                Record Transaction
            </button>

        </form>

    </div>

    <div class="box">

        <h2>Stock Transaction History</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Date</th>
                <th>Notes</th>
            </tr>

            <?php if ($transactions && $transactions->num_rows > 0): ?>

                <?php while ($row = $transactions->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($row['transaction_id']) ?></td>

                        <td><?= e($row['product_name']) ?></td>

                        <td class="<?= $row['transaction_type'] === 'IN' ? 'in' : 'out' ?>">
                            <?= e($row['transaction_type']) ?>
                        </td>

                        <td><?= e($row['quantity']) ?></td>

                        <td><?= e($row['transaction_date']) ?></td>

                        <td><?= e($row['notes']) ?></td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No transactions recorded yet.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
