<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

function foundRespond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function foundGetCategoryId(mysqli $conn, string $categoryName): ?int
{
    $stmt = $conn->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $stmt->bind_param('s', $categoryName);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row ? (int)$row['id'] : null;
}

function foundGetUserPhone(mysqli $conn, int $userId): string
{
    $stmt = $conn->prepare('SELECT phone FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return trim((string)($row['phone'] ?? ''));
}

try {
    if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
        foundRespond(401, [
            'success' => false,
            'message' => 'Your session has expired. Please log in again.'
        ]);
    }

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('The shared database connection was not loaded from config/db.php.');
    }

    $userId = (int)$_SESSION['user_id'];
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $method === 'GET'
        ? (string)($_GET['action'] ?? 'list')
        : (string)($_POST['action'] ?? '');

    // LIST: display open Found items from the shared items table.
    if ($method === 'GET' && $action === 'list') {
        $sql = "SELECT
                    i.id,
                    i.user_id,
                    i.title,
                    c.name AS category,
                    i.location,
                    i.item_date,
                    i.description,
                    i.item_now,
                    i.contact_phone,
                    u.fullname AS reporter
                FROM items AS i
                INNER JOIN categories AS c ON c.id = i.category_id
                INNER JOIN users AS u ON u.id = i.user_id
                WHERE i.type = 'found' AND i.status = 'open'
                ORDER BY i.created_at DESC, i.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $items = [];

        while ($row = $result->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['user_id'] = (int)$row['user_id'];
            $row['is_owner'] = ((int)$row['user_id'] === $userId);
            $items[] = $row;
        }

        $stmt->close();
        foundRespond(200, ['success' => true, 'items' => $items]);
    }

    if ($method !== 'POST') {
        foundRespond(405, ['success' => false, 'message' => 'Method not allowed.']);
    }

    // DELETE: only the user who submitted this Found report can delete it.
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        if ($id <= 0) {
            foundRespond(422, ['success' => false, 'message' => 'Invalid Found report ID.']);
        }

        $stmt = $conn->prepare("DELETE FROM items WHERE id = ? AND user_id = ? AND type = 'found'");
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();

        if ($deleted !== 1) {
            foundRespond(404, ['success' => false, 'message' => 'Report not found or you do not have permission to delete it.']);
        }

        foundRespond(200, ['success' => true, 'message' => 'Found report deleted successfully.']);
    }

    if ($action !== 'create' && $action !== 'update') {
        foundRespond(400, ['success' => false, 'message' => 'Invalid request action.']);
    }

    $id = (int)($_POST['id'] ?? 0);
    $itemName = trim((string)($_POST['item_name'] ?? ''));
    $categoryName = trim((string)($_POST['category'] ?? ''));
    $location = trim((string)($_POST['location'] ?? ''));
    $keptAt = trim((string)($_POST['kept_at'] ?? ''));
    $itemDate = trim((string)($_POST['report_date'] ?? ''));
    $reportTime = trim((string)($_POST['report_time'] ?? ''));
    $descriptionText = trim((string)($_POST['description'] ?? ''));
    $additionalInfo = trim((string)($_POST['info'] ?? ''));

    if ($itemName === '' || mb_strlen($itemName) > 100) {
        foundRespond(422, ['success' => false, 'message' => 'Enter an item name (maximum 100 characters).']);
    }

    $allowedCategories = ['Electronics', 'Bags', 'Bottles', 'Keys', 'Books', 'Clothing', 'ID & Cards', 'Other'];
    if (!in_array($categoryName, $allowedCategories, true)) {
        foundRespond(422, ['success' => false, 'message' => 'Please select a valid category.']);
    }

    if ($location === '' || mb_strlen($location) > 150) {
        foundRespond(422, ['success' => false, 'message' => 'Enter where you found the item (maximum 150 characters).']);
    }

    if ($keptAt === '' || mb_strlen($keptAt) > 255) {
        foundRespond(422, ['success' => false, 'message' => 'Enter where the item is currently kept (maximum 255 characters).']);
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $itemDate);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $itemDate) {
        foundRespond(422, ['success' => false, 'message' => 'Select a valid found date.']);
    }

    $allowedTimes = ['', 'Morning', 'Afternoon', 'Evening', 'Night'];
    if (!in_array($reportTime, $allowedTimes, true)) {
        foundRespond(422, ['success' => false, 'message' => 'Select a valid approximate time.']);
    }

    if (mb_strlen($descriptionText) > 1500 || mb_strlen($additionalInfo) > 1000) {
        foundRespond(422, ['success' => false, 'message' => 'The description or additional information is too long.']);
    }

    $categoryId = foundGetCategoryId($conn, $categoryName);
    if ($categoryId === null) {
        foundRespond(422, [
            'success' => false,
            'message' => 'This category is not in the categories table. Run found_database_update.sql and check the category list.'
        ]);
    }

    $contactPhone = foundGetUserPhone($conn, $userId);
    if ($contactPhone === '') {
        foundRespond(422, [
            'success' => false,
            'message' => 'No phone number is saved in your account. Update your profile or registration details first.'
        ]);
    }

    // The existing items table has one description column. Keep the teammate's
    // time and additional-information fields inside that description.
    $descriptionParts = [];
    if ($descriptionText !== '') {
        $descriptionParts[] = $descriptionText;
    }
    if ($reportTime !== '') {
        $descriptionParts[] = 'Approximate time found: ' . $reportTime;
    }
    if ($additionalInfo !== '') {
        $descriptionParts[] = 'Additional information: ' . $additionalInfo;
    }
    $description = implode("\n\n", $descriptionParts);

    if ($action === 'create') {
        $stmt = $conn->prepare(
            "INSERT INTO items
                (user_id, type, title, category_id, location, item_date, description, image, contact_phone, status, item_now)
             VALUES (?, 'found', ?, ?, ?, ?, ?, '', ?, 'open', ?)"
        );
        $stmt->bind_param(
            'isisssss',
            $userId,
            $itemName,
            $categoryId,
            $location,
            $itemDate,
            $description,
            $contactPhone,
            $keptAt
        );
        $stmt->execute();
        $newId = (int)$stmt->insert_id;
        $stmt->close();

        foundRespond(201, [
            'success' => true,
            'message' => 'Found item report submitted successfully.',
            'id' => $newId
        ]);
    }

    if ($id <= 0) {
        foundRespond(422, ['success' => false, 'message' => 'Invalid Found report ID for update.']);
    }

    $stmt = $conn->prepare(
        "UPDATE items
         SET title = ?, category_id = ?, location = ?, item_date = ?, description = ?, contact_phone = ?, item_now = ?
         WHERE id = ? AND user_id = ? AND type = 'found'"
    );
    $stmt->bind_param(
        'sisssssii',
        $itemName,
        $categoryId,
        $location,
        $itemDate,
        $description,
        $contactPhone,
        $keptAt,
        $id,
        $userId
    );
    $stmt->execute();
    $updated = $stmt->affected_rows;
    $stmt->close();

    // affected_rows can be zero when the submitted values are identical, so
    // verify ownership/existence instead of treating zero as an automatic error.
    if ($updated === 0) {
        $check = $conn->prepare("SELECT id FROM items WHERE id = ? AND user_id = ? AND type = 'found' LIMIT 1");
        $check->bind_param('ii', $id, $userId);
        $check->execute();
        $exists = $check->get_result()->num_rows === 1;
        $check->close();
        if (!$exists) {
            foundRespond(404, ['success' => false, 'message' => 'Report not found or you do not have permission to update it.']);
        }
    }

    foundRespond(200, ['success' => true, 'message' => 'Found report updated successfully.']);

} catch (Throwable $error) {
    error_log('Found module error: ' . $error->getMessage());
    $message = 'A database error occurred. Check that the items table has the item_now column, and import found_database_update.sql if it is missing.';

    // This project is running locally in XAMPP. The detail helps diagnose local schema mismatches.
    if (($_SERVER['HTTP_HOST'] ?? '') === 'localhost') {
        $message .= ' Details: ' . $error->getMessage();
    }

    foundRespond(500, ['success' => false, 'message' => $message]);
}
