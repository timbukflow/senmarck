<?php
require __DIR__ . '/kalkulator_schutz.php';

nurPost();

$email = postText('email');
if (!gueltigeEmail($email)) {
    antworten(400, 'Bitte geben Sie eine gültige E-Mail-Adresse ein.');
}

$mensch = turnstilePruefen(postText('turnstile'));
if ($mensch === null) {
    antworten(503, 'Die Sicherheitsprüfung ist momentan nicht verfügbar. Bitte versuchen Sie es später erneut.');
}
if (!$mensch) {
    antworten(403, 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.');
}

sitzungStarten();

$erlaubt = limitPruefen([
    'sitzung:' . session_id() => LIMIT_PRO_SITZUNG,
    'adresse:' . strtolower($email) => LIMIT_PRO_ADRESSE,
    'ip:' . ipFuerLimit() => LIMIT_PRO_IP,
]);
if ($erlaubt === null) {
    error_log('Kalkulator: Limit-Datei im Temp-Verzeichnis nicht beschreibbar, kein Code versendet.');
    antworten(503, 'Der Code konnte nicht gesendet werden. Bitte versuchen Sie es später erneut.');
}
if (!$erlaubt) {
    antworten(429, 'Es wurden zu viele Codes angefordert. Bitte versuchen Sie es in einer Stunde erneut.');
}

$code = (string) random_int(100000, 999999);

$subject = "Ihr Bestätigungscode für den Energiekalkulator";
$message = "
<html>
<head>
    <title>Bestätigungscode</title>
</head>
<body>
    <h2>Ihr Bestätigungscode:</h2>
    <p><strong>$code</strong></p>
    <p>Bitte geben Sie diesen Code innerhalb von 10 Minuten auf der Webseite ein, um fortzufahren.</p>
</body>
</html>";

$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8" . "\r\n";
$headers .= "From: noreply@senmarck.ch" . "\r\n";

if (!mail($email, $subject, $message, $headers)) {
    antworten(500, 'Der Code konnte nicht gesendet werden. Bitte versuchen Sie es später erneut.');
}

unset($_SESSION['email_bestaetigt']);
$_SESSION['email_code'] = [
    'code' => $code,
    'email' => $email,
    'ablauf' => time() + CODE_GUELTIG_SEKUNDEN,
    'versuche' => 0,
];
antworten(200, 'Code gesendet');
