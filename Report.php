<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function report_json(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function report_string(string $key, int $maxLength = 1000): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        return '';
    }
    return $value;
}


if (empty($_SESSION['user_id'])) {
    report_json(401, [
        'success' => false,
        'message' => 'Your login session has expired. Please log in again.'
    ]);
}

$userId = (int) $_SESSION['user_id'];


$userStmt = $conn->prepare(
    'SELECT id, fullname, studentid, email, phone, usertype FROM users WHERE id = ? LIMIT 1'
);
if (!$userStmt) {
    error_log('Report user query prepare failed: ' . $conn->error);
    report_json(500, ['success' => false, 'message' => 'Could not load your account.']);
}
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    report_json(401, ['success' => false, 'message' => 'Account not found. Please log in again.']);
}

$action = $_GET['action'] ?? '';


if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'init') {
    $categories = [];
    $categoryResult = $conn->query('SELECT id, name FROM categories ORDER BY name ASC');
    if (!$categoryResult) {
        error_log('Report category query failed: ' . $conn->error);
        report_json(500, ['success' => false, 'message' => 'Could not load item categories.']);
    }

    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = [
            'id' => (int) $row['id'],
            'name' => $row['name']
        ];
    }

    if (!$categories) {
        report_json(500, [
            'success' => false,
            'message' => 'No categories exist yet. Import the supplied SQL migration first.'
        ]);
    }

    if (empty($_SESSION['report_csrf'])) {
        $_SESSION['report_csrf'] = bin2hex(random_bytes(32));
    }

    report_json(200, [
        'success' => true,
        'csrf_token' => $_SESSION['report_csrf'],
        'today' => date('Y-m-d'),
        'categories' => $categories,
        'reporter' => [
            'fullname' => $user['fullname'],
            'studentid' => $user['studentid'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'usertype' => $user['usertype']
        ]
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    report_json(405, ['success' => false, 'message' => 'Method not allowed.']);
}


$submittedToken = $_POST['csrf_token'] ?? '';
if (!is_string($submittedToken) || empty($_SESSION['report_csrf']) ||
    !hash_equals($_SESSION['report_csrf'], $submittedToken)) {
    report_json(403, [
        'success' => false,
        'message' => 'Your form security token expired. Refresh the page and try again.'
    ]);
}

$type = report_string('type', 10);
$title = report_string('title', 100);
$description = report_string('description', 1000);
$location = report_string('location', 100);
$itemDate = report_string('item_date', 10);
$categoryRaw = $_POST['category_id'] ?? '';
$itemNow = report_string('item_now', 30);
$confirmed = ($_POST['confirmation'] ?? '') === 'yes';
$errors = [];

if (!in_array($type, ['lost', 'found'], true)) {
    $errors['type'] = 'Choose Lost or Found.';
}


if ($title === '') {
    $errors['title'] = 'Item name is required.';
} elseif (mb_strlen($title, 'UTF-8') < 3) {
    $errors['title'] = 'Item name must contain at least 3 characters.';
}


if ($description === '') {
    $errors['description'] = 'Description is required.';
} elseif (mb_strlen($description, 'UTF-8') < 10) {
    $errors['description'] = 'Description must contain at least 10 characters.';
}


if ($location === '') {
    $errors['location'] = 'Location is required.';
} elseif (mb_strlen($location, 'UTF-8') < 3) {
    $errors['location'] = 'Location must contain at least 3 characters.';
}


$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $itemDate);
$dateValid = $dateObject && $dateObject->format('Y-m-d') === $itemDate;
if (!$dateValid) {
    $errors['item_date'] = 'Choose a valid item date.';
} elseif ($itemDate > date('Y-m-d')) {
    $errors['item_date'] = 'Item date cannot be in the future.';
}


$categoryId = filter_var($categoryRaw, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
if (!$categoryId) {
    $errors['category_id'] = 'Select an item category.';
} else {
    $categoryCheck = $conn->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
    if (!$categoryCheck) {
        error_log('Report category validation prepare failed: ' . $conn->error);
        report_json(500, ['success' => false, 'message' => 'Database error while validating category.']);
    }
    $categoryCheck->bind_param('i', $categoryId);
    $categoryCheck->execute();
    $categoryExists = $categoryCheck->get_result()->num_rows === 1;
    $categoryCheck->close();
    if (!$categoryExists) {
        $errors['category_id'] = 'The selected category does not exist.';
    }
}


$allowedItemNow = ['With me', 'Security Office', 'Left where found'];
if ($type === 'found' && !in_array($itemNow, $allowedItemNow, true)) {
    $errors['item_now'] = 'Choose where the found item is currently kept.';
}
if ($type === 'lost') {
    $itemNow = '';
}

if (!$confirmed) {
    $errors['confirmation'] = 'Please confirm that the information is accurate.';
}

if ($errors) {
    report_json(422, [
        'success' => false,
        'message' => 'Please correct the highlighted fields.',
        'errors' => $errors
    ]);
}


$contactPhone = $user['phone'] ?: null;
$itemNowValue = ($type === 'found') ? $itemNow : null;

$insert = $conn->prepare(
    "INSERT INTO items
        (user_id, type, title, category_id, location, item_date,
         description, contact_phone, item_now, confirmed, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'open')"
);

if (!$insert) {
    error_log('Report insert prepare failed: ' . $conn->error);
    report_json(500, [
        'success' => false,
        'message' => 'Could not prepare the report. Make sure the database migration was imported.'
    ]);
}

$insert->bind_param(
    'ississsss',
    $userId,
    $type,
    $title,
    $categoryId,
    $location,
    $itemDate,
    $description,
    $contactPhone,
    $itemNowValue
);

if (!$insert->execute()) {
    error_log('Report insert failed: ' . $insert->error);
    $insert->close();
    report_json(500, [
        'success' => false,
        'message' => 'The report could not be saved. Check the database structure.'
    ]);
}

$newItemId = (int) $insert->insert_id;
$insert->close();


$_SESSION['report_csrf'] = bin2hex(random_bytes(32));

report_json(201, [
    'success' => true,
    'message' => ucfirst($type) . ' item report submitted successfully.',
    'item_id' => $newItemId,
    'csrf_token' => $_SESSION['report_csrf'],
    'redirect' => 'Dashboard.php'
]);
