
<?php
header("Content-Type: application/json");

include "../database.php";

$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {

    // GET: View all stock transactions
    case "GET":

        $sql = "SELECT 
                    st.transaction_id,
                    st.product_id,
                    p.product_name,
                    st.transaction_type,
                    st.quantity,
                    st.transaction_date,
                    st.notes
                FROM stock_transactions st
                INNER JOIN products p 
                ON st.product_id = p.product_id
                ORDER BY st.transaction_date DESC";

        $result = $conn->query($sql);

        $transactions = [];

        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }

        echo json_encode($transactions);
        break;


    // POST: Add stock IN or OUT transaction
    case "POST":

        $data = json_decode(file_get_contents("php://input"), true);

        if (!is_array($data)) {
            $data = $_POST;
        }

        $product_id = (int)($data["product_id"] ?? 0);
        $transaction_type = strtoupper(trim($data["transaction_type"] ?? ""));
        $quantity = (int)($data["quantity"] ?? 0);
        $notes = trim($data["notes"] ?? "");

        if (
            $product_id <= 0 ||
            !in_array($transaction_type, ["IN", "OUT"]) ||
            $quantity <= 0
        ) {
            http_response_code(400);
            echo json_encode([
                "error" => "Valid product ID, transaction type (IN or OUT), and quantity are required"
            ]);
            break;
        }

        try {

            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT quantity FROM products WHERE product_id = ? FOR UPDATE"
            );

            $stmt->bind_param("i", $product_id);
            $stmt->execute();

            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            $stmt->close();

            if (!$product) {
                $conn->rollback();
                http_response_code(404);
                echo json_encode(["error" => "Product not found"]);
                break;
            }

            $current_quantity = (int)$product["quantity"];

            if (
                $transaction_type === "OUT" &&
                $quantity > $current_quantity
            ) {
                $conn->rollback();
                http_response_code(400);
                echo json_encode([
                    "error" => "Insufficient stock available"
                ]);
                break;
            }

            if ($transaction_type === "IN") {
                $new_quantity = $current_quantity + $quantity;
            } else {
                $new_quantity = $current_quantity - $quantity;
            }

            $stmt = $conn->prepare(
                "INSERT INTO stock_transactions
                (product_id, transaction_type, quantity, notes)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isis",
                $product_id,
                $transaction_type,
                $quantity,
                $notes
            );

            $stmt->execute();
            $transaction_id = $conn->insert_id;
            $stmt->close();

            $stmt = $conn->prepare(
                "UPDATE products SET quantity = ? WHERE product_id = ?"
            );

            $stmt->bind_param("ii", $new_quantity, $product_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            echo json_encode([
                "message" => "Stock transaction recorded successfully",
                "transaction_id" => $transaction_id,
                "new_stock_quantity" => $new_quantity
            ]);

        } catch (Exception $e) {

            $conn->rollback();
            http_response_code(500);

            echo json_encode([
                "error" => "Failed to record stock transaction"
            ]);
        }

        break;


    // Unsupported methods
    default:

        http_response_code(405);

        echo json_encode([
            "error" => "Method not allowed"
        ]);

        break;
}
?>
