
<?php
require_once "database.php";

$message = "";


// DELETE PRODUCT
if (isset($_POST['delete_product'])) {

    $delete_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare(
        "DELETE FROM products WHERE product_id = ?"
    );

    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $message = "Product deleted successfully!";
    } else {
        $message = "Unable to delete product. It may have existing stock transactions.";
    }

    $stmt->close();
}


// ADD NEW PRODUCT
if (isset($_POST['add_product'])) {

    $product_name = trim($_POST['product_name']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $reorder_level = (int)$_POST['reorder_level'];

    if ($product_name === "" || $price < 0 || $quantity < 0 || $reorder_level < 0) {
        $message = "Please enter valid product information.";
    } else {

        $sql = "INSERT INTO products
                (product_name, category_id, supplier_id, price, quantity, reorder_level)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "siidii",
            $product_name,
            $category_id,
            $supplier_id,
            $price,
            $quantity,
            $reorder_level
        );

        if ($stmt->execute()) {
            $message = "Product added successfully!";
        } else {
            $message = "Error adding product: " . $stmt->error;
        }

        $stmt->close();
    }
}

// GET CATEGORIES
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");

// GET SUPPLIERS
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");

// DISPLAY PRODUCTS
$products = $conn->query("
    SELECT p.*, c.category_name, s.supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
    ORDER BY p.product_id DESC
");

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Product Management</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        h1 {
            color: #263445;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .form-box, .table-box {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #ddd;
        }

        input, select {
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

        button:hover {
            background: #1d4ed8;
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

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        a {
            text-decoration: none;
            color: #2563eb;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Inventory Management System</h1>

    <p><a href="index.php">← Back to Dashboard</a></p>

    <div class="form-box">

        <h2>Add New Product</h2>

        <?php if ($message != ""): ?>
            <div class="message">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Product Name</label>
            <input type="text" name="product_name" required>

            <label>Category</label>
            <select name="category_id">
                <option value="">Select Category</option>

                <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= e($cat['category_id']) ?>">
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <label>Supplier</label>
            <select name="supplier_id">
                <option value="">Select Supplier</option>

                <?php while ($sup = $suppliers->fetch_assoc()): ?>
                    <option value="<?= e($sup['supplier_id']) ?>">
                        <?= e($sup['supplier_name']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <label>Price</label>
            <input type="number" name="price" step="0.01" min="0" required>

            <label>Quantity</label>
            <input type="number" name="quantity" min="0" required>

            <label>Reorder Level</label>
            <input type="number" name="reorder_level" min="0" value="5" required>

            <button type="submit" name="add_product">
                Add Product
            </button>

        </form>

    </div>

    <div class="table-box">

        <h2>Product List</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Supplier</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Reorder Level</th>
                <th>Actions</th>
            </tr>

            <?php if ($products): ?>

                <?php while ($row = $products->fetch_assoc()): ?>

                    <tr>
                        <td><?= e($row['product_id']) ?></td>
                        <td><?= e($row['product_name']) ?></td>
                        <td><?= e($row['category_name'] ?? 'N/A') ?></td>
                        <td><?= e($row['supplier_name'] ?? 'N/A') ?></td>
                        <td>$<?= number_format((float)$row['price'], 2) ?></td>
                        <td><?= e($row['quantity']) ?></td>
                        <td><?= e($row['reorder_level']) ?></td>

<td>
    <a href="edit_product.php?id=<?= e($row['product_id']) ?>">
        Edit
    </a>

    |

    <form method="POST"
          style="display:inline;"
          onsubmit="return confirm('Are you sure you want to delete this product?');">

        <input
            type="hidden"
            name="product_id"
            value="<?= e($row['product_id']) ?>"
        >

        <button
            type="submit"
            name="delete_product"
            style="background:#dc2626; padding:7px 12px;"
        >
            Delete
        </button>

    </form>
</td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8">No products found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
