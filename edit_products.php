
<?php
require_once "database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid product ID.");
}

// GET EXISTING PRODUCT
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found.");
}

$message = "";

// UPDATE PRODUCT
if (isset($_POST['update_product'])) {

    $product_name = trim($_POST['product_name']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);
    $reorder_level = filter_var($_POST['reorder_level'], FILTER_VALIDATE_INT);

    if (
        $product_name === "" ||
        $price === false || $price < 0 ||
        $quantity === false || $quantity < 0 ||
        $reorder_level === false || $reorder_level < 0
    ) {
        $message = "Please enter valid product information.";
    } else {

        $sql = "UPDATE products
                SET product_name = ?,
                    category_id = ?,
                    supplier_id = ?,
                    price = ?,
                    quantity = ?,
                    reorder_level = ?
                WHERE product_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "siidiii",
            $product_name,
            $category_id,
            $supplier_id,
            $price,
            $quantity,
            $reorder_level,
            $id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: products.php?updated=1");
            exit;
        } else {
            $message = "Update failed: " . $stmt->error;
            $stmt->close();
        }
    }
}

$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name"
);

$suppliers = $conn->query(
    "SELECT * FROM suppliers ORDER BY supplier_name"
);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        input, select {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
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

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Edit Product</h1>

    <p><a href="products.php">← Back to Products</a></p>

    <?php if ($message !== ""): ?>
        <p class="error"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Product Name</label>
        <input
            type="text"
            name="product_name"
            value="<?= e($product['product_name']) ?>"
            required
        >

        <label>Category</label>
        <select name="category_id">
            <option value="">Select Category</option>

            <?php while ($cat = $categories->fetch_assoc()): ?>
                <option
                    value="<?= e($cat['category_id']) ?>"
                    <?= ($product['category_id'] == $cat['category_id']) ? 'selected' : '' ?>
                >
                    <?= e($cat['category_name']) ?>
                </option>
            <?php endwhile; ?>

        </select>

        <label>Supplier</label>
        <select name="supplier_id">
            <option value="">Select Supplier</option>

            <?php while ($sup = $suppliers->fetch_assoc()): ?>
                <option
                    value="<?= e($sup['supplier_id']) ?>"
                    <?= ($product['supplier_id'] == $sup['supplier_id']) ? 'selected' : '' ?>
                >
                    <?= e($sup['supplier_name']) ?>
                </option>
            <?php endwhile; ?>

        </select>

        <label>Price</label>
        <input
            type="number"
            name="price"
            step="0.01"
            min="0"
            value="<?= e($product['price']) ?>"
            required
        >

        <label>Quantity</label>
        <input
            type="number"
            name="quantity"
            min="0"
            value="<?= e($product['quantity']) ?>"
            required
        >

        <label>Reorder Level</label>
        <input
            type="number"
            name="reorder_level"
            min="0"
            value="<?= e($product['reorder_level']) ?>"
            required
        >

        <button type="submit" name="update_product">
            Update Product
        </button>

    </form>

</div>

</body>
</html>
