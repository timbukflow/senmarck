<?php
require __DIR__ . '/kalkulator_schutz.php';

nurPost();
sitzungStarten();

// Nur mit bestätigter E-Mail-Adresse, siehe verify_code.php
if (empty($_SESSION['email_bestaetigt'])) {
    antworten(403, 'E-Mail-Adresse nicht bestätigt');
}

// $firma = feld('firma');
$vorname = feld('vorname');
$nachname = feld('nachname');
$telefonnummer = feld('telefonnummer');
$email = htmlspecialchars($_SESSION['email_bestaetigt'], ENT_QUOTES, 'UTF-8'); // bestätigte Adresse, nicht die aus dem Formular
// $adresse = feld('adresse');
// $hausnummer = feld('hausnummer');
// $plz = feld('plz');
// $ort = feld('ort');

$leistung_pv = feld('leistung_pv');
$jahresproduktion_pv = feld('jahresproduktion_pv');
$strompreis = feld('strompreis');
$einspeiseverguetung = feld('einspeiseverguetung');
$energieverbrauch = feld('energieverbrauch');
$technologie = feld('technologie');
$boiler = feld('boiler');
$foerdergelder = feld('foerdergelder');

// Berechnungsergebnisse
$totalErsparnis10 = feld('totalErsparnis10');
$totalErsparnis15 = feld('totalErsparnis15');
$totalErsparnis20 = feld('totalErsparnis20');

$amortisation10 = feld('amortisation10');
$amortisation15 = feld('amortisation15');
$amortisation20 = feld('amortisation20');

$gewinn20_10 = feld('gewinn20_10');
$gewinn20_15 = feld('gewinn20_15');
$gewinn20_20 = feld('gewinn20_20');

$table_data = tabelleBereinigen(postText('table_data'));

// Email-Nachricht
$message_body = "<h1>Anfrage zur Kalkulation</h1>";

// Formatierte Tabelle für die Benutzerdaten
$message_body .= "<h2>Benutzerdaten</h2>";
$message_body .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
// $message_body .= "<tr><td><strong>Firma:</strong></td><td>$firma</td></tr>";
$message_body .= "<tr><td><strong>Vorname:</strong></td><td>$vorname</td></tr>";
$message_body .= "<tr><td><strong>Nachname:</strong></td><td>$nachname</td></tr>";
$message_body .= "<tr><td><strong>Telefonnummer:</strong></td><td>$telefonnummer</td></tr>";
$message_body .= "<tr><td><strong>Email:</strong></td><td>$email</td></tr>";
// $message_body .= "<tr><td><strong>Adresse:</strong></td><td>$adresse $hausnummer</td></tr>";
// $message_body .= "<tr><td><strong>PLZ:</strong></td><td>$plz</td></tr>";
// $message_body .= "<tr><td><strong>Ort:</strong></td><td>$ort</td></tr>";
$message_body .= "</table>";

// Formatierte Tabelle für die Leistungsdaten
$message_body .= "<h2>Leistungsdaten</h2>";
$message_body .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
$message_body .= "<tr><td><strong>Leistung der PV in kWp:</strong></td><td>$leistung_pv</td></tr>";
$message_body .= "<tr><td><strong>Jahresproduktion der PV-Anlage in kWh:</strong></td><td>$jahresproduktion_pv</td></tr>";
$message_body .= "<tr><td><strong>Aktueller Strompreis in CHF/kWh:</strong></td><td>$strompreis</td></tr>";
$message_body .= "<tr><td><strong>Einspeiseverguetung in CHF/kWh:</strong></td><td>$einspeiseverguetung</td></tr>";
$message_body .= "<tr><td><strong>Energieverbrauch EFH im Jahr in kWh:</strong></td><td>$energieverbrauch</td></tr>";
$message_body .= "<tr><td><strong>Heiztechnologie:</strong></td><td>$technologie</td></tr>";
$message_body .= "<tr><td><strong>Boiler elektrisch beheizbar:</strong></td><td>$boiler</td></tr>";
$message_body .= "<tr><td><strong>Erhaltene Fördergelder:</strong></td><td>$foerdergelder CHF</td></tr>";
$message_body .= "</table>";

// Formatierte Tabelle für die Kalkulationsergebnisse
$message_body .= "<h2>Kalkulationsergebnisse</h2>";
$message_body .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
$message_body .= "<tr><th></th><th>Batterie 10 kW</th><th>Batterie 15 kW</th><th>Batterie 20 kW</th></tr>";
$message_body .= "<tr><td>Jährliche Ersparnis (CHF)</td><td>$totalErsparnis10</td><td>$totalErsparnis15</td><td>$totalErsparnis20</td></tr>";
$message_body .= "<tr><td>Amortisation (Jahre)</td><td>$amortisation10</td><td>$amortisation15</td><td>$amortisation20</td></tr>";
$message_body .= "<tr><td>Gewinn über 20 Jahre (CHF)</td><td>$gewinn20_10</td><td>$gewinn20_15</td><td>$gewinn20_20</td></tr>";
$message_body .= "</table>";

// Detaillierte Werte-Tabelle
$message_body .= "<h2>Detaillierte Werte-Tabelle</h2>";
$message_body .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
$message_body .= $table_data;
$message_body .= "</table>";

$headers = "From: sales@senmarck.ch\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=utf-8\r\n";
$headers .= "Content-Transfer-Encoding: base64\r\n";

// Base64 mit kurzen Zeilen: der Mailserver lehnt Zeilen über 2000 Zeichen ab
$message_body = chunk_split(base64_encode($message_body), 76, "\n");

$to = "sales@senmarck.ch";
$subject = "Energiespeicher Kalkulation";

if (!mail($to, $subject, $message_body, $headers)) {
    antworten(500, 'Fehler beim Senden der Anfrage');
}

// Pro Bestätigung nur eine Anfrage
unset($_SESSION['email_bestaetigt']);
antworten(200, 'Anfrage gesendet');

function feld($name) {
    return htmlspecialchars(mb_substr(postText($name), 0, 100), ENT_QUOTES, 'UTF-8');
}

// Baut die Tabelle neu auf: aus dem gesendeten HTML wird nur Text übernommen,
// in Datenzellen nur Zahlen und Monatsnamen.
function tabelleBereinigen($html) {
    $ergebnis = '';
    preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/is', substr($html, 0, 50000), $zeilen);
    foreach (array_slice($zeilen[1], 0, 20) as $zeile) {
        preg_match_all('/<(th|td)\b[^>]*>(.*?)<\/\1>/is', $zeile, $zellen, PREG_SET_ORDER);
        $ergebnis .= '<tr>';
        foreach (array_slice($zellen, 0, 20) as $zelle) {
            $tag = strtolower($zelle[1]);
            $text = trim(html_entity_decode(strip_tags($zelle[2]), ENT_QUOTES, 'UTF-8'));
            if ($tag === 'td' && !preg_match('/^(-?[0-9.]+(e[+-]?[0-9]+)?|[a-z]{3,8})$/iD', $text)) {
                $text = '-';
            }
            $ergebnis .= "<$tag>" . htmlspecialchars(mb_substr($text, 0, 60), ENT_QUOTES, 'UTF-8') . "</$tag>";
        }
        $ergebnis .= '</tr>';
    }
    return $ergebnis;
}
