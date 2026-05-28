<?php
// ============================================================
// Love Sunday Registration System
// File: index.php
// Description: Main landing page. Displays:
//              - Navbar
//              - Hero section (quote)
//              - About section
//              - Event details + flyer + countdown
//              - Registration form (or closed message)
//              - Footer
//
//              Also checks if registration is still open
//              by comparing current time to the event's
//              cutoff_datetime from the database.
// ============================================================

// -- Connect to the database --
require_once 'config/db.php';

// ============================================================
// FETCH EVENT DETAILS FROM DATABASE
// We pull the event info so dates/times are always
// in sync with whatever is stored in the DB.
// ============================================================
$event = null;
try {
    $stmt  = $pdo->query("SELECT * FROM events WHERE id = 1 LIMIT 1");
    $event = $stmt->fetch();
} catch (PDOException $e) {
    // If event can't be fetched, the page still loads
    // but some details will show fallback text
    $event = null;
}

// ============================================================
// CHECK IF REGISTRATION IS OPEN
// Compare current server time to cutoff_datetime.
// If past cutoff, the form is replaced with a closed notice.
// ============================================================
$registrationOpen = false;

if ($event) {
    $now      = new DateTime(); // Current date/time
    $cutoff   = new DateTime($event['cutoff_datetime']);
    $registrationOpen = ($now < $cutoff); // true if still before cutoff
}

// ============================================================
// FETCH ALL UNIVERSITIES FOR THE DROPDOWN
// Sorted alphabetically for easy selection
// ============================================================
$universities = [];
try {
    $stmt         = $pdo->query("SELECT id, name FROM universities ORDER BY name ASC");
    $universities = $stmt->fetchAll();
} catch (PDOException $e) {
    $universities = [];
}

// -- Format the event date for display --
// e.g. "Saturday, 16 May 2026"
$eventDateFormatted = '';
if ($event) {
    $dateObj            = new DateTime($event['event_date']);
    $eventDateFormatted = $dateObj->format('l, j F Y');
}

// -- Format pickup time for display --
// e.g. "06:00 AM"
$pickupTimeFormatted = '';
if ($event) {
    $timeObj             = new DateTime($event['pickup_time']);
    $pickupTimeFormatted = $timeObj->format('h:i A');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Love Sunday 2026 - Join us for a powerful day of worship, love, and community hosted by Pastor Daniel Kaira and Pastor Mavis Kaira at The Household of Faith Church, Lusaka.">

    <title>Love Sunday 2026 | The Household of Faith Church</title>

    <!-- Google Fonts — loaded here so CSS can reference them -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Main stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- ============================================================
     NAVBAR
     Fixed to top. Transparent over hero, white after scroll.
     Links jump to page sections via anchor IDs.
============================================================ -->
<nav class="navbar" id="navbar" role="navigation" aria-label="Main navigation">
    <div class="container">
        <div class="navbar__inner">

            <!-- Logo -->
            <a href="" class="navbar__logo" aria-label="The Household of Faith Church - Home">
                <!-- Replace src with your actual church logo file path -->
                <img src="LOVE SUNDAY LOGO.png"
                    alt="HOF Logo"
                    loading="lazy">
                <span class="navbar__logo-text">The Household of Faith Church</span>
            </a>

            <!-- Desktop navigation links -->
            <ul class="navbar__links" id="navLinks" role="list">
                <li><a href="#about" class="navbar__link">About</a></li>
                <li><a href="#event-details" class="navbar__link">Event Details</a></li>
                <li><a href="#register" class="navbar__link">Register</a></li>
                <li>
                    <a href="#register" class="navbar__link navbar__cta" aria-label="Register for Love Sunday">
                        Register Now
                    </a>
                </li>
            </ul>

            <!-- Mobile menu toggle button -->
            <button
                class="navbar__toggle"
                id="navToggle"
                aria-label="Toggle mobile menu"
                aria-expanded="false"
                aria-controls="navLinks"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>

        </div>
    </div>
</nav>
<!-- END NAVBAR -->


<!-- ============================================================
     HERO SECTION
     Full screen. Dark red background with gold accents.
     Contains the opening quote and CTA button.
============================================================ -->
<section class="hero" id="home" aria-label="Welcome to Love Sunday 2026">

    <div class="hero__content">

        <!-- Small label above quote -->
        <p class="hero__eyebrow" aria-hidden="true">
            LOVE SUNDAY 2026
        </p>

        <!-- Main quote — placeholder text, update as needed -->
        <h1 class="hero__quote">
            Family
            <span class="hero__quote--accent">Matters</span>
        </h1>

        <!-- Subtitle -->
        <p class="hero__subtitle">
            Come as you are. Leave transformed.
            Join us for a powerful day of love, worship, and community.
        </p>

        <!-- CTA — jumps to registration section -->
        <a href="#register" class="hero__btn" aria-label="Jump to registration form">
            Register for Free
            <!-- Arrow SVG icon -->
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>

    </div>

    <!-- Scroll down indicator -->
    <div class="hero__scroll" aria-hidden="true">
        <span>Scroll</span>
        <!-- Down arrow SVG -->
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </div>

</section>
<!-- END HERO -->


<!-- ============================================================
     ABOUT SECTION
     Two columns: text + church info card.
============================================================ -->
<section class="about section" id="about" aria-label="About Love Sunday">
    <div class="container">

        <!-- Section header -->
        <div class="section-header animate-on-scroll">
            <span class="section-header__label">About the Event</span>
            <h2 class="section-header__title">What is <span>Love Sunday</span>?</h2>
            <hr class="section-header__divider" aria-hidden="true">
        </div>

        <div class="about__grid">

            <!-- Left: text content -->
            <div class="about__text animate-on-scroll">
                <p>
                    Love Sunday is an annual celebration of faith, family, and community
                    hosted by The Household of Faith Church. It is a day set apart for
                    people from all walks of life to come together — to worship, to connect,
                    and to be reminded that love is at the centre of everything we do.
                </p>
                <p>
                    Whether you have been part of our church family for years or this is
                    your very first time, Love Sunday is designed to welcome you with open
                    arms. Come ready to be inspired, uplifted, and sent back into the world
                    with renewed purpose.
                </p>
                <p>
                    Entry is completely <strong>free</strong>. Transport from all major
                    universities in Lusaka will be available, departing at
                    <strong><?php echo htmlspecialchars($pickupTimeFormatted ?: '06:00 AM'); ?></strong>.
                </p>

                <!-- Hosts block -->
                <div class="about__hosts">
                    <p class="about__hosts-label">Your Hosts</p>

                    <!-- Host 1 -->
                    <div class="about__host animate-on-scroll">
                        <div class="about__host-avatar" aria-hidden="true">DK</div>
                        <div>
                            <p class="about__host-name">Pastor Daniel Musonda Kaira</p>
                            <p class="about__host-title">Senior Pastor, The Household of Faith Church</p>
                        </div>
                    </div>

                    <!-- Host 2 -->
                    <div class="about__host animate-on-scroll">
                        <div class="about__host-avatar" aria-hidden="true">MK</div>
                        <div>
                            <p class="about__host-name">Pastor Mavis Kaira</p>
                            <p class="about__host-title">Co-Host, The Household of Faith Church</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: church branding card -->
            <div class="about__card animate-on-scroll">
                <!-- Replace src with actual logo -->
                <!-- <img src="assets/logo.png" alt="Household of Faith Church" class="about__church-logo"> -->

                <!-- Placeholder logo circle if no image yet -->
                <div style="width:80px;height:80px;border-radius:50%;background:var(--red-light);border:2px solid var(--gold);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-family:var(--font-display);font-size:1.5rem;font-weight:600;color:var(--red-deep);" aria-hidden="true">
                    HOF
                </div>

                <h3 class="about__church-name">The Household of Faith Church</h3>
                <p class="about__church-desc">
                    A community of believers committed to faith, family, and purposeful living.
                    We exist to raise a generation that knows who they are in Christ and walks
                    in the fullness of that identity.
                </p>

                <!-- Social / Live Stream notice -->
                <div style="margin-top:28px;padding-top:24px;border-top:1px solid var(--gray-light);">
                    <p style="font-size:0.75rem;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:var(--gold);margin-bottom:10px;">
                        Follow &amp; Watch Live
                    </p>
                    <p style="font-size:0.85rem;color:var(--gray-mid);">
                        Available on Facebook &amp; YouTube<br>
                        <strong style="color:var(--black);">@The Household of Faith Church</strong>
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>
<!-- END ABOUT -->


<!-- ============================================================
     EVENT DETAILS SECTION
     Left: info cards (date, venue, time, pickup, charges)
     Right: flyer image
     Below: countdown timer
============================================================ -->
<section class="event-details section section--alt" id="event-details" aria-label="Event Details">
    <div class="container">

        <!-- Section header -->
        <div class="section-header animate-on-scroll">
            <span class="section-header__label">Mark Your Calendar</span>
            <h2 class="section-header__title">Event <span>Details</span></h2>
            <hr class="section-header__divider" aria-hidden="true">
        </div>

        <div class="event-details__grid">

            <!-- Left: info cards -->
            <div>

                <!-- Date card -->
                <div class="event-info-card animate-on-scroll">
                    <div class="event-info-card__icon" aria-hidden="true">
                        <!-- Calendar SVG icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div>
                        <p class="event-info-card__label">Date</p>
                        <p class="event-info-card__value">
                            <?php echo htmlspecialchars($eventDateFormatted ?: 'Saturday, 16 May 2026'); ?>
                        </p>
                    </div>
                </div>

                <!-- Venue card -->
                <div class="event-info-card animate-on-scroll">
                    <div class="event-info-card__icon" aria-hidden="true">
                        <!-- Location pin SVG icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </div>
                    <div>
                        <p class="event-info-card__label">Venue</p>
                        <p class="event-info-card__value">
                            <?php echo htmlspecialchars($event['venue'] ?? 'Blessing Center'); ?>
                        </p>
                        <p class="event-info-card__sub">
                            <?php echo htmlspecialchars($event['venue_address'] ?? 'Corner of Vubu Road & Lumumba Road, Emmasdale, Lusaka'); ?>
                        </p>
                    </div>
                </div>

                <!-- Time card -->
                <div class="event-info-card animate-on-scroll">
                    <div class="event-info-card__icon" aria-hidden="true">
                        <!-- Clock SVG icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div>
                        <p class="event-info-card__label">Event Time</p>
                        <p class="event-info-card__value">08:00 HRS — 16:00 HRS</p>
                        <p class="event-info-card__sub">Doors open at 08:00 AM</p>
                    </div>
                </div>

                <!-- Pickup time card -->
                <div class="event-info-card animate-on-scroll">
                    <div class="event-info-card__icon" aria-hidden="true">
                        <!-- Bus/transport SVG icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="3" width="15" height="13"></rect>
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                            <circle cx="5.5" cy="18.5" r="2.5"></circle>
                            <circle cx="18.5" cy="18.5" r="2.5"></circle>
                        </svg>
                    </div>
                    <div>
                        <p class="event-info-card__label">University Pickup Time</p>
                        <p class="event-info-card__value">
                            <?php echo htmlspecialchars($pickupTimeFormatted ?: '06:00 AM'); ?>
                        </p>
                        <p class="event-info-card__sub">All Lusaka university pickup points</p>
                    </div>
                </div>

                <!-- Charges card -->
                <div class="event-info-card animate-on-scroll">
                    <div class="event-info-card__icon" aria-hidden="true">
                        <!-- Tag/price SVG icon -->
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            <line x1="7" y1="7" x2="7.01" y2="7"></line>
                        </svg>
                    </div>
                    <div>
                        <p class="event-info-card__label">Entry Charges</p>
                        <p class="event-info-card__value">Completely Free</p>
                        <span class="badge--free">FREE! FREE! FREE!</span>
                    </div>
                </div>

            </div>
            <!-- END left info cards -->

            <!-- Right: flyer image -->
            <div class="event-flyer animate-on-scroll">
                <!--
                    Place the flyer image in your assets/ folder.
                    The image was shared during planning — save it as:
                    assets/flyer.png
                    and it will display here automatically.
                -->
                <img src="Assets/LS_2026_1.png"
                    alt="Love Sunday 2026 official event flyer — Saturday 16 May, Blessing Center, Lusaka"
                    loading="lazy">
            </div>

        </div>
        <!-- END event-details__grid -->

        <!-- ============================================================
             COUNTDOWN TIMER
             The numbers are updated every second by main.js.
             The IDs here must match exactly what main.js looks for.
        ============================================================ -->
        <div class="countdown">
            <p class="countdown__label">Time Remaining Until Love Sunday</p>

            <!-- Countdown grid (shown while event is upcoming) -->
            <div class="countdown__grid" id="countdown-wrapper" role="timer" aria-live="polite" aria-label="Countdown to Love Sunday 2026">

                <!-- Days -->
                <div class="countdown__unit">
                    <span class="countdown__number" id="countdown-days">00</span>
                    <span class="countdown__text">Days</span>
                </div>

                <!-- Separator -->
                <span class="countdown__separator" aria-hidden="true">:</span>

                <!-- Hours -->
                <div class="countdown__unit">
                    <span class="countdown__number" id="countdown-hours">00</span>
                    <span class="countdown__text">Hours</span>
                </div>

                <!-- Separator -->
                <span class="countdown__separator" aria-hidden="true">:</span>

                <!-- Minutes -->
                <div class="countdown__unit">
                    <span class="countdown__number" id="countdown-mins">00</span>
                    <span class="countdown__text">Minutes</span>
                </div>

                <!-- Separator -->
                <span class="countdown__separator" aria-hidden="true">:</span>

                <!-- Seconds -->
                <div class="countdown__unit">
                    <span class="countdown__number" id="countdown-secs">00</span>
                    <span class="countdown__text">Seconds</span>
                </div>

            </div>

            <!-- Shown by main.js after the event date has passed -->
            <p class="countdown__ended" id="countdown-ended" style="display:none;">
                Love Sunday 2026 has taken place. See you next year!
            </p>

        </div>
        <!-- END countdown -->

    </div>
</section>
<!-- END EVENT DETAILS -->


<!-- ============================================================
     REGISTRATION SECTION
     Shows the form if registration is open.
     Shows a closed notice if past the cutoff time.
============================================================ -->
<section class="registration section" id="register" aria-label="Event Registration">
    <div class="container">

        <!-- Section header -->
        <div class="section-header animate-on-scroll">
            <span class="section-header__label">Secure Your Spot</span>
            <h2 class="section-header__title">
                <?php if ($registrationOpen): ?>
                    <span>Register</span> for Love Sunday
                <?php else: ?>
                    Registration <span>Closed</span>
                <?php endif; ?>
            </h2>
            <hr class="section-header__divider" aria-hidden="true">
        </div>

        <div class="registration__wrapper">
            <div class="registration__card animate-on-scroll">

                <?php if ($registrationOpen): ?>
                <!-- ============================================
                     REGISTRATION OPEN: Show the form
                ============================================ -->

                    <!-- Pickup notice banner -->
                    <div class="registration__notice" role="note">
                        <!-- Info SVG icon -->
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span>
                            Transport departs from your selected university at
                            <strong><?php echo htmlspecialchars($pickupTimeFormatted ?: '06:00 AM'); ?></strong>
                            on <strong><?php echo htmlspecialchars($eventDateFormatted ?: 'Saturday, 16 May 2026'); ?></strong>.
                            Registration closes at
                            <strong>5:00 PM on <?php echo date('j F Y', strtotime($event['cutoff_datetime'] ?? 'yesterday')); ?></strong>.
                        </span>
                    </div>

                    <!-- General form alert (shown by JS on error/success) -->
                    <div id="formAlert" class="alert" style="display:none;" role="alert" aria-live="assertive"></div>

                    <!-- ==========================================
                         THE REGISTRATION FORM
                         action="submit.php" handles the POST.
                         JS intercepts it and submits via AJAX.
                    ========================================== -->
                    <form
                        id="registrationForm"
                        method="POST"
                        action="submit.php"
                        novalidate
                        aria-label="Love Sunday registration form"
                    >
                        <!-- Hidden field: send the event ID automatically -->
                        <input type="hidden" name="event_id" value="<?php echo $event['id'] ?? 1; ?>">

                        <div class="form-grid">

                            <!-- Full Name — spans full width -->
                            <div class="form-group form-group--full">
                                <label class="form-label" for="full_name">
                                    Full Name <span aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    class="form-input"
                                    placeholder="e.g. Chanda Mutale"
                                    autocomplete="name"
                                    required
                                    aria-required="true"
                                    aria-describedby="full_name_error"
                                >
                                <span class="form-error" id="full_name_error" role="alert"></span>
                            </div>

                            <!-- Email -->
                            <div class="form-group">
                                <label class="form-label" for="email">
                                    Email Address <span aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-input"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    required
                                    aria-required="true"
                                    aria-describedby="email_error"
                                >
                                <span class="form-error" id="email_error" role="alert"></span>
                            </div>

                            <!-- Phone -->
                            <div class="form-group">
                                <label class="form-label" for="phone">
                                    Phone Number <span aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    class="form-input"
                                    placeholder="e.g. 0977 000 000"
                                    autocomplete="tel"
                                    required
                                    aria-required="true"
                                    aria-describedby="phone_error"
                                >
                                <span class="form-error" id="phone_error" role="alert"></span>
                            </div>

                            <!-- Age -->
                            <div class="form-group">
                                <label class="form-label" for="age">
                                    Age <span aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="number"
                                    id="age"
                                    name="age"
                                    class="form-input"
                                    placeholder="e.g. 21"
                                    min="1"
                                    max="120"
                                    required
                                    aria-required="true"
                                    aria-describedby="age_error"
                                >
                                <span class="form-error" id="age_error" role="alert"></span>
                            </div>

                            <!-- Gender — custom radio button cards -->
                            <div class="form-group form-group--full">
                                <label class="form-label" id="gender-label">
                                    Gender <span aria-hidden="true">*</span>
                                </label>
                                <div
                                    class="gender-group"
                                    role="radiogroup"
                                    aria-labelledby="gender-label"
                                    aria-describedby="gender_error"
                                >
                                    <!-- Male -->
                                    <label class="gender-option">
                                        <input
                                            type="radio"
                                            name="gender"
                                            id="gender_male"
                                            value="Male"
                                            required
                                        >
                                        <span class="gender-option__label">
                                            <!-- Male icon -->
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="10" cy="14" r="5"></circle>
                                                <line x1="19" y1="5" x2="14.14" y2="9.86"></line>
                                                <polyline points="19 5 19 10 14 10"></polyline>
                                            </svg>
                                            Male
                                        </span>
                                    </label>

                                    <!-- Female -->
                                    <label class="gender-option">
                                        <input
                                            type="radio"
                                            name="gender"
                                            id="gender_female"
                                            value="Female"
                                        >
                                        <span class="gender-option__label">
                                            <!-- Female icon -->
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="12" cy="8" r="5"></circle>
                                                <line x1="12" y1="13" x2="12" y2="21"></line>
                                                <line x1="9" y1="18" x2="15" y2="18"></line>
                                            </svg>
                                            Female
                                        </span>
                                    </label>
                                </div>
                                <span class="form-error" id="gender_error" role="alert"></span>
                            </div>

                            <!-- Pickup Location dropdown — spans full width -->
                            <div class="form-group form-group--full">
                                <label class="form-label" for="university_id">
                                    Pickup Location (University) <span aria-hidden="true">*</span>
                                </label>
                                <div class="form-select-wrapper">
                                    <select
                                        id="university_id"
                                        name="university_id"
                                        class="form-select"
                                        required
                                        aria-required="true"
                                        aria-describedby="university_id_error"
                                    >
                                        <option value="" disabled selected>Select your university pickup point</option>
                                        <?php
                                        // Loop through universities from the database
                                        // and generate an <option> for each one
                                        foreach ($universities as $uni):
                                        ?>
                                            <option value="<?php echo htmlspecialchars($uni['id']); ?>">
                                                <?php echo htmlspecialchars($uni['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <span class="form-error" id="university_id_error" role="alert"></span>
                            </div>

                        </div>
                        <!-- END form-grid -->

                        <!-- Submit button -->
                        <button
                            type="submit"
                            class="form-submit"
                            id="submitBtn"
                            aria-label="Submit registration form"
                        >
                            <span id="submitBtnText">Register Now</span>
                            <!-- Arrow icon -->
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>

                    </form>
                    <!-- END form -->

                    <!-- ==========================================
                         SUCCESS MESSAGE
                         Hidden by default. Shown by JS after
                         a successful form submission.
                    ========================================== -->
                    <div class="form-success" id="formSuccess" role="status" aria-live="polite">
                        <div class="form-success__icon" aria-hidden="true">
                            <!-- Checkmark SVG -->
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <h3>You're Registered!</h3>
                        <p id="successMessage">
                            Thank you for registering. A confirmation has been sent to your email.
                        </p>
                        <p style="margin-top:12px;font-size:0.85rem;color:var(--gray-mid);">
                            Please be at your pickup point by
                            <strong><?php echo htmlspecialchars($pickupTimeFormatted ?: '06:00 AM'); ?></strong>
                            on <?php echo htmlspecialchars($eventDateFormatted ?: 'Saturday, 16 May 2026'); ?>.
                        </p>
                    </div>

                <?php else: ?>
                <!-- ============================================
                     REGISTRATION CLOSED: Show closed notice
                ============================================ -->
                    <div class="registration__closed" role="status">
                        <div class="registration__closed-icon" aria-hidden="true">
                            <!-- Lock SVG -->
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <h3>Registration is Now Closed</h3>
                        <p>
                            Thank you for your interest in Love Sunday 2026.
                            Registration closed at 5:00 PM on
                            <?php echo date('j F Y', strtotime($event['cutoff_datetime'] ?? 'yesterday')); ?>.
                        </p>
                        <p style="margin-top:12px;">
                            Follow us on Facebook and TikTok for live stream details.
                        </p>
                    </div>

                <?php endif; ?>

            </div>
            <!-- END registration__card -->
        </div>

    </div>
</section>
<!-- END REGISTRATION -->


<!-- ============================================================
     FOOTER
============================================================ -->
<footer class="footer" role="contentinfo" aria-label="Site footer">
    <div class="container">

        <div class="footer__grid">

            <!-- Column 1: Church branding -->
            <div class="footer__brand">
                <h2 class="footer__church-name">The Household of Faith Church</h2>
                <p class="footer__tagline">
                    A community committed to faith, family, and purposeful living in Lusaka, Zambia.
                </p>

                <!-- Social media links -->
                <div class="footer__social" aria-label="Social media links">

                    <!-- Facebook -->
                    <a
                        href="https://www.facebook.com/TheHouseholdOfFaithChurch"
                        class="footer__social-link"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="The Household of Faith Church on Facebook"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>
                        </svg>
                    </a>

                    <!-- TikTok -->
                    <a
                        href="https://www.tiktok.com/@thehouseholdoffaith"
                        class="footer__social-link"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="The Household of Faith Church on TikTok"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.32 6.32 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V9.01a8.16 8.16 0 0 0 4.77 1.52V7.07a4.85 4.85 0 0 1-1-.38z"></path>
                        </svg>
                    </a>

                </div>
            </div>

            <!-- Column 2: Quick links -->
            <div>
                <h3 class="footer__col-title">Quick Links</h3>
                <ul class="footer__col-links" role="list">
                    <li><a href="#home" class="footer__col-link">Home</a></li>
                    <li><a href="#about" class="footer__col-link">About</a></li>
                    <li><a href="#event-details" class="footer__col-link">Event Details</a></li>
                    <li><a href="#register" class="footer__col-link">Register</a></li>
                </ul>
            </div>

            <!-- Column 3: Event info summary -->
            <div>
                <h3 class="footer__col-title">Event Info</h3>
                <ul class="footer__col-links" role="list">
                    <li>
                        <span class="footer__col-link">
                            <?php echo htmlspecialchars($eventDateFormatted ?: 'Saturday, 16 May 2026'); ?>
                        </span>
                    </li>
                    <li>
                        <span class="footer__col-link">
                            <?php echo htmlspecialchars($event['venue'] ?? 'Blessing Center'); ?>, Lusaka
                        </span>
                    </li>
                    <li>
                        <span class="footer__col-link">
                            08:00 HRS — 16:00 HRS
                        </span>
                    </li>
                    <li>
                        <span class="footer__col-link">
                            Pickup: <?php echo htmlspecialchars($pickupTimeFormatted ?: '06:00 AM'); ?>
                        </span>
                    </li>
                    <li>
                        <span class="footer__col-link" style="color:var(--gold);">
                            Entry: FREE
                        </span>
                    </li>
                </ul>
            </div>

        </div>
        <!-- END footer__grid -->

        <!-- Footer bottom bar -->
        <div class="footer__bottom">
            <a href="/love-sunday/admin/login.php" style="font-size:0.75rem;color:rgba(255,255,255,0.2);transition:var(--transition);">
    Admin
</a>
            <p>
                &copy; <?php echo date('Y'); ?> The Household of Faith Church. All rights reserved.
            </p>

            <!-- Live stream notice -->
            <div class="footer__livestream" aria-label="Live stream information">
                <span class="footer__live-dot" aria-hidden="true"></span>
                <span>Live Stream: Facebook &amp; YouTube</span>
            </div>

        </div>

    </div>
</footer>
<!-- END FOOTER -->


<!-- ============================================================
     JAVASCRIPT
     Loaded at the bottom so the HTML is ready before scripts run
============================================================ -->
<script src="js/main.js"></script>

</body>
</html>
