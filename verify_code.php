<?php
require __DIR__ . '/kalkulator_schutz.php';

nurPost();
sitzungStarten();

$gespeichert = $_SESSION['email_code'] ?? null;

if (!is_array($gespeichert) || time() > $gespeichert['ablauf']) {
    unset($_SESSION['email_code']);
    antworten(200, 'expired');
}

if (hash_equals($gespeichert['code'], postText('code'))) {
    unset($_SESSION['email_code']);
    session_regenerate_id(true);
    $_SESSION['email_bestaetigt'] = $gespeichert['email'];
    antworten(200, 'valid');
}

$_SESSION['email_code']['versuche']++;
if ($_SESSION['email_code']['versuche'] >= CODE_MAX_VERSUCHE) {
    unset($_SESSION['email_code']);
    antworten(200, 'expired');
}
antworten(200, 'invalid');
