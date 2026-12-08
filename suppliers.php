
<?php
require_once "database.php";

$message = "";

// ADD SUPPLIER
if (isset($_POST['add_supplier'])) {

    $name = trim($_POST['supplier_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($name === "") {
        $message = "Supplier name is required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO suppliers (supplier_name, email, phone, address)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param("ssss", $name, $email, $phone, $address);

        if ($stmt->execute()) {
            $message = "Supplier added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

// UPDATE SUPPLIER
if (isset($_POST['update_supplier'])) {

    $id = (int)$_POST['supplier_id'];
    $name = trim($_POST['supplier_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($id < 1 || $name === "") {
        $message = "Please enter a valid supplier name.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE suppliers
             SET supplier_name=?, email=?, phone=?, address=?
             WHERE supplier_id=?"
        );

        $stmt->bind_param(
            "ssssi",
            $name,
            $email,
            $phone,
            $address,
            $id
        );

        if ($stmt->execute()) {
            $message = "Supplier updated successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

// DELETE SUPPLIER
if (isset($_POST['delete_supplier'])) {

    $id = (int)$_POST['supplier_id'];

    $stmt = $conn->prepare(
        "DELETE FROM suppliers WHERE supplier_id=?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Supplier deleted successfully!";
    } else {
        $message = "Cannot delete supplier. It may be assigned to existing products.";
    }

    $stmt->close();
}

// GET SUPPLIER FOR EDITING
$edit_supplier = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM suppliers WHERE supplier_id=?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit_supplier = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// GET ALL SUPPLIERS
$suppliers = $conn->query(
    "SELECT * FROM suppliers ORDER BY supplier_id DESC"
);

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Supplier Management</title>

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

        input, textarea {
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
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-btn {
            background: #dc2626;
        }

        .cancel-btn {
            background: #64748b;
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
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Inventory Management System</h1>

    <p><a href="index.php">← Back to Dashboard</a></p>

    <div class="box">

        <h2>
            <?= $edit_supplier ? "Edit Supplier" : "Add New Supplier" ?>
        </h2>

        <?php if ($message != ""): ?>
            <div class="message"><?= e($message) ?></div>
        <?php endif; ?>

        <form method="POST">

            <?php if ($edit_supplier): ?>

                <input type="hidden"
                       name="supplier_id"
                       value="<?= e($edit_supplier['supplier_id']) ?>">

            <?php endif; ?>

            <label>Supplier Name</label>

            <input type="text"
                   name="supplier_name"
                   value="<?= e($edit_supplier['supplier_name'] ?? '') ?>"
                   required>

            <label>Email</label>

            <input type="email"
                   name="email"
                   value="<?= e($edit_supplier['email'] ?? '') ?>">

            <label>Phone</label>

            <input type="text"
                   name="phone"
                   value="<?= e($edit_supplier['phone'] ?? '') ?>">

            <label>Address</label>

            <textarea name="address"
                      rows="4"><?= e($edit_supplier['address'] ?? '') ?></textarea>

            <?php if ($edit_supplier): ?>

                <button type="submit" name="update_supplier">
                    Update Supplier
                </button>

                <a href="suppliers.php">
                    <button type="button" class="cancel-btn">
                        Cancel
                    </button>
                </a>

            <?php else: ?>

                <button type="submit" name="add_supplier">
                    Add Supplier
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="box">

        <h2>Supplier List</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Supplier Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>

            <?php if ($suppliers && $suppliers->num_rows > 0): ?>

                <?php while ($row = $suppliers->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($row['supplier_id']) ?></td>
                        <td><?= e($row['supplier_name']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['phone']) ?></td>
                        <td><?= e($row['address']) ?></td>

                        <td>

                            <a href="suppliers.php?edit=<?= e($row['supplier_id']) ?>">
                                Edit
                            </a>

                            |

                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Delete this supplier?');">

                                <input type="hidden"
                                       name="supplier_id"
                                       value="<?= e($row['supplier_id']) ?>">

                                <button type="submit"
                                        name="delete_supplier"
                                        class="delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No suppliers found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
