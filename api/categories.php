
<?php

header("Content-Type: application/json");

require_once "../database.php";

$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {

    // GET: Retrieve all categories or one category
    case "GET":

        if (isset($_GET["id"])) {

            $id = intval($_GET["id"]);

            $stmt = $conn->prepare(
                "SELECT * FROM categories WHERE category_id = ?"
            );

            $stmt->bind_param("i", $id);

        } else {

            $stmt = $conn->prepare(
                "SELECT * FROM categories ORDER BY category_id DESC"
            );

        }

        $stmt->execute();

        $result = $stmt->get_result();

        $categories = [];

        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }

        echo json_encode($categories);

        break;


    // POST: Add a new category
    case "POST":

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["category_name"]) ||
            trim($data["category_name"]) === ""
        ) {

            http_response_code(400);

            echo json_encode([
                "error" => "Category name is required"
            ]);

            break;
        }

        $category_name = trim($data["category_name"]);
        $description = $data["description"] ?? "";

        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name, description)
             VALUES (?, ?)"
        );

        $stmt->bind_param(
            "ss",
            $category_name,
            $description
        );

        if ($stmt->execute()) {

            http_response_code(201);

            echo json_encode([
                "message" => "Category added successfully",
                "category_id" => $conn->insert_id
            ]);

        } else {

            http_response_code(500);

            echo json_encode([
                "error" => "Failed to add category"
            ]);

        }

        break;


    // PUT: Update an existing category
    case "PUT":

        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["category_id"]) ||
            !isset($data["category_name"]) ||
            trim($data["category_name"]) === ""
        ) {

            http_response_code(400);

            echo json_encode([
                "error" => "Category ID and name are required"
            ]);

            break;
        }

        $category_id = intval($data["category_id"]);
        $category_name = trim($data["category_name"]);
        $description = $data["description"] ?? "";

        $stmt = $conn->prepare(
            "UPDATE categories
             SET category_name = ?, description = ?
             WHERE category_id = ?"
        );

        $stmt->bind_param(
            "ssi",
            $category_name,
            $description,
            $category_id
        );

        if ($stmt->execute()) {

            if ($stmt->affected_rows >= 0) {

                echo json_encode([
                    "message" => "Category updated successfully"
                ]);

            }

        } else {

            http_response_code(500);

            echo json_encode([
                "error" => "Failed to update category"
            ]);

        }

        break;


    // DELETE: Delete a category
    case "DELETE":

        $data = json_decode(file_get_contents("php://input"), true);

        $category_id = intval(
            $data["category_id"] ?? $_GET["id"] ?? 0
        );

        if ($category_id <= 0) {

            http_response_code(400);

            echo json_encode([
                "error" => "Valid category ID is required"
            ]);

            break;
        }

        $stmt = $conn->prepare(
            "DELETE FROM categories WHERE category_id = ?"
        );

        $stmt->bind_param("i", $category_id);

        try {

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {

                    echo json_encode([
                        "message" => "Category deleted successfully"
                    ]);

                } else {

                    http_response_code(404);

                    echo json_encode([
                        "error" => "Category not found"
                    ]);

                }

            }

        } catch (mysqli_sql_exception $e) {

            http_response_code(409);

            echo json_encode([
                "error" => "Cannot delete this category because products are assigned to it."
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
