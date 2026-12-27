
<?php

require_once __DIR__ . "/config/session.php";
require_once __DIR__ . "/config/db.php";

header("Content-Type: application/json; charset=UTF-8");

function respond($success, $message, $extra = [], $status = 200) {
    http_response_code($status);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit();
}

// Check login session
if (!isset($_SESSION["user_id"])) {
    respond(false, "Please login first.", [], 401);
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    respond(false, "Invalid request method.", [], 405);
}

if (!isset($conn) || $conn->connect_error) {
    respond(false, "Database connection failed.", [], 500);
}

$action = $_GET["action"] ?? "recent";

try {

    // ITEM DETAILS
    if ($action === "detail") {

        $id = filter_var(
            $_GET["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            respond(false, "Invalid item ID.", [], 422);
        }

        $sql = "
            SELECT
                i.id,
                i.type,
                i.title,
                c.name AS category,
                i.location,
                i.item_date,
                i.description,
                i.image,
                i.contact_phone,
                i.status,
                u.fullname AS reporter

            FROM items i

            INNER JOIN categories c
                ON i.category_id = c.id

            INNER JOIN users u
                ON i.user_id = u.id

            WHERE i.id = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $item = $result->fetch_assoc();

        $stmt->close();

        if (!$item) {
            respond(false, "Item not found.", [], 404);
        }

        respond(true, "Item details loaded.", [
            "item" => $item
        ]);
    }


    // VALIDATE ACTION
    if (!in_array($action, ["recent", "search"], true)) {
        respond(false, "Invalid action.", [], 400);
    }


    // SEARCH INPUTS
    $keyword = trim($_GET["keyword"] ?? "");
    $category = trim($_GET["category"] ?? "");
    $location = trim($_GET["location"] ?? "");
    $date = trim($_GET["date"] ?? "");

    if (strlen($keyword) > 100 ||
        strlen($category) > 50 ||
        strlen($location) > 100) {

        respond(false, "Search input is too long.", [], 422);
    }

    if ($date !== "") {

        $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

        if (!$dateObject ||
            $dateObject->format("Y-m-d") !== $date) {

            respond(false, "Invalid date.", [], 422);
        }
    }


    // FETCH ITEMS
    $sql = "
        SELECT
            i.id,
            i.type,
            i.title,
            c.name AS category,
            i.location,
            i.item_date,
            i.description,
            i.image,
            i.status

        FROM items i

        INNER JOIN categories c
            ON i.category_id = c.id

        WHERE
            i.status = 'open'

            AND (
                ? = ''
                OR i.title LIKE CONCAT('%', ?, '%')
                OR i.description LIKE CONCAT('%', ?, '%')
            )

            AND (? = '' OR c.name = ?)

            AND (? = '' OR i.location = ?)

            AND (? = '' OR i.item_date = ?)

        ORDER BY i.created_at DESC

        LIMIT 50
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        respond(false, "Unable to prepare item query.", [], 500);
    }

    $stmt->bind_param(
        "sssssssss",
        $keyword,
        $keyword,
        $keyword,
        $category,
        $category,
        $location,
        $location,
        $date,
        $date
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $items = [];

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $stmt->close();


    // FETCH CATEGORIES
    $categoryResult = $conn->query(
        "SELECT name FROM categories ORDER BY name ASC"
    );

    $categories = [];

    if ($categoryResult) {
        while ($row = $categoryResult->fetch_assoc()) {
            $categories[] = $row["name"];
        }
    }


    // FETCH LOCATIONS
    $locationResult = $conn->query(
        "SELECT DISTINCT location
         FROM items
         WHERE location IS NOT NULL
         AND location <> ''
         ORDER BY location ASC"
    );

    $locations = [];

    if ($locationResult) {
        while ($row = $locationResult->fetch_assoc()) {
            $locations[] = $row["location"];
        }
    }


    respond(true, "Items loaded successfully.", [
        "count" => count($items),
        "items" => $items,
        "categories" => $categories,
        "locations" => $locations
    ]);

} catch (Throwable $e) {

    error_log("Dashboard API Error: " . $e->getMessage());

    respond(false, "A server error occurred.", [], 500);
}

?>
