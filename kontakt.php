<?php
/**
 * Obsługa formularza kontaktowego – psychoterapia-pajak.pl
 * Adres odbiorcy pochodzi z panelu (Dane kontaktowe → e-mail).
 * Wymaga PHP 8.0+ i działającej funkcji mail() (lub podmień na SMTP/PHPMailer).
 * Zabezpieczenia: tylko POST, honeypot, limit wysyłek na sesję, walidacja,
 * ochrona przed wstrzyknięciem nagłówków, odpowiedź JSON.
 */
declare(strict_types=1);
require __DIR__ . '/inc/core.php';

const FROM_EMAIL  = 'formularz@psychoterapia-pajak.pl'; // adres w domenie strony (SPF/DKIM)
const MIN_SECONDS = 30;                                // odstęp między wysyłkami z jednej sesji

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(bool $ok, string $error = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function clean(string $key, int $max): string {
    $v = trim((string)($_POST[$key] ?? ''));
    $v = str_replace(["\r", "\0"], '', $v);
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(false, 'Niedozwolona metoda.', 405);
}

// Honeypot – boty wypełniają ukryte pole
if (!empty($_POST['website'])) {
    respond(true);
}

try {
    $recipient = (string)(content_load()['contact']['email'] ?? '');
} catch (Throwable $ex) {
    $recipient = '';
}
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Formularz jest chwilowo niedostępny.', 500);
}

session_name('pp_form');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$now = time();
if (isset($_SESSION['last_send']) && ($now - (int)$_SESSION['last_send']) < MIN_SECONDS) {
    respond(false, 'Odczekaj chwilę przed ponowną wysyłką.', 429);
}

$name    = clean('name', 100);
$email   = clean('email', 150);
$phone   = clean('phone', 30);
$topic   = clean('topic', 80);
$message = clean('message', 3000);
$consent = !empty($_POST['consent']);

if (mb_strlen($name) < 2)                          respond(false, 'Podaj imię i nazwisko.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL))    respond(false, 'Podaj poprawny adres e-mail.', 422);
if (!$consent)                                     respond(false, 'Wymagana zgoda na przetwarzanie danych.', 422);
if (preg_match('/[\n]/', $name . $email . $topic)) respond(false, 'Nieprawidłowe dane.', 422);

$subject = 'Wiadomość ze strony: ' . ($topic !== '' ? $topic : 'kontakt');
$body = "Nowa wiadomość z formularza na stronie\n\n"
      . "Imię i nazwisko: {$name}\n"
      . "E-mail: {$email}\n"
      . "Telefon: " . ($phone !== '' ? $phone : '-') . "\n"
      . "Temat: {$topic}\n\n"
      . "Treść:\n{$message}\n\n"
      . "---\nWysłano: " . date('Y-m-d H:i') . "\n";

$headers = [
    'From: Strona psychoterapia-pajak.pl <' . FROM_EMAIL . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

if (!mail($recipient, $encodedSubject, $body, implode("\r\n", $headers))) {
    respond(false, 'Serwer nie mógł wysłać wiadomości.', 500);
}

$_SESSION['last_send'] = $now;
respond(true);
