// ============================================================
// Love Sunday Registration System
// File: js/main.js
// Description: All frontend JavaScript for the landing page.
//              Handles:
//              - Navbar scroll behaviour
//              - Mobile menu toggle
//              - Countdown timer
//              - Scroll animations
//              - Registration form validation
//              - Form submission via AJAX
// ============================================================


// ============================================================
// 1. RUN EVERYTHING AFTER THE DOM IS FULLY LOADED
// ============================================================
document.addEventListener('DOMContentLoaded', function () {

    initNavbar();
    initMobileMenu();
    initCountdown();
    initScrollAnimations();
    initRegistrationForm();

});


// ============================================================
// 2. NAVBAR — Scroll behaviour
// Adds the 'scrolled' class when user scrolls past 60px.
// This triggers the white background + dark text in CSS.
// ============================================================
function initNavbar() {

    const navbar = document.getElementById('navbar');

    if (!navbar) return; // Safety check — exit if element not found

    window.addEventListener('scroll', function () {

        if (window.scrollY > 60) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }

    });
}


// ============================================================
// 3. MOBILE MENU — Toggle open/close
// Shows and hides the nav links on small screens
// ============================================================
function initMobileMenu() {

    const toggle = document.getElementById('navToggle');
    const links  = document.getElementById('navLinks');

    if (!toggle || !links) return;

    toggle.addEventListener('click', function () {

        // Toggle the 'open' class — CSS handles the display
        links.classList.toggle('open');

        // Accessibility: update aria-expanded for screen readers
        const isOpen = links.classList.contains('open');
        toggle.setAttribute('aria-expanded', isOpen);

    });

    // Close the mobile menu when a nav link is clicked
    // (since all links jump to sections on the same page)
    links.querySelectorAll('.navbar__link').forEach(function (link) {
        link.addEventListener('click', function () {
            links.classList.remove('open');
            toggle.setAttribute('aria-expanded', false);
        });
    });

}


// ============================================================
// 4. COUNTDOWN TIMER
// Counts down to the event date: Saturday, 16 May 2026, 08:00
// Updates every second in real time.
// If the event has passed, shows a friendly message instead.
// ============================================================
function initCountdown() {

    // -- Target date: 16 May 2026 at 08:00:00 local time --
    // Month is 0-indexed in JavaScript: May = 4
   const eventDate = new Date(2026, 5, 1, 8, 0, 0);

    // Get the four display elements
    const daysEl    = document.getElementById('countdown-days');
    const hoursEl   = document.getElementById('countdown-hours');
    const minsEl    = document.getElementById('countdown-mins');
    const secsEl    = document.getElementById('countdown-secs');
    const wrapperEl = document.getElementById('countdown-wrapper');
    const endedEl   = document.getElementById('countdown-ended');

    // If countdown elements don't exist on this page, exit
    if (!daysEl || !hoursEl || !minsEl || !secsEl) return;

    // -- Function to calculate and display the time remaining --
    function updateCountdown() {

        const now       = new Date();
        const remaining = eventDate - now; // Milliseconds remaining

        // If event has passed (remaining is negative or zero)
        if (remaining <= 0) {
            if (wrapperEl) wrapperEl.style.display = 'none';
            if (endedEl)   endedEl.style.display = 'block';
            clearInterval(timer); // Stop the timer
            return;
        }

        // -- Convert milliseconds to days, hours, minutes, seconds --
        const days  = Math.floor(remaining / (1000 * 60 * 60 * 24));
        const hours = Math.floor((remaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const mins  = Math.floor((remaining % (1000 * 60 * 60)) / (1000 * 60));
        const secs  = Math.floor((remaining % (1000 * 60)) / 1000);

        // -- Update the display --
        // padStart(2, '0') ensures single digits show as '01' not '1'
        daysEl.textContent  = String(days).padStart(2, '0');
        hoursEl.textContent = String(hours).padStart(2, '0');
        minsEl.textContent  = String(mins).padStart(2, '0');
        secsEl.textContent  = String(secs).padStart(2, '0');

    }

    // Run once immediately so there's no blank flash on load
    updateCountdown();

    // Then update every 1000ms (1 second)
    const timer = setInterval(updateCountdown, 1000);

}


// ============================================================
// 5. SCROLL ANIMATIONS
// Watches for elements with class 'animate-on-scroll'.
// Adds 'animated' class when they enter the viewport,
// triggering the fadeUp animation defined in CSS.
// Uses IntersectionObserver for performance.
// ============================================================
function initScrollAnimations() {

    const elements = document.querySelectorAll('.animate-on-scroll');

    if (!elements.length) return;

    // IntersectionObserver fires when an element enters/exits the viewport
    const observer = new IntersectionObserver(

        function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    // Element is visible — add animated class
                    entry.target.classList.add('animated');
                    // Stop observing once animated (only animate once)
                    observer.unobserve(entry.target);
                }
            });
        },

        {
            threshold: 0.15, // Trigger when 15% of element is visible
            rootMargin: '0px 0px -40px 0px' // Slight offset from bottom
        }

    );

    // Attach observer to each animatable element
    elements.forEach(function (el) {
        observer.observe(el);
    });

}


// ============================================================
// 6. REGISTRATION FORM VALIDATION & SUBMISSION
// Validates all fields before submitting.
// Submits via AJAX (fetch) so the page doesn't reload.
// Shows success or error messages inline.
// ============================================================
function initRegistrationForm() {

    const form = document.getElementById('registrationForm');

    if (!form) return; // Registration form not on this page

    form.addEventListener('submit', function (e) {
        e.preventDefault(); // Stop the default browser form submission

        // Run validation — if it fails, stop here
        if (!validateForm()) return;

        // If validation passes, submit the form
        submitForm();

    });

    // -- Live validation: clear errors when user starts typing --
    form.querySelectorAll('.form-input, .form-select').forEach(function (input) {
        input.addEventListener('input', function () {
            clearError(this.id);
        });
    });

}


// ============================================================
// 6a. FORM VALIDATION
// Checks each field and shows error messages if invalid.
// Returns true if all fields are valid, false if any fail.
// ============================================================
function validateForm() {

    let isValid = true; // Assume valid until a check fails

    // -- Full Name --
    const fullName = document.getElementById('full_name');
    if (!fullName || fullName.value.trim().length < 3) {
        showError('full_name', 'Please enter your full name (at least 3 characters).');
        isValid = false;
    }

    // -- Email --
    const email = document.getElementById('email');
    if (!email || !isValidEmail(email.value.trim())) {
        showError('email', 'Please enter a valid email address.');
        isValid = false;
    }

    // -- Phone --
    const phone = document.getElementById('phone');
    if (!phone || phone.value.trim().length < 9) {
        showError('phone', 'Please enter a valid phone number.');
        isValid = false;
    }

    // -- Age --
    const age = document.getElementById('age');
    const ageVal = parseInt(age ? age.value : '');
    if (!age || isNaN(ageVal) || ageVal < 1 || ageVal > 120) {
        showError('age', 'Please enter a valid age.');
        isValid = false;
    }

    // -- Gender (radio buttons) --
    const genderSelected = document.querySelector('input[name="gender"]:checked');
    if (!genderSelected) {
        showError('gender', 'Please select your gender.');
        isValid = false;
    }

    // -- Pickup Location --
    const university = document.getElementById('university_id');
    if (!university || university.value === '') {
        showError('university_id', 'Please select your pickup location.');
        isValid = false;
    }

    return isValid;

}


// ============================================================
// 6b. FORM SUBMISSION via AJAX (fetch API)
// Sends form data to submit.php without reloading the page.
// Shows a loading state on the button while waiting.
// ============================================================
function submitForm() {

    const form       = document.getElementById('registrationForm');
    const submitBtn  = document.getElementById('submitBtn');
    const btnText    = document.getElementById('submitBtnText');

    // -- Show loading state on button --
    submitBtn.classList.add('loading');
    if (btnText) btnText.textContent = 'Registering...';

    // -- Collect all form data --
    const formData = new FormData(form);

    // -- Send to submit.php via POST --
    fetch('submit.php', {
        method: 'POST',
        body: formData
    })
    .then(function (response) {
        // Parse the JSON response from submit.php
        return response.json();
    })
    .then(function (data) {

        // Remove loading state
        submitBtn.classList.remove('loading');
        if (btnText) btnText.textContent = 'Register Now';

        if (data.success) {
            // -- Registration successful --
            showSuccessMessage(data.message || 'You have been registered successfully!');
            form.reset(); // Clear the form
        } else {
            // -- Registration failed (e.g. duplicate, DB error) --
            showFormAlert(data.message || 'Something went wrong. Please try again.', 'error');
        }

    })
    .catch(function (error) {
        // Network error or unexpected issue
        submitBtn.classList.remove('loading');
        if (btnText) btnText.textContent = 'Register Now';
        showFormAlert('A network error occurred. Please check your connection and try again.', 'error');
        console.error('Form submission error:', error);
    });

}


// ============================================================
// 7. HELPER FUNCTIONS
// Small reusable utilities used by the form functions above
// ============================================================

/**
 * isValidEmail()
 * Checks if an email address is in a valid format
 * using a standard regular expression.
 * Returns true if valid, false if not.
 */
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}


/**
 * showError()
 * Displays a validation error message under a form field.
 * fieldId: the id of the input element
 * message: the error text to display
 */
function showError(fieldId, message) {
    const errorEl = document.getElementById(fieldId + '_error');
    if (errorEl) {
        errorEl.textContent = message;
        errorEl.classList.add('visible');
    }

    // Also add a red border to the input itself
    const inputEl = document.getElementById(fieldId);
    if (inputEl) {
        inputEl.style.borderColor = 'var(--error)';
    }
}


/**
 * clearError()
 * Removes the validation error message from a field.
 * Called when the user starts typing to fix the field.
 */
function clearError(fieldId) {
    const errorEl = document.getElementById(fieldId + '_error');
    if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.remove('visible');
    }

    // Reset border color
    const inputEl = document.getElementById(fieldId);
    if (inputEl) {
        inputEl.style.borderColor = '';
    }
}


/**
 * showFormAlert()
 * Shows a general alert message above the form submit button.
 * Used for success or error feedback after AJAX submission.
 * type: 'success' or 'error'
 */
function showFormAlert(message, type) {
    const alertEl = document.getElementById('formAlert');
    if (!alertEl) return;

    alertEl.textContent = message;
    alertEl.className   = 'alert alert--' + type;
    alertEl.style.display = 'block';

    // Scroll the alert into view smoothly
    alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });

    // Auto-hide after 6 seconds
    setTimeout(function () {
        alertEl.style.display = 'none';
    }, 6000);
}


/**
 * showSuccessMessage()
 * Hides the form and shows the success confirmation block.
 * Called after a successful registration submission.
 */
function showSuccessMessage(message) {

    const formEl      = document.getElementById('registrationForm');
    const successEl   = document.getElementById('formSuccess');
    const successMsg  = document.getElementById('successMessage');

    if (formEl)     formEl.style.display     = 'none';
    if (successEl)  successEl.classList.add('visible');
    if (successMsg) successMsg.textContent   = message;

    // Scroll to the success message
    if (successEl) {
        successEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

}
