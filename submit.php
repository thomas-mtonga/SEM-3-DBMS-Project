<?php
error_reporting(0);
ini_set('display_errors', 0);
// ============================================================
// Love Sunday Registration System
// File: submit.php
// Description: Handles the registration form POST submission.
//              Called via AJAX from main.js (fetch API).
//              Validates all input server-side, checks business
//              rules, inserts into the database, and returns
//              a JSON response back to the browser.
//
//              Always returns JSON:
//              { "success": true/false, "message": "..." }
// ============================================================

// -- Tell the browser to expect JSON back --
header('Content-Type: application/json');

// -- Only allow POST requests --
// If someone tries to access this file directly via browser,
// return an error immediately.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

// -- Connect to the database --
require_once 'config/db.php';

// -- Include the mail helper --
require_once 'mail.php';


// ============================================================
// STEP 1: COLLECT & SANITIZE INPUT
// htmlspecialchars() prevents XSS by converting special
// characters like < > & into safe HTML entities.
// trim() removes accidental leading/trailing whitespace.
// ============================================================

$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email']     ?? '');
$phone    = trim($_POST['phone']     ?? '');
$gender       = trim(htmlspecialchars($_POST['gender']       ?? '', ENT_QUOTES, 'UTF-8'));
$age          = intval($_POST['age']          ?? 0);  // Cast to integer
$universityId = intval($_POST['university_id'] ?? 0); // Cast to integer
$eventId      = intval($_POST['event_id']      ?? 1); // Cast to integer


// ============================================================
// STEP 2: SERVER-SIDE VALIDATION
// Never trust the browser alone — always validate on the server.
// JS validation is for UX speed; PHP validation is for security.
// ============================================================

$errors = []; // Collect all errors before responding

// -- Full Name --
if (empty($fullName) || strlen($fullName) < 3) {
    $errors[] = 'Please enter your full name (at least 3 characters).';
}

// -- Email --
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

// -- Phone --
if (empty($phone) || strlen(preg_replace('/\D/', '', $phone)) < 9) {
    // preg_replace removes non-digits before checking length
    $errors[] = 'Please enter a valid phone number.';
}

// -- Gender: must be exactly 'Male' or 'Female' --
if (!in_array($gender, ['Male', 'Female'])) {
    $errors[] = 'Please select a valid gender.';
}

// -- Age: must be a positive number --
if ($age < 1 || $age > 120) {
    $errors[] = 'Please enter a valid age.';
}

// -- University ID: must be a positive integer --
if ($universityId < 1) {
    $errors[] = 'Please select a valid pickup location.';
}

// -- Event ID: must be a positive integer --
if ($eventId < 1) {
    $errors[] = 'Invalid event. Please refresh and try again.';
}

// If there are any validation errors, return them and stop
if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => implode(' ', $errors) // Join all errors into one message
    ]);
    exit;
}


// ============================================================
// STEP 3: CHECK REGISTRATION CUTOFF
// Double-check on the server that registration is still open.
// The frontend also hides the form, but this is the real guard.
// ============================================================
try {
    $stmt  = $pdo->prepare("SELECT cutoff_datetime FROM events WHERE id = ? LIMIT 1");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        echo json_encode([
            'success' => false,
            'message' => 'Event not found. Please refresh and try again.'
        ]);
        exit;
    }

    // Compare current time to cutoff
    $now     = new DateTime();
    $cutoff  = new DateTime($event['cutoff_datetime']);

    if ($now >= $cutoff) {
        echo json_encode([
            'success' => false,
            'message' => 'Registration for this event is now closed.'
        ]);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Could not verify event details. Please try again.'
    ]);
    exit;
}


// ============================================================
// STEP 4: CHECK BUSINESS RULE — DUPLICATE REGISTRATION
// Rule: The same email is allowed only if:
//   (a) The name is DIFFERENT, AND
//   (b) The pickup university is the SAME
//
// So we block: same full_name + same email + same university
// We allow:    different full_name + same email + same university
// We block:    same email + different university (regardless of name)
// ============================================================
try {

    // -- Block: same email at a different university --
    // One email address cannot be used for different pickup points
    $stmtCheck = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM registrations
        WHERE email = ?
          AND university_id != ?
          AND event_id = ?
    ");
    $stmtCheck->execute([$email, $universityId, $eventId]);
    $crossUniversityCount = $stmtCheck->fetch()['total'];

    if ($crossUniversityCount > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'This email has already been registered at a different pickup location. All registrations under one email must use the same pickup point.'
        ]);
        exit;
    }

    // -- Block: exact same name + email + university combination --
    // This prevents the same person from registering twice
    $stmtDup = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM registrations
        WHERE full_name = ?
          AND email = ?
          AND university_id = ?
          AND event_id = ?
    ");
    $stmtDup->execute([$fullName, $email, $universityId, $eventId]);
    $duplicateCount = $stmtDup->fetch()['total'];

    if ($duplicateCount > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'This name has already been registered with this email at this pickup location.'
        ]);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Could not verify registration. Please try again.'
    ]);
    exit;
}


// ============================================================
// STEP 5: INSERT INTO DATABASE
// All checks passed — insert the new registration.
// Uses a prepared statement to prevent SQL injection.
// ============================================================
try {

    $stmtInsert = $pdo->prepare("
        INSERT INTO registrations
            (full_name, email, phone, gender, age, university_id, event_id)
        VALUES
            (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmtInsert->execute([
        $fullName,
        $email,
        $phone,
        $gender,
        $age,
        $universityId,
        $eventId
    ]);

    // Get the ID of the newly inserted row (useful for reference)
    $newRegistrationId = $pdo->lastInsertId();

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Registration could not be saved. Please try again.'
    ]);
    exit;
}


// ============================================================
// STEP 6: FETCH DETAILS FOR CONFIRMATION EMAIL
// Get the university name and event details so the
// confirmation email has all the info the registrant needs.
// ============================================================
$universityName  = 'your selected university';
$eventDetails    = null;

try {
    // Fetch university name
    $stmtUni = $pdo->prepare("SELECT name FROM universities WHERE id = ? LIMIT 1");
    $stmtUni->execute([$universityId]);
    $uni = $stmtUni->fetch();
    if ($uni) {
        $universityName = $uni['name'];
    }

    // Fetch full event details
    $stmtEvent = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
    $stmtEvent->execute([$eventId]);
    $eventDetails = $stmtEvent->fetch();

} catch (PDOException $e) {
    // If this fails, we still continue — registration was saved
    // The email just won't have full details
}


// ============================================================
// STEP 7: SEND CONFIRMATION EMAIL
// Calls the sendConfirmationEmail() function from mail.php.
// If email fails, we still return success — the registration
// was saved, so we don't want to mislead the user.
// ============================================================
$emailSent = false;


// ============================================================
// STEP 8: RETURN SUCCESS RESPONSE
// Send a JSON success response back to main.js.
// main.js will show the success message to the user.
// ============================================================
$successMessage = 'You have been successfully registered for Love Sunday 2026! ';

if ($emailSent) {
    $successMessage .= 'A confirmation email has been sent to ' . $email . '.';
} else {
    $successMessage .= 'Please note: we could not send a confirmation email, but your registration has been saved.';
}

echo json_encode([
    'success' => true,
    'message' => $successMessage
]);
exit;
