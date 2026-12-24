<?php
require_once __DIR__ . '/session.php';

function validId($id) {
    return preg_match('/^[0-9]{2}-[0-9]{5}-[0-9]$/D', $id);
}

function profileErrors($name, $phone) {
    $errors = [];
    if (!preg_match("/^[\\p{L}\\p{M} .'-]{3,100}$/uD", $name) || !preg_match('/\p{L}/u', $name)) {
        $errors['fullname'] = 'Enter your full name (3–100 characters).';
    }
    if (!preg_match('/^01[3-9][0-9]{8}$/D', $phone)) {
        $errors['phone'] = 'Enter an 11-digit Bangladeshi mobile number.';
    }
    return $errors;
}

function passwordErrors($password, $confirm) {
    $errors = [];
    if (strlen($password) > 72 || !preg_match('/^.{8,}$/uD', $password)
        || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors['password'] = 'Use 8 or more characters with upper and lower case, a number and a symbol (72 bytes max).';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    return $errors;
}

function fieldError($field) {
    global $errors;
    echo '<small role="alert" class="error" id="' . $field . '-error">' . escape($errors[$field] ?? '') . '</small>';
}

// Normal forms redirect. AJAX forms use the same validation and destination.
function finishForm($errors, $message, $page) {
    global $ajax;
    if ($errors) {
        if ($ajax) {
            jsonResponse(['success' => false, 'errors' => $errors], 422);
        }
        http_response_code(422);
        return;
    }
    $_SESSION['notice'] = $message;
    if ($ajax) {
        jsonResponse(['success' => true, 'message' => $message, 'redirect' => $page]);
    }
    redirect($page);
}
