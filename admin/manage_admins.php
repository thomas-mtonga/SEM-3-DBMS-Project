<?php
// ============================================================
// Love Sunday Registration System
// File: admin/manage_admins.php
// Description: Allows super admins to:
//              - View all admin accounts
//              - Create new admin accounts
//              - Enable or disable existing accounts
//              - Assign location admins to a university
//
//              SUPER ADMIN ONLY — location admins are
//              redirected back to the dashboard if they
//              try to access this page.
// ============================================================

// -- Start the session --
session_start();

// -- Authentication check --
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// -- Super admin only --
// Location admins have no business here
if ($_SESSION['admin_role'] !== 'super') {
    header('Location: dashboard.php');
    exit;
}

// -- Connect to the database --
require_once '../config/db.php';


// ============================================================
// INITIALISE FEEDBACK VARIABLES
// ============================================================
$successMessage = '';
$errorMessage   = '';


// ============================================================
// HANDLE POST ACTIONS
// Three possible actions come via POST:
//   1. 'create'  — create a new admin account
//   2. 'toggle'  — enable or disable an existing account
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = trim($_POST['action'] ?? '');


    // ----------------------------------------------------------
    // ACTION 1: CREATE NEW ADMIN
    // ----------------------------------------------------------
    if ($action === 'create') {

        // -- Collect and sanitize input --
        $newUsername   = trim(htmlspecialchars($_POST['new_username']    ?? '', ENT_QUOTES, 'UTF-8'));
        $newFullName   = trim(htmlspecialchars($_POST['new_full_name']   ?? '', ENT_QUOTES, 'UTF-8'));
        $newPassword   = $_POST['new_password']    ?? '';
        $newPassword2  = $_POST['new_password2']   ?? '';
        $newRole       = trim($_POST['new_role']    ?? 'location');
        $newUniversity = intval($_POST['new_university'] ?? 0);

        // -- Validate input --
        $valid = true;

        if (empty($newUsername) || strlen($newUsername) < 3) {
            $errorMessage = 'Username must be at least 3 characters.';
            $valid = false;
        }

        if ($valid && empty($newFullName)) {
            $errorMessage = 'Please enter the full name.';
            $valid = false;
        }

        if ($valid && strlen($newPassword) < 8) {
            $errorMessage = 'Password must be at least 8 characters.';
            $valid = false;
        }

        if ($valid && $newPassword !== $newPassword2) {
            $errorMessage = 'Passwords do not match.';
            $valid = false;
        }

        if ($valid && !in_array($newRole, ['super', 'location'])) {
            $errorMessage = 'Invalid role selected.';
            $valid = false;
        }

        // Location admins must be assigned to a university
        if ($valid && $newRole === 'location' && $newUniversity < 1) {
            $errorMessage = 'Please select a university for location admins.';
            $valid = false;
        }

        // Super admins are not tied to a university
        if ($valid && $newRole === 'super') {
            $newUniversity = null;
        }

        if ($valid) {
            // -- Check username is not already taken --
            try {
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) as total FROM admins WHERE username = ?");
                $stmtCheck->execute([$newUsername]);
                $taken = $stmtCheck->fetch()['total'];

                if ($taken > 0) {
                    $errorMessage = 'That username is already taken. Please choose another.';
                    $valid = false;
                }
            } catch (PDOException $e) {
                $errorMessage = 'Could not verify username. Please try again.';
                $valid = false;
            }
        }

        if ($valid) {
            // -- Hash the password using bcrypt --
            // Never store plain text passwords.
            // password_hash() uses bcrypt by default (PASSWORD_DEFAULT).
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // -- Insert the new admin --
            try {
                $stmtInsert = $pdo->prepare("
                    INSERT INTO admins
                        (username, password, full_name, role, university_id, is_active)
                    VALUES
                        (?, ?, ?, ?, ?, 1)
                ");
                $stmtInsert->execute([
                    $newUsername,
                    $hashedPassword,
                    $newFullName,
                    $newRole,
                    $newUniversity  // null for super, university ID for location
                ]);

                $successMessage = "Admin account for \"{$newFullName}\" created successfully.";

            } catch (PDOException $e) {
                $errorMessage = 'Could not create admin account. Please try again.';
            }
        }
    }


    // ----------------------------------------------------------
    // ACTION 2: TOGGLE ACTIVE STATUS
    // Enables a disabled account or disables an active one.
    // Super admins cannot disable their own account.
    // ----------------------------------------------------------
    elseif ($action === 'toggle') {

        $toggleId = intval($_POST['toggle_id'] ?? 0);

        if ($toggleId < 1) {
            $errorMessage = 'Invalid admin account.';

        } elseif ($toggleId === intval($_SESSION['admin_id'])) {
            // Prevent the logged-in super admin from disabling themselves
            $errorMessage = 'You cannot disable your own account.';

        } else {
            try {
                // Flip the is_active value: 1 becomes 0, 0 becomes 1
                $stmtToggle = $pdo->prepare("
                    UPDATE admins
                    SET is_active = IF(is_active = 1, 0, 1)
                    WHERE id = ?
                ");
                $stmtToggle->execute([$toggleId]);

                $successMessage = 'Admin account status updated successfully.';

            } catch (PDOException $e) {
                $errorMessage = 'Could not update account status. Please try again.';
            }
        }
    }
}


// ============================================================
// FETCH ALL ADMIN ACCOUNTS
// Joined with universities table to show location names.
// ============================================================
$admins = [];
try {
    $stmt   = $pdo->query("
        SELECT
            a.id,
            a.username,
            a.full_name,
            a.role,
            a.is_active,
            a.created_at,
            a.last_login,
            u.name AS university_name
        FROM admins a
        LEFT JOIN universities u ON a.university_id = u.id
        ORDER BY a.created_at DESC
    ");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    $admins = [];
}


// ============================================================
// FETCH UNIVERSITIES FOR THE CREATE FORM DROPDOWN
// ============================================================
$universities = [];
try {
    $stmt         = $pdo->query("SELECT id, name FROM universities ORDER BY name ASC");
    $universities = $stmt->fetchAll();
} catch (PDOException $e) {
    $universities = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins | Love Sunday 2026</title>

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

    <div class="admin-nav__brand">
        <span class="admin-nav__brand-dot" aria-hidden="true"></span>
        Love Sunday — Admin
    </div>

    <div class="admin-nav__user">
        <span style="font-size:0.78rem;color:var(--gold);">Super Admin</span>
        <span><?php echo htmlspecialchars($_SESSION['admin_full_name']); ?></span>

        <a href="dashboard.php" style="font-size:0.8rem;color:var(--gray-dark);font-weight:500;">
            &larr; Dashboard
        </a>

        <a href="logout.php" class="admin-nav__logout" aria-label="Log out">
            Log Out
        </a>
    </div>

</nav>


<!-- ============================================================
     MAIN CONTENT
============================================================ -->
<main class="admin-main" role="main">

    <!-- Page title -->
    <h1 class="admin-title">Manage Admins</h1>
    <p class="admin-subtitle">Create and manage admin accounts for the Love Sunday dashboard.</p>


    <!-- ============================================
         FEEDBACK MESSAGES
    ============================================ -->
    <?php if (!empty($successMessage)): ?>
        <div class="alert alert--success" role="alert" aria-live="polite" style="margin-bottom:24px;">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert--error" role="alert" aria-live="assertive" style="margin-bottom:24px;">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>


    <!-- ============================================
         TWO COLUMN LAYOUT
         Left:  Create new admin form
         Right: Existing admins table
    ============================================ -->
    <div style="display:grid;grid-template-columns:380px 1fr;gap:32px;align-items:start;">


        <!-- ==========================================
             LEFT: CREATE NEW ADMIN FORM
        ========================================== -->
        <div style="background:var(--white);border:1px solid var(--gray-light);border-radius:var(--radius-lg);overflow:hidden;position:sticky;top:84px;">

            <!-- Card header -->
            <div style="background:var(--red-deep);padding:18px 24px;">
                <h2 style="margin:0;font-family:var(--font-display);font-size:1.2rem;font-weight:600;color:var(--white);">
                    Create New Admin
                </h2>
            </div>

            <!-- Form body -->
            <div style="padding:28px 24px;">

                <form method="POST" action="manage_admins.php" novalidate aria-label="Create new admin form">

                    <!-- Hidden action field — tells PHP which action to run -->
                    <input type="hidden" name="action" value="create">

                    <!-- Full Name -->
                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="new_full_name">
                            Full Name <span aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="new_full_name"
                            name="new_full_name"
                            class="form-input"
                            placeholder="e.g. Mwape Banda"
                            required
                            aria-required="true"
                        >
                    </div>

                    <!-- Username -->
                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="new_username">
                            Username <span aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="new_username"
                            name="new_username"
                            class="form-input"
                            placeholder="e.g. mwape.banda"
                            required
                            aria-required="true"
                            autocomplete="off"
                        >
                    </div>

                    <!-- Password -->
                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="new_password">
                            Password <span aria-hidden="true">*</span>
                        </label>
                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            class="form-input"
                            placeholder="Min. 8 characters"
                            required
                            aria-required="true"
                            autocomplete="new-password"
                        >
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="new_password2">
                            Confirm Password <span aria-hidden="true">*</span>
                        </label>
                        <input
                            type="password"
                            id="new_password2"
                            name="new_password2"
                            class="form-input"
                            placeholder="Repeat password"
                            required
                            aria-required="true"
                            autocomplete="new-password"
                        >
                    </div>

                    <!-- Role -->
                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="new_role">
                            Role <span aria-hidden="true">*</span>
                        </label>
                        <div class="form-select-wrapper">
                            <select
                                id="new_role"
                                name="new_role"
                                class="form-select"
                                required
                                aria-required="true"
                                onchange="toggleUniversityField(this.value)"
                            >
                                <option value="location">Location Admin</option>
                                <option value="super">Super Admin</option>
                            </select>
                        </div>
                        <!-- Role description -->
                        <p style="font-size:0.75rem;color:var(--gray-mid);margin-top:6px;line-height:1.5;">
                            <strong>Location Admin:</strong> sees only one university.<br>
                            <strong>Super Admin:</strong> sees and manages everything.
                        </p>
                    </div>

                    <!-- University assignment (shown for location admins only) -->
                    <div class="form-group" id="universityField" style="margin-bottom:24px;">
                        <label class="form-label" for="new_university">
                            Assigned University <span aria-hidden="true">*</span>
                        </label>
                        <div class="form-select-wrapper">
                            <select
                                id="new_university"
                                name="new_university"
                                class="form-select"
                                aria-required="true"
                            >
                                <option value="0" disabled selected>Select a university</option>
                                <?php foreach ($universities as $uni): ?>
                                    <option value="<?php echo $uni['id']; ?>">
                                        <?php echo htmlspecialchars($uni['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Submit button -->
                    <button type="submit" class="btn btn--primary" style="width:100%;height:48px;font-size:0.85rem;" aria-label="Create admin account">
                        Create Admin Account
                    </button>

                </form>
            </div>
        </div>
        <!-- END create form -->


        <!-- ==========================================
             RIGHT: EXISTING ADMINS TABLE
        ========================================== -->
        <div>
            <h2 style="font-family:var(--font-display);font-size:1.3rem;font-weight:600;color:var(--black);margin-bottom:16px;">
                Existing Admin Accounts
                <span style="font-family:var(--font-body);font-size:0.85rem;font-weight:400;color:var(--gray-mid);margin-left:8px;">
                    (<?php echo count($admins); ?> total)
                </span>
            </h2>

            <div class="admin-table-wrapper">

                <?php if (empty($admins)): ?>
                    <div style="text-align:center;padding:40px;color:var(--gray-mid);">
                        No admin accounts found.
                    </div>

                <?php else: ?>

                    <table class="admin-table" aria-label="Admin accounts">
                        <thead>
                            <tr>
                                <th scope="col">Full Name</th>
                                <th scope="col">Username</th>
                                <th scope="col">Role</th>
                                <th scope="col">Assigned To</th>
                                <th scope="col">Last Login</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $adm): ?>
                            <tr>

                                <!-- Full name -->
                                <td>
                                    <strong style="color:var(--black);">
                                        <?php echo htmlspecialchars($adm['full_name']); ?>
                                    </strong>
                                    <!-- Mark currently logged-in admin -->
                                    <?php if ($adm['id'] == $_SESSION['admin_id']): ?>
                                        <span style="font-size:0.68rem;background:var(--gold-light);color:var(--gold-dark);padding:2px 8px;border-radius:100px;margin-left:6px;font-weight:600;">
                                            You
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Username -->
                                <td style="font-size:0.85rem;color:var(--gray-mid);">
                                    <?php echo htmlspecialchars($adm['username']); ?>
                                </td>

                                <!-- Role badge -->
                                <td>
                                    <?php if ($adm['role'] === 'super'): ?>
                                        <span class="badge" style="background:var(--gold-light);color:var(--gold-dark);">
                                            Super
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background:var(--red-light);color:var(--red-deep);">
                                            Location
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Assigned university (location admins only) -->
                                <td style="font-size:0.82rem;">
                                    <?php echo $adm['university_name']
                                        ? htmlspecialchars($adm['university_name'])
                                        : '<span style="color:var(--gray-mid);">All</span>';
                                    ?>
                                </td>

                                <!-- Last login -->
                                <td style="font-size:0.78rem;color:var(--gray-mid);white-space:nowrap;">
                                    <?php if ($adm['last_login']): ?>
                                        <?php
                                            $lastLogin = new DateTime($adm['last_login']);
                                            echo htmlspecialchars($lastLogin->format('d M Y, h:i A'));
                                        ?>
                                    <?php else: ?>
                                        <span style="color:var(--gray-light);">Never</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Active/Inactive status badge -->
                                <td>
                                    <?php if ($adm['is_active']): ?>
                                        <span class="badge" style="background:#EDF7EE;color:#2E7D32;">
                                            Active
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background:var(--gray-bg);color:var(--gray-mid);">
                                            Disabled
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Enable/Disable toggle button -->
                                <td>
                                    <?php
                                    // Don't show toggle for the currently logged-in admin
                                    // Can't disable yourself
                                    if ($adm['id'] != $_SESSION['admin_id']):
                                    ?>
                                        <form
                                            method="POST"
                                            action="manage_admins.php"
                                            onsubmit="return confirmToggle('<?php echo htmlspecialchars(addslashes($adm['full_name'])); ?>', <?php echo $adm['is_active'] ? 'true' : 'false'; ?>)"
                                            style="display:inline;"
                                        >
                                            <input type="hidden" name="action"    value="toggle">
                                            <input type="hidden" name="toggle_id" value="<?php echo $adm['id']; ?>">

                                            <button
                                                type="submit"
                                                class="btn <?php echo $adm['is_active'] ? 'btn--danger' : 'btn--outline'; ?>"
                                                aria-label="<?php echo $adm['is_active'] ? 'Disable' : 'Enable'; ?> account for <?php echo htmlspecialchars($adm['full_name']); ?>"
                                            >
                                                <?php echo $adm['is_active'] ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <!-- Greyed out placeholder for own account row -->
                                        <span style="font-size:0.78rem;color:var(--gray-light);">—</span>
                                    <?php endif; ?>
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <?php endif; ?>

            </div>
            <!-- END table wrapper -->

        </div>
        <!-- END right column -->

    </div>
    <!-- END two column layout -->

</main>


<!-- ============================================================
     INLINE JAVASCRIPT
     1. Toggle university field based on selected role
     2. Confirm dialog before enabling/disabling an account
============================================================ -->
<script>

    // -- Show/hide university dropdown based on selected role --
    // Location admins need a university; super admins do not
    function toggleUniversityField(role) {
        const field = document.getElementById('universityField');
        if (field) {
            field.style.display = role === 'location' ? 'flex' : 'none';
        }
    }

    // -- Run on page load to set the correct initial state --
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('new_role');
        if (roleSelect) {
            toggleUniversityField(roleSelect.value);
        }
    });


    // -- Confirm before enabling or disabling an account --
    function confirmToggle(name, isCurrentlyActive) {
        const action = isCurrentlyActive ? 'disable' : 'enable';
        return window.confirm(
            'Are you sure you want to ' + action + ' the account for "' + name + '"?'
        );
    }

</script>

</body>
</html>
