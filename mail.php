<?php
ob_start(); // Add this line
// ============================================================
// Love Sunday Registration System
// File: mail.php
// Description: Handles sending the confirmation email to a
//              registrant after successful registration.
//
//              Uses PHP's built-in mail() function which works
//              out of the box with XAMPP when configured with
//              an SMTP server (e.g. Gmail via hMailServer or
//              Mailtrap for testing).
//
//              The email is sent as HTML so it looks polished
//              and matches the Love Sunday brand.
//
//              Called by submit.php:
//              sendConfirmationEmail($email, $name, $university, $event)
// ============================================================


// ============================================================
// MAIL CONFIGURATION
// Update these settings to match your email provider.
//
// FOR TESTING WITH XAMPP (local):
//   Use Mailtrap (https://mailtrap.io) — free fake inbox
//   that catches emails without sending them for real.
//   Or configure hMailServer on Windows with XAMPP.
//
// FOR LIVE/PRODUCTION:
//   Use an SMTP service like Gmail, Brevo, or Mailgun.
//   You may need PHPMailer (see note at bottom of file).
// ============================================================

define('MAIL_FROM_ADDRESS', 'noreply@householdoffaith.org');  // Sender email address
define('MAIL_FROM_NAME',    'Love Sunday 2026');               // Sender display name
define('MAIL_REPLY_TO',     'info@householdoffaith.org');      // Reply-to address


// ============================================================
// FUNCTION: sendConfirmationEmail()
//
// Parameters:
//   $toEmail      (string)     — Registrant's email address
//   $toName       (string)     — Registrant's full name
//   $universityName (string)   — Their chosen pickup location
//   $event        (array|null) — Event details from the DB
//
// Returns:
//   true  — if mail() accepted the email for sending
//   false — if mail() failed (e.g. no SMTP configured)
// ============================================================
function sendConfirmationEmail($toEmail, $toName, $universityName, $event) {

    // -- Format event details for the email --
    // Use fallback values if $event is null (DB fetch failed)
    $eventName    = $event['name']          ?? 'Love Sunday 2026';
    $eventVenue   = $event['venue']         ?? 'Blessing Center';
    $eventAddress = $event['venue_address'] ?? 'Corner of Vubu Road & Lumumba Road, Emmasdale, Lusaka';

    // Format event date: "Saturday, 16 May 2026"
    $eventDateFormatted = 'Saturday, 16 May 2026';
    if ($event && !empty($event['event_date'])) {
        $dateObj            = new DateTime($event['event_date']);
        $eventDateFormatted = $dateObj->format('l, j F Y');
    }

    // Format pickup time: "06:00 AM"
    $pickupTimeFormatted = '06:00 AM';
    if ($event && !empty($event['pickup_time'])) {
        $timeObj             = new DateTime($event['pickup_time']);
        $pickupTimeFormatted = $timeObj->format('h:i A');
    }

    // Format event start/end times
    $startTime = '08:00 AM';
    $endTime   = '04:00 PM';
    if ($event && !empty($event['start_time'])) {
        $startTime = (new DateTime($event['start_time']))->format('h:i A');
    }
    if ($event && !empty($event['end_time'])) {
        $endTime = (new DateTime($event['end_time']))->format('h:i A');
    }

    // -- Current year for footer copyright --
    $year = date('Y');


    // ============================================================
    // EMAIL SUBJECT
    // ============================================================
    $subject = "You're Registered! — {$eventName}";


    // ============================================================
    // EMAIL HEADERS
    // Tells the mail server this is an HTML email
    // and sets the From / Reply-To fields.
    // ============================================================
    $fromName    = MAIL_FROM_NAME;
    $fromAddress = MAIL_FROM_ADDRESS;
    $replyTo     = MAIL_REPLY_TO;

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$fromAddress}>\r\n";
    $headers .= "Reply-To: {$replyTo}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";


    // ============================================================
    // EMAIL BODY — HTML TEMPLATE
    // Styled inline because many email clients strip <style> tags.
    // Uses the Love Sunday color scheme:
    //   Deep red: #8B0000
    //   Gold:     #C9A84C
    //   White:    #FFFFFF
    // ============================================================
    $body = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Confirmation — {$eventName}</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F4F2;font-family:'Segoe UI',Arial,sans-serif;color:#1A1A1A;">

    <!-- Outer wrapper -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F4F4F2;padding:40px 0;">
        <tr>
            <td align="center">

                <!-- Email card: max 600px wide -->
                <table width="600" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:600px;width:100%;background-color:#FFFFFF;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">

                    <!-- ==========================================
                         HEADER — Dark red with gold accent bar
                    ========================================== -->
                    <tr>
                        <td style="background-color:#1a0000;padding:0;">
                            <!-- Gold top line -->
                            <div style="height:3px;background:linear-gradient(to right,#C9A84C,#8B0000,#C9A84C);"></div>
                            <div style="padding:40px 48px 36px;text-align:center;">
                                <!-- Church name -->
                                <p style="margin:0 0 16px;font-size:11px;font-weight:600;letter-spacing:0.2em;text-transform:uppercase;color:rgba(255,255,255,0.5);">
                                    THE HOUSEHOLD OF FAITH CHURCH
                                </p>
                                <!-- Event name -->
                                <h1 style="margin:0;font-size:42px;font-weight:700;color:#FFFFFF;font-style:italic;line-height:1.1;font-family:Georgia,serif;">
                                    Love <span style="color:#C9A84C;">Sunday</span>
                                </h1>
                                <p style="margin:12px 0 0;font-size:13px;color:rgba(255,255,255,0.5);letter-spacing:0.08em;">
                                    2026
                                </p>
                            </div>
                            <!-- Gold bottom line on header -->
                            <div style="height:1px;background:linear-gradient(to right,transparent,#C9A84C,transparent);"></div>
                        </td>
                    </tr>

                    <!-- ==========================================
                         GREETING — Personalised to registrant
                    ========================================== -->
                    <tr>
                        <td style="padding:48px 48px 0;">
                            <!-- Success checkmark circle -->
                            <div style="text-align:center;margin-bottom:28px;">
                                <div style="display:inline-block;width:64px;height:64px;border-radius:50%;background-color:#EDF7EE;line-height:64px;text-align:center;">
                                    <span style="font-size:28px;color:#2E7D32;">&#10003;</span>
                                </div>
                            </div>

                            <h2 style="margin:0 0 12px;font-size:26px;font-weight:600;color:#1A1A1A;text-align:center;font-family:Georgia,serif;">
                                You're Registered, {$toName}!
                            </h2>
                            <p style="margin:0 0 32px;font-size:15px;color:#666666;text-align:center;line-height:1.7;">
                                Thank you for registering for <strong style="color:#8B0000;">{$eventName}</strong>.
                                We are excited to have you join us for a powerful day of love, worship, and community.
                            </p>
                        </td>
                    </tr>

                    <!-- ==========================================
                         EVENT DETAILS CARD
                    ========================================== -->
                    <tr>
                        <td style="padding:0 48px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background-color:#FAFAF8;border:1px solid #E8E8E8;border-radius:10px;overflow:hidden;">

                                <!-- Card header -->
                                <tr>
                                    <td colspan="2" style="background-color:#8B0000;padding:14px 24px;">
                                        <p style="margin:0;font-size:10px;font-weight:600;letter-spacing:0.2em;text-transform:uppercase;color:rgba(255,255,255,0.8);">
                                            Your Event Details
                                        </p>
                                    </td>
                                </tr>

                                <!-- Date row -->
                                <tr>
                                    <td style="padding:16px 24px 8px;font-size:10px;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:#C9A84C;width:40%;">
                                        Date
                                    </td>
                                    <td style="padding:16px 24px 8px;font-size:14px;font-weight:600;color:#1A1A1A;">
                                        {$eventDateFormatted}
                                    </td>
                                </tr>

                                <!-- Divider -->
                                <tr><td colspan="2" style="padding:0 24px;"><div style="height:1px;background-color:#E8E8E8;"></div></td></tr>

                                <!-- Venue row -->
                                <tr>
                                    <td style="padding:16px 24px 8px;font-size:10px;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:#C9A84C;">
                                        Venue
                                    </td>
                                    <td style="padding:16px 24px 8px;font-size:14px;font-weight:600;color:#1A1A1A;">
                                        {$eventVenue}<br>
                                        <span style="font-size:12px;font-weight:400;color:#888888;">{$eventAddress}</span>
                                    </td>
                                </tr>

                                <!-- Divider -->
                                <tr><td colspan="2" style="padding:0 24px;"><div style="height:1px;background-color:#E8E8E8;"></div></td></tr>

                                <!-- Time row -->
                                <tr>
                                    <td style="padding:16px 24px 8px;font-size:10px;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:#C9A84C;">
                                        Event Time
                                    </td>
                                    <td style="padding:16px 24px 8px;font-size:14px;font-weight:600;color:#1A1A1A;">
                                        {$startTime} — {$endTime}
                                    </td>
                                </tr>

                                <!-- Divider -->
                                <tr><td colspan="2" style="padding:0 24px;"><div style="height:1px;background-color:#E8E8E8;"></div></td></tr>

                                <!-- Pickup location row — highlighted -->
                                <tr>
                                    <td style="padding:16px 24px 8px;font-size:10px;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:#C9A84C;">
                                        Your Pickup Point
                                    </td>
                                    <td style="padding:16px 24px 8px;font-size:14px;font-weight:600;color:#8B0000;">
                                        {$universityName}
                                    </td>
                                </tr>

                                <!-- Divider -->
                                <tr><td colspan="2" style="padding:0 24px;"><div style="height:1px;background-color:#E8E8E8;"></div></td></tr>

                                <!-- Pickup time row — highlighted -->
                                <tr>
                                    <td style="padding:16px 24px 16px;font-size:10px;font-weight:600;letter-spacing:0.15em;text-transform:uppercase;color:#C9A84C;">
                                        Pickup Time
                                    </td>
                                    <td style="padding:16px 24px 16px;">
                                        <!-- Bold pickup time badge -->
                                        <span style="display:inline-block;background-color:#8B0000;color:#FFFFFF;font-size:16px;font-weight:700;padding:6px 18px;border-radius:6px;">
                                            {$pickupTimeFormatted}
                                        </span>
                                    </td>
                                </tr>

                            </table>
                        </td>
                    </tr>

                    <!-- ==========================================
                         IMPORTANT NOTICE — Be on time!
                    ========================================== -->
                    <tr>
                        <td style="padding:24px 48px 0;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background-color:#FFF8E8;border:1px solid rgba(201,168,76,0.3);border-radius:8px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <p style="margin:0;font-size:13px;color:#9A7A2E;line-height:1.7;">
                                            <strong style="color:#1A1A1A;">&#9888; Important:</strong>
                                            Please be at <strong>{$universityName}</strong> by
                                            <strong>{$pickupTimeFormatted}</strong> on
                                            <strong>{$eventDateFormatted}</strong>.
                                            Transport will depart promptly. Do not be late!
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ==========================================
                         LIVE STREAM NOTICE
                    ========================================== -->
                    <tr>
                        <td style="padding:24px 48px 0;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background-color:#F9ECEC;border:1px solid rgba(139,0,0,0.12);border-radius:8px;">
                                <tr>
                                    <td style="padding:18px 20px;text-align:center;">
                                        <p style="margin:0;font-size:13px;color:#8B0000;line-height:1.7;">
                                            <strong>Can't make it in person?</strong><br>
                                            Watch the Live Stream on Facebook &amp; TikTok<br>
                                            <strong>@The Household of Faith Church</strong>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- ==========================================
                         CLOSING MESSAGE
                    ========================================== -->
                    <tr>
                        <td style="padding:36px 48px 0;text-align:center;">
                            <p style="margin:0 0 8px;font-size:15px;color:#444444;line-height:1.7;">
                                We look forward to seeing you there.
                                Come expecting a powerful move of God.
                            </p>
                            <p style="margin:0;font-size:14px;color:#888888;">
                                With love,<br>
                                <strong style="color:#1A1A1A;">Pastor Daniel &amp; Pastor Mavis Kaira</strong><br>
                                <span style="font-size:12px;">The Household of Faith Church</span>
                            </p>
                        </td>
                    </tr>

                    <!-- ==========================================
                         FOOTER
                    ========================================== -->
                    <tr>
                        <td style="padding:40px 48px 0;">
                            <!-- Gold divider line -->
                            <div style="height:1px;background:linear-gradient(to right,transparent,#C9A84C,transparent);margin-bottom:24px;"></div>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="text-align:center;padding-bottom:32px;">
                                        <p style="margin:0 0 4px;font-size:12px;color:#AAAAAA;">
                                            &copy; {$year} The Household of Faith Church. All rights reserved.
                                        </p>
                                        <p style="margin:0;font-size:11px;color:#CCCCCC;">
                                            This email was sent to {$toEmail} because you registered for {$eventName}.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
                <!-- END email card -->

            </td>
        </tr>
    </table>

</body>
</html>
HTML;


    // ============================================================
    // SEND THE EMAIL
    // PHP's mail() function sends the email.
    // Returns true on success, false on failure.
    //
    // NOTE: For XAMPP local testing, mail() may not send real
    // emails unless SMTP is configured in php.ini.
    //
    // RECOMMENDED FOR PRODUCTION:
    // Use PHPMailer (https://github.com/PHPMailer/PHPMailer)
    // which supports Gmail SMTP, TLS, and is much more reliable.
    // Install via Composer: composer require phpmailer/phpmailer
    // ============================================================
    $mailSent = mail($toEmail, $subject, $body, $headers);

    return $mailSent;

}
