<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function smtpSetting(string $name, string $fallback = ''): string
{
    return (settings()[strtolower($name)] ?? '') ?: (config($name) ?: $fallback);
}

function smtpMailer(?string $sender = null, string $senderName = COMPANY_NAME): PHPMailer
{
    $host = smtpSetting('SMTP_HOST');
    $from = $sender ?? smtpSetting('SMTP_FROM');
    if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Ustaw host SMTP i poprawny adres nadawcy.');
    }
    require_once ROOT . '/vendor/autoload.php';

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = (int) smtpSetting('SMTP_PORT', '587');
    $mail->Timeout = 12;
    $mail->SMTPSecure = smtpSetting('SMTP_MODE', 'tls') === 'smtps' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Username = smtpSetting('SMTP_USER');
    $mail->SMTPAuth = $mail->Username !== '';
    $mail->Password = config('SMTP_PASSWORD');
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($from, $senderName);
    return $mail;
}

function inquiryMessage(int $number, bool $confirmation, string $email): PHPMailer
{
    $mail = smtpMailer();
    $title = $confirmation ? 'Potwierdzenie przyjęcia zapytania' : 'Nowe zapytanie ofertowe';
    $subject = $title . ' #' . $number;
    $copy = $confirmation
        ? 'Dziękujemy za wiadomość. Zapisaliśmy Twoje zapytanie. Skontaktujemy się z Tobą, korzystając z podanych danych. Jeśli chcesz uzupełnić zgłoszenie, podaj jego numer w korespondencji.'
        : 'Zapisano nowe zapytanie. Dane kontaktowe, zakres i załączniki są dostępne w panelu administracyjnym.';
    $link = $confirmation ? appUrl('/kontakt') : appUrl('/admin/zapytania/' . $number);
    $label = $confirmation ? 'Kontakt z NOVENTIS24' : 'Otwórz zapytanie w panelu';
    $contact = settings()['email'] ?: COMPANY_EMAIL;
    $mail->addAddress($confirmation ? $email : smtpSetting('SMTP_TO', COMPANY_EMAIL));
    if ($confirmation) {
        $mail->addReplyTo($contact, COMPANY_NAME);
    }
    $mail->Subject = $subject;
    $mail->addEmbeddedImage(ROOT . '/public/assets/mail-logo.png', 'noventis-logo');
    $mail->isHTML();
    $mail->Body = '<!doctype html><html lang="pl"><meta charset="utf-8"><body style="background:#edf0f2;color:#18232a;font:16px Arial,sans-serif;padding:24px">'
        . '<main style="background:#fff;max-width:560px;margin:auto;padding:28px;border-top:5px solid #b9ed42">'
        . '<img src="cid:noventis-logo" width="88" height="40" style="background:#18232a;padding:8px" alt="Logo NOVENTIS">'
        . '<p style="font-weight:bold">' . h(COMPANY_BRAND) . '</p><h1 style="font-size:23px">' . h($subject) . '</h1>'
        . '<p style="line-height:1.55">' . h($copy) . '</p><p><a href="' . h($link) . '">' . h($label) . '</a></p>'
        . '<hr><p style="font-size:13px">' . h(COMPANY_LEGAL_NAME) . '<br>' . h(settings()['address'])
        . '<br><a href="mailto:' . h($contact) . '">' . h($contact) . '</a></p></main></body></html>';
    $mail->AltBody = "$subject\n\n$copy\n\n$label: $link\n\n" . COMPANY_LEGAL_NAME . "\n" . settings()['address'] . "\n$contact";
    return $mail;
}
