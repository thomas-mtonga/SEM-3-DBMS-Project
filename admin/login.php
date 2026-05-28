<?php
// ============================================================
// Love Sunday Registration System
// File: admin/login.php
// Description: Admin login page.
//              Handles both displaying the login form (GET)
//              and processing the login submission (POST).
//
//              On successful login, stores admin details in
//              a PHP session and redirects to dashboard.php.
//
//              On failure, shows an error message.
// ============================================================

// -- Start the session --
// Sessions allow us to remember who is logged in across pages.
// Must be called before any output (HTML, echo, etc.)
session_start();

// -- If admin is already logged in, redirect to dashboard --
// No need to show the login form again
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// -- Connect to the database --
// Path goes up one level (../) because this file is in /admin/
require_once '../config/db.php';

// ============================================================
// INITIALISE VARIABLES
// ============================================================
$error    = '';   // Error message to display on failed login
$username = '';   // Pre-fill the username field after a failed attempt


// ============================================================
// HANDLE LOGIN FORM SUBMISSION (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // -- Collect and sanitize input --
    $username = trim(htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'));
    $password = $_POST['password'] ?? ''; // Do NOT sanitize password before verification

    // -- Basic validation --
    if (empty($username) || empty($password)) {
        $error = 'Please enter both your username and password.';

    } else {

        // -- Look up the admin by username --
        // Only fetch active accounts (is_active = 1)
        try {
            $stmt = $pdo->prepare("
                SELECT id, username, password, full_name, role, university_id
                FROM admins
                WHERE username = ?
                  AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

        } catch (PDOException $e) {
            $error = 'A system error occurred. Please try again.';
            $admin = null;
        }

        if ($admin) {

            // -- Verify the password against the stored bcrypt hash --
            // password_verify() safely compares the plain text input
            // against the hashed version stored in the database.
            // Never compare passwords with == or ===.
            if (password_verify($password, $admin['password'])) {

                // -- Password is correct — log the admin in --

                // Regenerate session ID to prevent session fixation attacks
                session_regenerate_id(true);

                // Store admin details in the session
                $_SESSION['admin_id']          = $admin['id'];
                $_SESSION['admin_username']    = $admin['username'];
                $_SESSION['admin_full_name']   = $admin['full_name'];
                $_SESSION['admin_role']        = $admin['role'];        // 'super' or 'location'
                $_SESSION['admin_university']  = $admin['university_id']; // null if super admin

                // -- Update last_login timestamp in the database --
                try {
                    $stmtUpdate = $pdo->prepare("
                        UPDATE admins SET last_login = NOW() WHERE id = ?
                    ");
                    $stmtUpdate->execute([$admin['id']]);
                } catch (PDOException $e) {
                    // Non-critical — don't block login if this fails
                }

                // -- Redirect to the dashboard --
                header('Location: dashboard.php');
                exit;

            } else {
                // -- Wrong password --
                $error = 'Incorrect username or password. Please try again.';
            }

        } else {
            // -- No admin found with that username --
            // Use the same generic message as wrong password
            // to avoid revealing whether the username exists
            $error = 'Incorrect username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Love Sunday 2026</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Main stylesheet (one level up) -->
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="admin-body">

<!-- ============================================================
     ADMIN LOGIN PAGE
     Centered card with username and password fields.
     Uses the .admin-login styles from style.css.
============================================================ -->
<main class="admin-login" role="main">

    <div class="admin-login__card">

        <!-- Church branding at top of card -->
        <div style="text-align:center;margin-bottom:28px;">

            <!-- Placeholder logo circle -->
            <div style="
                width:56px;
                height:56px;
                border-radius:50%;
                background:var(--red-light);
                border:2px solid var(--gold);
                display:flex;
                align-items:center;
                justify-content:center;
                margin:0 auto 14px;
                font-family:var(--font-display);
                font-size:1.1rem;
                font-weight:600;
                color:var(--red-deep);
            " aria-hidden="true">HF</div>

            <p style="
                font-size:0.7rem;
                font-weight:600;
                letter-spacing:0.2em;
                text-transform:uppercase;
                color:var(--gold);
                margin:0;
            ">
                The Household of Faith Church
            </p>
        </div>

        <!-- Login card title -->
        <h1 class="admin-login__title">Admin Login</h1>
        <p class="admin-login__subtitle">Sign in to manage Love Sunday registrations</p>

        <!-- ============================================
             ERROR MESSAGE
             Shown when login fails (wrong credentials,
             empty fields, or system error).
        ============================================ -->
        <?php if (!empty($error)): ?>
            <div class="alert alert--error" role="alert" aria-live="assertive">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- ============================================
             LOGIN FORM
             POST to the same page (login.php).
             PHP handles the submission at the top.
        ============================================ -->
        <form
            method="POST"
            action="login.php"
            novalidate
            aria-label="Admin login form"
        >

            <!-- Username field -->
            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label" for="username">
                    Username <span aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-input"
                    placeholder="Enter your username"
                    value="<?php echo htmlspecialchars($username); ?>"
                    autocomplete="username"
                    required
                    aria-required="true"
                    autofocus
                >
            </div>

            <!-- Password field -->
            <div class="form-group" style="margin-bottom:28px;">
                <label class="form-label" for="password">
                    Password <span aria-hidden="true">*</span>
                </label>

                <!-- Wrapper for password + show/hide toggle -->
                <div style="position:relative;">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                        aria-required="true"
                        style="padding-right:48px;"
                    >

                    <!-- Show/hide password toggle button -->
                    <button
                        type="button"
                        id="togglePassword"
                        aria-label="Show or hide password"
                        style="
                            position:absolute;
                            right:14px;
                            top:50%;
                            transform:translateY(-50%);
                            background:none;
                            border:none;
                            cursor:pointer;
                            color:var(--gray-mid);
                            padding:0;
                            display:flex;
                            align-items:center;
                        "
                    >
                        <!-- Eye icon (shown when password is hidden) -->
                        <svg id="eyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>

                        <!-- Eye-off icon (shown when password is visible) -->
                        <svg id="eyeClosed" width="18" height="18" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round"
                            style="display:none;" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Submit button -->
            <button
                type="submit"
                class="form-submit"
                aria-label="Sign in to admin panel"
            >
                Sign In
                <!-- Arrow icon -->
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </button>

        </form>

        <!-- Back to site link -->
        <p style="text-align:center;margin-top:24px;font-size:0.82rem;color:var(--gray-mid);">
            <a href="../index.php" style="color:var(--red-deep);font-weight:500;">
                &larr; Back to Love Sunday site
            </a>
        </p>

    </div>
    <!-- END admin-login__card -->

</main>


<!-- ============================================================
     INLINE JAVASCRIPT
     Only for the show/hide password toggle.
     Kept here (not in main.js) because main.js is for
     the frontend landing page only.
============================================================ -->
<script>
    // -- Show/hide password toggle --
    const toggleBtn  = document.getElementById('togglePassword');
    const passwordEl = document.getElementById('password');
    const eyeOpen    = document.getElementById('eyeOpen');
    const eyeClosed  = document.getElementById('eyeClosed');

    if (toggleBtn && passwordEl) {
        toggleBtn.addEventListener('click', function () {

            // Switch between 'password' and 'text' input types
            const isHidden = passwordEl.type === 'password';

            passwordEl.type = isHidden ? 'text' : 'password';

            // Swap the eye icons
            eyeOpen.style.display   = isHidden ? 'none'  : 'block';
            eyeClosed.style.display = isHidden ? 'block' : 'none';

        });
    }
</script>

</body>
</html>
