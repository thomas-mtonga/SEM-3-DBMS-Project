<?php
// ============================================================
// Love Sunday Registration System
// File: admin/export.php
// Description: Exports registrations as a downloadable CSV.
//              Called from the Export CSV button on dashboard.
//              Respects the same filters active on the dashboard
//              (search, university, gender) so what you see
//              is exactly what you export.
//
//              Location admins can only export their university.
//              Super admins export all (or filtered) data.
//
//              No HTML is output — just raw CSV with headers
//              that tell the browser to download it as a file.
// ============================================================

// -- Start the session --
session_start();

// -- Authentication check --
// Must be logged in to export data
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// -- Connect to the database --
require_once '../config/db.php';

// -- Get logged-in admin details --
$adminRole       = $_SESSION['admin_role'];
$adminUniversity = $_SESSION['admin_university'];


// ============================================================
// READ FILTERS FROM GET PARAMETERS
// These match the filters on the dashboard so the export
// reflects exactly what the admin is currently viewing.
// ============================================================
$search       = trim($_GET['search']      ?? '');
$filterUni    = intval($_GET['university'] ?? 0);
$filterGender = trim($_GET['gender']      ?? '');


// ============================================================
// BUILD THE QUERY
// Same logic as dashboard.php — dynamic WHERE clauses
// based on active filters and admin role.
// ============================================================
$sql    = "
    SELECT
        r.id,
        r.full_name,
        r.email,
        r.phone,
        r.gender,
        r.age,
        u.name AS university_name,
        r.registered_at
    FROM registrations r
    JOIN universities u ON r.university_id = u.id
    WHERE 1=1
";

$params = [];

// -- Location admin: restrict to their university only --
if ($adminRole === 'location') {
    $sql     .= " AND r.university_id = ?";
    $params[] = $adminUniversity;
}

// -- Search filter --
if (!empty($search)) {
    $sql     .= " AND (r.full_name LIKE ? OR r.email LIKE ? OR r.phone LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// -- University filter (super admin only) --
if ($adminRole === 'super' && $filterUni > 0) {
    $sql     .= " AND r.university_id = ?";
    $params[] = $filterUni;
}

// -- Gender filter --
if (!empty($filterGender) && in_array($filterGender, ['Male', 'Female'])) {
    $sql     .= " AND r.gender = ?";
    $params[] = $filterGender;
}

// -- Order by most recent first --
$sql .= " ORDER BY r.registered_at DESC";


// -- Execute the query --
$registrations = [];
try {
    $stmt          = $pdo->prepare($sql);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll();
} catch (PDOException $e) {
    // If query fails, redirect back to dashboard with an error notice
    header('Location: dashboard.php?export_error=1');
    exit;
}


// ============================================================
// GENERATE THE CSV FILENAME
// Include the current date so exported files are easy
// to identify e.g. "love-sunday-registrations-2026-05-14.csv"
// ============================================================
$filename = 'love-sunday-registrations-' . date('Y-m-d') . '.csv';


// ============================================================
// SET HTTP HEADERS
// These tell the browser:
//   - This is a file download, not a web page
//   - The file type is CSV (text/csv)
//   - The suggested filename for saving
//   - Don't cache this file
// ============================================================
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// -- Add UTF-8 BOM --
// This ensures Excel opens the CSV with correct character
// encoding (especially important for names with special chars)
echo "\xEF\xBB\xBF";


// ============================================================
// OPEN THE OUTPUT STREAM
// php://output writes directly to the browser response.
// fputcsv() handles proper CSV formatting automatically:
//   - Wraps values with commas or quotes in double quotes
//   - Escapes existing double quotes
// ============================================================
$output = fopen('php://output', 'w');


// ============================================================
// WRITE THE HEADER ROW
// Column names for the CSV — these appear as the first row.
// ============================================================
fputcsv($output, [
    '#',
    'Full Name',
    'Email',
    'Phone',
    'Gender',
    'Age',
    'Pickup Location (University)',
    'Registered At'
]);


// ============================================================
// WRITE DATA ROWS
// Loop through each registration and write it as a CSV row.
// htmlspecialchars_decode() reverses the HTML encoding we
// applied on input so names appear normally in the CSV.
// ============================================================
$rowNumber = 1;

foreach ($registrations as $reg) {

    // Format the registration date/time for readability
    // e.g. "14 May 2026, 10:30 AM"
    $regDate          = new DateTime($reg['registered_at']);
    $regDateFormatted = $regDate->format('d M Y, h:i A');

    // Write one row per registration
    fputcsv($output, [
        $rowNumber++,
        htmlspecialchars_decode($reg['full_name']),     // Reverse HTML encoding
        htmlspecialchars_decode($reg['email']),
        htmlspecialchars_decode($reg['phone']),
        $reg['gender'],
        $reg['age'],
        htmlspecialchars_decode($reg['university_name']),
        $regDateFormatted
    ]);
}


// ============================================================
// WRITE SUMMARY ROW AT THE BOTTOM
// Gives a quick count at the end of the file.
// An empty row separates data from the summary.
// ============================================================

// Empty separator row
fputcsv($output, []);

// Summary row
fputcsv($output, [
    '',
    'Total Registrations: ' . count($registrations),
    '',
    '',
    'Male: '   . count(array_filter($registrations, fn($r) => $r['gender'] === 'Male')),
    'Female: ' . count(array_filter($registrations, fn($r) => $r['gender'] === 'Female')),
    '',
    'Exported: ' . date('d M Y, h:i A')
]);


// -- Close the output stream --
fclose($output);

// -- Stop all further output --
exit;
