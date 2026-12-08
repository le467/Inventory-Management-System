
<?php
header("Content-Type: application/json");

require_once "../database.php";

$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {

    // GET: Retrieve products
    case "GET":

        if (isset($_GET["id"])) {
            $id = intval($_GET["id"]);

            $stmt = $conn->prepare(
                "SELECT * FROM products WHERE product_id = ?"
            );
            $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare(
                "SELECT * FROM products ORDER BY product_id DESC"
            );
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];

        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }

        echo json_encode($products);
        break;

    // POST: Add a product
    case "POST":

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["product_name"]) ||
            !isset($data["price"]) ||
            !isset($data["quantity"]) ||
            !isset($data["reorder_level"])
        ) {
            http_response_code(400);
            echo json_encode(["error" => "Required fields are missing"]);
            break;
        }

        $product_name = $data["product_name"];
        $category_id = $data["category_id"] ?? null;
        $supplier_id = $data["supplier_id"] ?? null;
        $price = $data["price"];
        $quantity = $data["quantity"];
        $reorder_level = $data["reorder_level"];

        $stmt = $conn->prepare(
            "INSERT INTO products
            (product_name, category_id, supplier_id, price, quantity, reorder_level)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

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
            http_response_code(201);
            echo json_encode([
                "message" => "Product added successfully",
                "product_id" => $conn->insert_id
            ]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Failed to add product"]);
        }

        break;

    // PUT: Update a product
    case "PUT":

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["product_id"]) ||
            !isset($data["product_name"]) ||
            !isset($data["price"]) ||
            !isset($data["quantity"]) ||
            !isset($data["reorder_level"])
        ) {
            http_response_code(400);
            echo json_encode(["error" => "Required fields are missing"]);
            break;
        }

        $product_id = intval($data["product_id"]);
        $product_name = $data["product_name"];
        $category_id = $data["category_id"] ?? null;
        $supplier_id = $data["supplier_id"] ?? null;
        $price = $data["price"];
        $quantity = $data["quantity"];
        $reorder_level = $data["reorder_level"];

        $stmt = $conn->prepare(
            "UPDATE products
            SET product_name = ?, category_id = ?, supplier_id = ?,
                price = ?, quantity = ?, reorder_level = ?
            WHERE product_id = ?"
        );

        $stmt->bind_param(
            "siidiii",
            $product_name,
            $category_id,
            $supplier_id,
            $price,
            $quantity,
            $reorder_level,
            $product_id
        );

        if ($stmt->execute()) {
            if ($stmt->affected_rows >= 0) {
                echo json_encode(["message" => "Product updated successfully"]);
            }
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Failed to update product"]);
        }

        break;

    // DELETE: Delete a product
    case "DELETE":

        $data = json_decode(file_get_contents("php://input"), true);
        $product_id = intval($data["product_id"] ?? $_GET["id"] ?? 0);

        if ($product_id <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Valid product ID is required"]);
            break;
        }

        $stmt = $conn->prepare(
            "DELETE FROM products WHERE product_id = ?"
        );
        $stmt->bind_param("i", $product_id);

        try {
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode([
                        "message" => "Product deleted successfully"
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        "error" => "Product not found"
                    ]);
                }
            }
        } catch (mysqli_sql_exception $e) {
            http_response_code(409);
            echo json_encode([
                "error" => "Cannot delete this product because it has existing stock transactions."
            ]);
        }

        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}

$conn->close();
?>
