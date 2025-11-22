<?php
declare(strict_types=1);

/**
 * Send an email using PHP's mail function.
 * Replace with PHPMailer or SMTP integration for production use.
 */
function sendEmail(string $to, string $subject, string $body): bool
{
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type:text/html;charset=UTF-8';
    $headers[] = sprintf('From: %s <%s>', MAIL_FROM_NAME, MAIL_FROM);

    return mail($to, MAIL_SUBJECT_PREFIX . ' ' . $subject, $body, implode("\r\n", $headers));
}

