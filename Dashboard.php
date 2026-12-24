<?php
require_once __DIR__ . "/Dashboard_login.php";
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function run($conn, $sql, $params = []) {
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat("s", count($params)), ...$params);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function input($key) {
    $value = $_GET[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . "/config/db.php";

    // Server-side validation
    $q = input("q");
    $date = input("date");
    $error = "";

    if ($q !== "" && (strlen($q) < 2 || strlen($q) > 100)) {
        $error = "Search text must be 2 to 100 characters.";
    } elseif ($date !== "") {
        $d = DateTime::createFromFormat("Y-m-d", $date);
        date_default_timezone_set("Asia/Dhaka");
        if (!$d || $d->format("Y-m-d") !== $date || $date > date("Y-m-d")) {
            $error = "Enter a valid date that is not in the future.";
        }
    }

    if ($error !== "") {
        http_response_code(422);
        echo json_encode(["success" => false, "message" => $error]);
        exit;
    }

    $where = ["i.status = 'open'"];
    $params = [];

    if (input("q") !== "") {
        $where[] = "(i.title LIKE ? OR i.description LIKE ?)";
        $params[] = "%" . input("q") . "%";
        $params[] = "%" . input("q") . "%";
    }

    $filters = [
        "type" => "i.type",
        "category" => "i.category_id",
        "location" => "i.location",
        "date" => "i.item_date"
    ];

    foreach ($filters as $key => $column) {
        if (input($key) !== "") {
            $where[] = "$column = ?";
            $params[] = input($key);
        }
    }

    $items = run($conn,
        "SELECT i.title, i.type, i.location, i.item_date, i.description, i.image,
                i.contact_phone, c.name AS category, u.fullname AS reporter, u.email
         FROM items i
         JOIN categories c ON c.id = i.category_id
         JOIN users u ON u.id = i.user_id
         WHERE " . implode(" AND ", $where) . "
         ORDER BY i.created_at DESC
         LIMIT 20", $params);

    $stats = run($conn,
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'open'), 0) AS open,
                COALESCE(SUM(status = 'resolved'), 0) AS resolved
         FROM items WHERE user_id = ?", [$_SESSION["user_id"]]);

    echo json_encode([
        "success" => true,
        "user" => $_SESSION["fullname"] ?? "User",
        "stats" => $stats[0],
        "items" => $items,
        "categories" => run($conn, "SELECT id, name FROM categories ORDER BY name"),
        "locations" => run($conn, "SELECT DISTINCT location FROM items WHERE status = 'open' ORDER BY location")
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database error. Check config/db.php and that the users, categories and items tables exist."
    ]);
}