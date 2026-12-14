<?php
declare(strict_types=1);

namespace CareFile;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

final class InquiryForm
{
    public static function markup(string $id, string $locale, bool $contact = false): string
    {
        $english = str_starts_with($locale, 'en');
        $t = static fn(string $en, string $de): string => Renderer::escape($english ? $en : $de);
        $heading = $contact ? $t('Send us a message', 'Senden Sie uns eine Nachricht') : $t('Interested? Send an inquiry', 'Interesse? Anfrage senden');
        $formId = $contact ? 'contact-form' : 'inquiry';
        $source = $contact ? 'page' : 'post';
        return '<form class="care-inquiry" method="post" action="/inquiry/" id="'.$formId.'"><h2>'.$heading.'</h2>'
            .'<input type="hidden" name="'.$source.'" value="'.Renderer::escape($id).'">'
            .'<input type="hidden" name="language" value="'.($english ? 'en' : 'de').'">'
            .'<div hidden><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
            .'<label>'.$t('Name', 'Name').'<input name="name" required maxlength="120" autocomplete="name"></label>'
            .'<label>'.$t('Email', 'E-Mail').'<input name="email" type="email" required maxlength="254" autocomplete="email"></label>'
            .'<label>'.$t('Phone (optional)', 'Telefon (optional)').'<input name="phone" maxlength="40" autocomplete="tel"></label>'
            .'<label>'.$t('Message', 'Nachricht').'<textarea name="message" rows="5" required maxlength="4000"></textarea></label>'
            .'<button type="submit" class="vh-button">'.($contact ? $t('Send message', 'Nachricht senden') : $t('Send inquiry', 'Anfrage senden')).'</button></form>';
    }

    public static function send(string $recipient, string $origin, string $subject, string $text, ?string $replyTo = null): bool
    {
        if ($recipient === '' || PublicDemo::enabled()) return false;

        $dsn = getenv('CARE_ACCOUNT_MAILER_DSN') ?: '';
        $sender = getenv('LOGIN_MAIL_FROM') ?: '';
        if ($dsn !== '' && !preg_match('~^smtps?://~i', $dsn)) return false;
        if ($dsn === '' && !Hosting::$config) return false;
        if ($sender === '') {
            $host = (string)parse_url($origin, PHP_URL_HOST);
            $domain = preg_replace('/^www\./i', '', $host);
            $recipientDomain = substr(strrchr($recipient, '@') ?: '', 1);
            $sender = strcasecmp($recipientDomain, $domain) === 0 ? $recipient : 'no-reply@'.$domain;
            if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) return false;
        }

        try {
            $message = (new Email())->from($sender)->to($recipient)->subject($subject)->text($text);
            if ($replyTo !== null) $message->replyTo($replyTo);
            if ($dsn !== '') {
                (new Mailer(Transport::fromDsn($dsn)))->send($message);
                return true;
            }

            $body = $message->getBody();
            $headers = $message->getPreparedHeaders();
            $encodedSubject = $headers->get('Subject')->getBodyAsString();
            $headers->remove('Subject');
            $headers->remove('To');
            $headerLines = rtrim($headers->toString().$body->getPreparedHeaders()->toString(), "\r\n");
            $payload = $body->bodyToString();
            if (PHP_OS_FAMILY === 'Windows' && !ini_get('sendmail_path')) {
                $payload = preg_replace('/(^|\n)\./', '$1..', $payload);
            }
            return @mail($message->getTo()[0]->getEncodedAddress(), $encodedSubject, $payload, $headerLines);
        } catch (\Throwable) {
            return false;
        }
    }
}
