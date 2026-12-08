
<?php

header("Content-Type: application/json");

require_once "../database.php";

$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {

    // GET: Retrieve all suppliers or one supplier
    case "GET":

        if (isset($_GET["id"])) {

            $id = intval($_GET["id"]);

            $stmt = $conn->prepare(
                "SELECT * FROM suppliers WHERE supplier_id = ?"
            );

            $stmt->bind_param("i", $id);

        } else {

            $stmt = $conn->prepare(
                "SELECT * FROM suppliers ORDER BY supplier_id DESC"
            );

        }

        $stmt->execute();

        $result = $stmt->get_result();

        $suppliers = [];

        while ($row = $result->fetch_assoc()) {
            $suppliers[] = $row;
        }

        echo json_encode($suppliers);

        break;


    // POST: Add a new supplier
    case "POST":

        $data = json_decode(file_get_contents("php://input"), true);

        // If JSON was not received, check regular form data
        if (!is_array($data)) {
            $data = $_POST;
        }

        $supplier_name = trim($data["supplier_name"] ?? "");

        if ($supplier_name === "") {

            http_response_code(400);

            echo json_encode([
                "error" => "Supplier name is required"
            ]);

            break;
        }

        $supplier_name = trim($data["supplier_name"]);
        $email = $data["email"] ?? null;
        $phone = $data["phone"] ?? null;
        $address = $data["address"] ?? null;

        $stmt = $conn->prepare(
            "INSERT INTO suppliers
            (supplier_name, email, phone, address)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssss",
            $supplier_name,
            $email,
            $phone,
            $address
        );

        if ($stmt->execute()) {

            http_response_code(201);

            echo json_encode([
                "message" => "Supplier added successfully",
                "supplier_id" => $conn->insert_id
            ]);

        } else {

            http_response_code(500);

            echo json_encode([
                "error" => "Failed to add supplier"
            ]);

        }

        break;


    // PUT: Update an existing supplier
    case "PUT":

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["supplier_id"]) ||
            !isset($data["supplier_name"]) ||
            trim($data["supplier_name"]) === ""
        ) {

            http_response_code(400);

            echo json_encode([
                "error" => "Supplier ID and name are required"
            ]);

            break;
        }

        $supplier_id = intval($data["supplier_id"]);
        $supplier_name = trim($data["supplier_name"]);
        $email = $data["email"] ?? null;
        $phone = $data["phone"] ?? null;
        $address = $data["address"] ?? null;

        $stmt = $conn->prepare(
            "UPDATE suppliers
            SET supplier_name = ?, email = ?, phone = ?, address = ?
            WHERE supplier_id = ?"
        );

        $stmt->bind_param(
            "ssssi",
            $supplier_name,
            $email,
            $phone,
            $address,
            $supplier_id
        );

        if ($stmt->execute()) {

            if ($stmt->affected_rows >= 0) {

                echo json_encode([
                    "message" => "Supplier updated successfully"
                ]);

            }

        } else {

            http_response_code(500);

            echo json_encode([
                "error" => "Failed to update supplier"
            ]);

        }

        break;


    // DELETE: Delete a supplier
    case "DELETE":

        $data = json_decode(file_get_contents("php://input"), true);

        $supplier_id = intval(
            $data["supplier_id"] ?? $_GET["id"] ?? 0
        );

        if ($supplier_id <= 0) {

            http_response_code(400);

            echo json_encode([
                "error" => "Valid supplier ID is required"
            ]);

            break;
        }

        $stmt = $conn->prepare(
            "DELETE FROM suppliers WHERE supplier_id = ?"
        );

        $stmt->bind_param("i", $supplier_id);

        try {

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {

                    echo json_encode([
                        "message" => "Supplier deleted successfully"
                    ]);

                } else {

                    http_response_code(404);

                    echo json_encode([
                        "error" => "Supplier not found"
                    ]);

                }

            }

        } catch (mysqli_sql_exception $e) {

            http_response_code(409);

            echo json_encode([
                "error" => "Cannot delete this supplier because products are assigned to it."
            ]);

        }

        break;


    default:

        http_response_code(405);

        echo json_encode([
            "error" => "Method not allowed"
        ]);

        break;

}

$conn->close();

?>
