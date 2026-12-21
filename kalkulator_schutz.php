<?php
// Gemeinsame Schutzfunktionen für send_verification.php, verify_code.php und send_email.php.
// Ein direkter Aufruf dieser Datei bewirkt nichts.

const CODE_GUELTIG_SEKUNDEN = 600;  // 10 Minuten
const CODE_MAX_VERSUCHE = 5;
const LIMIT_ZEITRAUM = 3600;        // 1 Stunde
const LIMIT_PRO_SITZUNG = 3;
const LIMIT_PRO_ADRESSE = 3;
const LIMIT_PRO_IP = 5;

function antworten($status, $text) {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    echo $text;
    exit;
}

function nurPost() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        antworten(405, 'Nicht erlaubt');
    }
}

function sitzungStarten() {
    session_set_cookie_params([
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Liest ein Textfeld. Fehlende Felder und Arrays ergeben einen leeren Text.
function postText($name) {
    $wert = $_POST[$name] ?? '';
    return is_string($wert) ? trim($wert) : '';
}

// Genau eine Adresse, gleiche Regel wie im Formular (energy-kalkulator.js).
function gueltigeEmail($email) {
    return strlen($email) <= 254
        && preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/D', $email) === 1
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Prüft das Turnstile-Token bei Cloudflare.
// Der Secret Key liegt in turnstile_secret.php im selben Ordner (nicht in Git, siehe .gitignore).
// Rückgabe: true = bestanden, false = nicht bestanden, null = Prüfung nicht möglich.
function turnstilePruefen($token) {
    if ($token === '' || strlen($token) > 2048) {
        return false;
    }
    $datei = __DIR__ . '/turnstile_secret.php';
    $secret = is_readable($datei) ? include $datei : '';
    if (!is_string($secret) || trim($secret) === '') {
        error_log('Kalkulator: turnstile_secret.php fehlt oder ist leer.');
        return null;
    }
    $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => trim($secret), 'response' => $token]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);
    $antwort = json_decode((string) curl_exec($curl), true);
    if (!is_array($antwort) || !isset($antwort['success'])) {
        error_log('Kalkulator: Turnstile nicht erreichbar. ' . curl_error($curl));
        return null;
    }
    if ($antwort['success'] === true) {
        return true;
    }
    $fehler = (array) ($antwort['error-codes'] ?? []);
    if (array_intersect($fehler, ['missing-input-secret', 'invalid-input-secret', 'internal-error'])) {
        error_log('Kalkulator: Turnstile-Fehler ' . implode(', ', $fehler));
        return null;
    }
    return false;
}

// Bei IPv6 zählt das /64-Netz, weil ein Anschluss sehr viele Adressen hat.
function ipFuerLimit() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $binaer = @inet_pton($ip);
    if ($binaer !== false && strlen($binaer) === 16) {
        return bin2hex(substr($binaer, 0, 8));
    }
    return $ip;
}

// Zählt einen Versand. $limits: Schlüssel => erlaubte Anzahl pro Stunde.
// Gespeichert werden nur Hashes, alte Einträge werden beim nächsten Versand entfernt.
// Rückgabe: true = erlaubt, false = Limit erreicht, null = Speicher nicht verfügbar.
function limitPruefen(array $limits) {
    $datei = sys_get_temp_dir() . '/kalkulator_limit_' . hash('sha256', __DIR__) . '.json';
    $handle = @fopen($datei, 'c+');
    if (!$handle || !flock($handle, LOCK_EX)) {
        return null;
    }
    @chmod($datei, 0600);

    $jetzt = time();
    $daten = json_decode((string) stream_get_contents($handle), true);
    $daten = is_array($daten) ? $daten : [];
    foreach ($daten as $schluessel => $zeiten) {
        $daten[$schluessel] = array_values(array_filter((array) $zeiten, function ($zeit) use ($jetzt) {
            return $zeit > $jetzt - LIMIT_ZEITRAUM;
        }));
        if (!$daten[$schluessel]) {
            unset($daten[$schluessel]);
        }
    }

    $erlaubt = true;
    foreach ($limits as $name => $maximum) {
        if (count($daten[hash('sha256', $name)] ?? []) >= $maximum) {
            $erlaubt = false;
        }
    }
    if ($erlaubt) {
        foreach ($limits as $name => $maximum) {
            $daten[hash('sha256', $name)][] = $jetzt;
        }
    }

    rewind($handle);
    $gespeichert = ftruncate($handle, 0) && fwrite($handle, json_encode($daten)) !== false && fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $gespeichert ? $erlaubt : null;
}
