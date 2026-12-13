<?php
// Tiny mailer. In 'log' mode (default on XAMPP) the "sent" email is appended to storage/mail.log.
// A real SMTP mailer would need the teacher's approval (PHPMailer is an external library).
class Mailer
{
    public static function send($to, $subject, $body)
    {
        if (MAIL_MODE !== 'log') {
            return false; // no other mode is implemented
        }
        $entry = '=== ' . date('Y-m-d H:i:s') . " ===\n"
               . 'To: ' . $to . "\n"
               . 'Subject: ' . $subject . "\n\n"
               . $body . "\n\n";
        return file_put_contents(ROOT . '/storage/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
