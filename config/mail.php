<?php
// Simple mail helper. Uses PHP mail().
function send_mail_simple($to, $subject, $body, $from = 'no-reply@educonnect.com') {
    $headers = "From: " . $from . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
    // Note: on local XAMPP, mail() may not work unless an MTA/SMTP is configured.
    return mail($to, $subject, $body, $headers);
}
