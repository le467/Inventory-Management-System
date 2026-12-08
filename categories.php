
<?php
require_once "database.php";

$message = "";

// ADD CATEGORY
if (isset($_POST['add_category'])) {

    $category_name = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if ($category_name === "") {
        $message = "Category name is required.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name, description)
             VALUES (?, ?)"
        );

        $stmt->bind_param("ss", $category_name, $description);

        if ($stmt->execute()) {
            $message = "Category added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

// UPDATE CATEGORY
if (isset($_POST['update_category'])) {

    $id = (int)$_POST['category_id'];
    $category_name = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if ($id < 1 || $category_name === "") {
        $message = "Please enter a valid category.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE categories
             SET category_name = ?, description = ?
             WHERE category_id = ?"
        );

        $stmt->bind_param("ssi", $category_name, $description, $id);

        if ($stmt->execute()) {
            $message = "Category updated successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

// DELETE CATEGORY
if (isset($_POST['delete_category'])) {

    $id = (int)$_POST['category_id'];

    $stmt = $conn->prepare(
        "DELETE FROM categories WHERE category_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Category deleted successfully!";
    } else {
        $message = "Cannot delete this category. It may be assigned to existing products.";
    }

    $stmt->close();
}

// GET CATEGORY FOR EDITING
$edit_category = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM categories WHERE category_id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit_category = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// GET ALL CATEGORIES
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_id DESC"
);

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Category Management</title>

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

    <h1>Category Management</h1>

    <p><a href="index.php">← Back to Dashboard</a></p>

    <div class="box">

        <h2>
            <?= $edit_category ? "Edit Category" : "Add New Category" ?>
        </h2>

        <?php if ($message != ""): ?>
            <div class="message">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <?php if ($edit_category): ?>

                <input
                    type="hidden"
                    name="category_id"
                    value="<?= e($edit_category['category_id']) ?>"
                >

            <?php endif; ?>

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                placeholder="Enter category name"
                value="<?= e($edit_category['category_name'] ?? '') ?>"
                required
            >

            <label>Description</label>

            <textarea
                name="description"
                rows="4"
                placeholder="Enter category description"
            ><?= e($edit_category['description'] ?? '') ?></textarea>

            <?php if ($edit_category): ?>

                <button type="submit" name="update_category">
                    Update Category
                </button>

                <a href="categories.php">
                    <button type="button" class="cancel-btn">
                        Cancel
                    </button>
                </a>

            <?php else: ?>

                <button type="submit" name="add_category">
                    Add Category
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="box">

        <h2>Category List</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Category Name</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>

            <?php if ($categories && $categories->num_rows > 0): ?>

                <?php while ($row = $categories->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($row['category_id']) ?></td>

                        <td><?= e($row['category_name']) ?></td>

                        <td><?= e($row['description']) ?></td>

                        <td>

                            <a href="categories.php?edit=<?= e($row['category_id']) ?>">
                                Edit
                            </a>

                            |

                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Delete this category?');">

                                <input
                                    type="hidden"
                                    name="category_id"
                                    value="<?= e($row['category_id']) ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_category"
                                    class="delete-btn"
                                >
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No categories found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
