<?php
// ============================================================
// Love Sunday Registration System
// File: admin/dashboard.php
// Description: Main admin dashboard.
//              Displays all registrations in a table.
//              Allows filtering by university and gender.
//              Allows searching by name, email, or phone.
//              Shows summary stats at the top.
//              Links to export and delete functionality.
//              Super admins see all registrations.
//              Location admins see only their university.
// ============================================================

// -- Start the session --
session_start();

// -- Authentication check --
// If not logged in, redirect to login page immediately
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// -- Connect to the database --
require_once '../config/db.php';

// -- Get logged-in admin details from session --
$adminId         = $_SESSION['admin_id'];
$adminFullName   = $_SESSION['admin_full_name'];
$adminRole       = $_SESSION['admin_role'];        // 'super' or 'location'
$adminUniversity = $_SESSION['admin_university'];  // null if super admin


// ============================================================
// HANDLE DELETE REQUEST
// Admins can delete a registration by clicking the delete
// button in the table. The request comes as a POST with
// the registration ID.
// ============================================================
$deleteMessage = '';
$deleteSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    $deleteId = intval($_POST['delete_id']);

    if ($deleteId > 0) {
        try {
            // -- Location admins can only delete from their university --
            if ($adminRole === 'location') {
                $stmtDel = $pdo->prepare("
                    DELETE FROM registrations
                    WHERE id = ? AND university_id = ?
                ");
                $stmtDel->execute([$deleteId, $adminUniversity]);
            } else {
                // Super admin can delete any registration
                $stmtDel = $pdo->prepare("DELETE FROM registrations WHERE id = ?");
                $stmtDel->execute([$deleteId]);
            }

            if ($stmtDel->rowCount() > 0) {
                $deleteSuccess = true;
                $deleteMessage = 'Registration deleted successfully.';
            } else {
                $deleteMessage = 'Registration not found or you do not have permission to delete it.';
            }

        } catch (PDOException $e) {
            $deleteMessage = 'Could not delete registration. Please try again.';
        }
    }
}


// ============================================================
// FILTERS & SEARCH
// Read filter values from GET parameters.
// These come from the filter dropdowns and search box.
// ============================================================

// Search query — matches name, email, or phone
$search       = trim($_GET['search']      ?? '');

// Filter by university (0 = all)
$filterUni    = intval($_GET['university'] ?? 0);

// Filter by gender ('' = all)
$filterGender = trim($_GET['gender']      ?? '');


// ============================================================
// BUILD THE REGISTRATIONS QUERY
// Dynamically build WHERE conditions based on active filters.
// Uses PDO prepared statements with bound parameters.
// ============================================================

// Base query — joins universities table for the name
$sql    = "
    SELECT
        r.id,
        r.full_name,
        r.email,
        r.phone,
        r.gender,
        r.age,
        r.registered_at,
        u.name AS university_name
    FROM registrations r
    JOIN universities u ON r.university_id = u.id
    WHERE 1=1
"; // WHERE 1=1 is a trick that lets us append AND clauses cleanly

$params = []; // Bound parameter values

// -- Location admin: restrict to their university only --
if ($adminRole === 'location') {
    $sql     .= " AND r.university_id = ?";
    $params[] = $adminUniversity;
}

// -- Search filter: match name, email, or phone --
if (!empty($search)) {
    $sql     .= " AND (r.full_name LIKE ? OR r.email LIKE ? OR r.phone LIKE ?)";
    $like     = '%' . $search . '%'; // Wildcard on both sides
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


// -- Execute the main registrations query --
$registrations = [];
try {
    $stmt          = $pdo->prepare($sql);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll();
} catch (PDOException $e) {
    $registrations = [];
}


// ============================================================
// FETCH SUMMARY STATISTICS
// Shown in the stat cards at the top of the dashboard.
// Location admins only see stats for their university.
// ============================================================

// Base WHERE for stats
$statsWhere  = $adminRole === 'location' ? "WHERE university_id = ?" : "WHERE 1=1";
$statsParams = $adminRole === 'location' ? [$adminUniversity] : [];

// Total registrations
$totalCount = 0;
try {
    $stmt       = $pdo->prepare("SELECT COUNT(*) as total FROM registrations {$statsWhere}");
    $stmt->execute($statsParams);
    $totalCount = $stmt->fetch()['total'];
} catch (PDOException $e) {}

// Male count
$maleCount = 0;
try {
    $whereGender = $adminRole === 'location'
        ? "WHERE university_id = ? AND gender = 'Male'"
        : "WHERE gender = 'Male'";
    $stmt       = $pdo->prepare("SELECT COUNT(*) as total FROM registrations {$whereGender}");
    $stmt->execute($statsParams);
    $maleCount  = $stmt->fetch()['total'];
} catch (PDOException $e) {}

// Female count
$femaleCount = 0;
try {
    $whereGender = $adminRole === 'location'
        ? "WHERE university_id = ? AND gender = 'Female'"
        : "WHERE gender = 'Female'";
    $stmt        = $pdo->prepare("SELECT COUNT(*) as total FROM registrations {$whereGender}");
    $stmt->execute($statsParams);
    $femaleCount = $stmt->fetch()['total'];
} catch (PDOException $e) {}

// Number of universities with at least one registration (super admin only)
$uniCount = 0;
if ($adminRole === 'super') {
    try {
        $stmt     = $pdo->prepare("SELECT COUNT(DISTINCT university_id) as total FROM registrations");
        $stmt->execute();
        $uniCount = $stmt->fetch()['total'];
    } catch (PDOException $e) {}
}


// ============================================================
// FETCH UNIVERSITIES FOR THE FILTER DROPDOWN
// Super admin sees all universities.
// Location admin doesn't need this dropdown.
// ============================================================
$universities = [];
if ($adminRole === 'super') {
    try {
        $stmt         = $pdo->query("SELECT id, name FROM universities ORDER BY name ASC");
        $universities = $stmt->fetchAll();
    } catch (PDOException $e) {}
}


// ============================================================
// BUILD EXPORT URL
// Pass current filters to export.php so the export
// matches what the admin is currently viewing.
// ============================================================
$exportParams = http_build_query([
    'search'     => $search,
    'university' => $filterUni,
    'gender'     => $filterGender,
]);
$exportUrl = 'export.php?' . $exportParams;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Love Sunday 2026</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Main stylesheet -->
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="admin-body">

<!-- ============================================================
     ADMIN NAVIGATION BAR
============================================================ -->
<nav class="admin-nav" role="navigation" aria-label="Admin navigation">

    <!-- Brand / Logo -->
    <div class="admin-nav__brand">
        <span class="admin-nav__brand-dot" aria-hidden="true"></span>
        Love Sunday — Admin
    </div>

    <!-- Right side: admin name + nav links + logout -->
    <div class="admin-nav__user">

        <!-- Show which university a location admin manages -->
        <?php if ($adminRole === 'location'): ?>
            <span style="font-size:0.78rem;color:var(--gray-mid);">
                Location Admin
            </span>
        <?php else: ?>
            <span style="font-size:0.78rem;color:var(--gold);">
                Super Admin
            </span>
        <?php endif; ?>

        <!-- Admin's full name -->
        <span><?php echo htmlspecialchars($adminFullName); ?></span>

        <!-- Link to manage admins (super admin only) -->
        <?php if ($adminRole === 'super'): ?>
            <a href="manage_admins.php" style="font-size:0.8rem;color:var(--gray-dark);font-weight:500;">
                Manage Admins
            </a>
        <?php endif; ?>

        <!-- Logout link -->
        <a href="logout.php" class="admin-nav__logout" aria-label="Log out of admin panel">
            Log Out
        </a>

    </div>
</nav>


<!-- ============================================================
     MAIN CONTENT
============================================================ -->
<main class="admin-main" role="main">

    <!-- Page title -->
    <h1 class="admin-title">Registrations</h1>
    <p class="admin-subtitle">
        <?php if ($adminRole === 'location'): ?>
            Viewing registrations for your assigned pickup location.
        <?php else: ?>
            Viewing all registrations across all pickup locations.
        <?php endif; ?>
    </p>

    <!-- ============================================
         DELETE FEEDBACK MESSAGE
         Shown after a delete action
    ============================================ -->
    <?php if (!empty($deleteMessage)): ?>
        <div class="alert <?php echo $deleteSuccess ? 'alert--success' : 'alert--error'; ?>"
             role="alert" aria-live="polite" style="margin-bottom:24px;">
            <?php echo htmlspecialchars($deleteMessage); ?>
        </div>
    <?php endif; ?>


    <!-- ============================================
         STAT CARDS
         Summary numbers at a glance
    ============================================ -->
    <div class="admin-stats" role="region" aria-label="Registration statistics">

        <!-- Total registrations -->
        <div class="stat-card">
            <p class="stat-card__label">Total Registered</p>
            <p class="stat-card__value"><?php echo number_format($totalCount); ?></p>
            <p class="stat-card__sub">All registrations</p>
        </div>

        <!-- Male count -->
        <div class="stat-card">
            <p class="stat-card__label">Male</p>
            <p class="stat-card__value"><?php echo number_format($maleCount); ?></p>
            <p class="stat-card__sub">
                <?php echo $totalCount > 0 ? round(($maleCount / $totalCount) * 100) . '%' : '0%'; ?>
                of total
            </p>
        </div>

        <!-- Female count -->
        <div class="stat-card">
            <p class="stat-card__label">Female</p>
            <p class="stat-card__value"><?php echo number_format($femaleCount); ?></p>
            <p class="stat-card__sub">
                <?php echo $totalCount > 0 ? round(($femaleCount / $totalCount) * 100) . '%' : '0%'; ?>
                of total
            </p>
        </div>

        <!-- Universities with registrations (super admin only) -->
        <?php if ($adminRole === 'super'): ?>
            <div class="stat-card">
                <p class="stat-card__label">Active Pickup Points</p>
                <p class="stat-card__value"><?php echo number_format($uniCount); ?></p>
                <p class="stat-card__sub">Universities with registrations</p>
            </div>
        <?php endif; ?>

        <!-- Currently filtered / shown -->
        <div class="stat-card">
            <p class="stat-card__label">Showing</p>
            <p class="stat-card__value"><?php echo number_format(count($registrations)); ?></p>
            <p class="stat-card__sub">
                <?php echo (!empty($search) || $filterUni > 0 || !empty($filterGender)) ? 'Filtered results' : 'All results'; ?>
            </p>
        </div>

    </div>
    <!-- END stat cards -->


    <!-- ============================================
         TOOLBAR: Search + Filters + Export button
    ============================================ -->
    <form
        method="GET"
        action="dashboard.php"
        class="admin-toolbar"
        role="search"
        aria-label="Filter registrations"
    >
        <!-- Search box -->
        <input
            type="text"
            name="search"
            class="admin-search"
            placeholder="Search by name, email or phone..."
            value="<?php echo htmlspecialchars($search); ?>"
            aria-label="Search registrations"
        >

        <!-- University filter (super admin only) -->
        <?php if ($adminRole === 'super'): ?>
            <select name="university" class="admin-filter" aria-label="Filter by university">
                <option value="0">All Pickup Points</option>
                <?php foreach ($universities as $uni): ?>
                    <option
                        value="<?php echo $uni['id']; ?>"
                        <?php echo $filterUni === intval($uni['id']) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($uni['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <!-- Gender filter -->
        <select name="gender" class="admin-filter" aria-label="Filter by gender">
            <option value="">All Genders</option>
            <option value="Male"   <?php echo $filterGender === 'Male'   ? 'selected' : ''; ?>>Male</option>
            <option value="Female" <?php echo $filterGender === 'Female' ? 'selected' : ''; ?>>Female</option>
        </select>

        <!-- Apply filters button -->
        <button type="submit" class="btn btn--primary" aria-label="Apply filters">
            <!-- Filter icon -->
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
            </svg>
            Filter
        </button>

        <!-- Clear filters (only show if a filter is active) -->
        <?php if (!empty($search) || $filterUni > 0 || !empty($filterGender)): ?>
            <a href="dashboard.php" class="btn btn--outline" aria-label="Clear all filters">
                Clear
            </a>
        <?php endif; ?>

        <!-- Export button — opens export.php with current filters -->
        <a
            href="<?php echo htmlspecialchars($exportUrl); ?>"
            class="btn btn--outline"
            aria-label="Export registrations to CSV"
        >
            <!-- Download icon -->
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            Export CSV
        </a>

    </form>
    <!-- END toolbar -->


    <!-- ============================================
         REGISTRATIONS TABLE
    ============================================ -->
    <div class="admin-table-wrapper" role="region" aria-label="Registrations table">

        <?php if (empty($registrations)): ?>
            <!-- Empty state message -->
            <div style="text-align:center;padding:60px 20px;color:var(--gray-mid);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"
                    style="margin:0 auto 16px;display:block;opacity:0.3;" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <p style="font-size:0.95rem;">
                    <?php echo !empty($search) || $filterUni > 0 || !empty($filterGender)
                        ? 'No registrations match your current filters.'
                        : 'No registrations yet.';
                    ?>
                </p>
                <?php if (!empty($search) || $filterUni > 0 || !empty($filterGender)): ?>
                    <a href="dashboard.php" style="color:var(--red-deep);font-size:0.85rem;margin-top:8px;display:inline-block;">
                        Clear filters
                    </a>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <table class="admin-table" aria-label="List of registrations">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Full Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Gender</th>
                        <th scope="col">Age</th>
                        <th scope="col">Pickup Location</th>
                        <th scope="col">Registered At</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Row counter for display (not the DB id)
                    $rowNumber = 1;

                    foreach ($registrations as $reg):

                        // Format the registration date/time
                        $regDate = new DateTime($reg['registered_at']);
                        $regDateFormatted = $regDate->format('d M Y, h:i A');

                    ?>
                    <tr>
                        <!-- Row number -->
                        <td style="color:var(--gray-mid);font-size:0.8rem;">
                            <?php echo $rowNumber++; ?>
                        </td>

                        <!-- Full name -->
                        <td>
                            <strong style="color:var(--black);">
                                <?php echo htmlspecialchars_decode($reg['full_name']); ?>
                            </strong>
                        </td>

                        <!-- Email -->
                        <td style="font-size:0.85rem;">
                            <?php echo htmlspecialchars_decode($reg['email']); ?>
                        </td>

                        <!-- Phone -->
                        <td style="font-size:0.85rem;">
                            <?php echo htmlspecialchars_decode($reg['phone']); ?>
                        </td>

                        <!-- Gender badge -->
                        <td>
                            <span class="badge badge--<?php echo strtolower($reg['gender']); ?>">
                                <?php echo htmlspecialchars($reg['gender']); ?>
                            </span>
                        </td>

                        <!-- Age -->
                        <td style="font-size:0.85rem;">
                            <?php echo htmlspecialchars($reg['age']); ?>
                        </td>

                        <!-- University pickup location -->
                        <td style="font-size:0.82rem;max-width:200px;">
                            <?php echo htmlspecialchars($reg['university_name']); ?>
                        </td>

                        <!-- Registration date/time -->
                        <td style="font-size:0.78rem;color:var(--gray-mid);white-space:nowrap;">
                            <?php echo htmlspecialchars($regDateFormatted); ?>
                        </td>

                        <!-- Delete action -->
                        <td>
                            <!-- Delete form — POST with registration ID -->
                            <!-- Uses a confirm dialog to prevent accidental deletion -->
                            <form
                                method="POST"
                                action="dashboard.php"
                                onsubmit="return confirmDelete('<?php echo htmlspecialchars(addslashes($reg['full_name'])); ?>')"
                                style="display:inline;"
                            >
                                <input type="hidden" name="delete_id" value="<?php echo $reg['id']; ?>">
                                <button
                                    type="submit"
                                    class="btn btn--danger"
                                    aria-label="Delete registration for <?php echo htmlspecialchars($reg['full_name']); ?>"
                                >
                                    <!-- Trash icon -->
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                        <path d="M10 11v6"></path>
                                        <path d="M14 11v6"></path>
                                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                    </svg>
                                    Delete
                                </button>
                            </form>
                        </td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Row count below table -->
            <div style="padding:14px 20px;border-top:1px solid var(--border-color);font-size:0.78rem;color:var(--gray-mid);">
                Showing <?php echo count($registrations); ?> registration<?php echo count($registrations) !== 1 ? 's' : ''; ?>
                <?php if (!empty($search) || $filterUni > 0 || !empty($filterGender)): ?>
                    (filtered from <?php echo $totalCount; ?> total)
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </div>
    <!-- END table wrapper -->

</main>


<!-- ============================================================
     INLINE JAVASCRIPT
     Only for the delete confirmation dialog.
============================================================ -->
<script>
    /**
     * confirmDelete()
     * Shows a browser confirmation dialog before deleting.
     * Returns true to proceed, false to cancel.
     */
    function confirmDelete(name) {
        return window.confirm(
            'Are you sure you want to delete the registration for "' + name + '"?\n\nThis action cannot be undone.'
        );
    }
</script>

</body>
</html>
