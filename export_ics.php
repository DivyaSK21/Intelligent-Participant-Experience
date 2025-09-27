<?php
// export_ics.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

$reg = $_GET['reg'] ?? '';
if (!$reg) { echo "Missing reg id"; exit; }

$stmt = $pdo->prepare("SELECT * FROM attendees WHERE registration_id = ?");
$stmt->execute([$reg]);
$att = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$att) { echo "Attendee not found"; exit; }

$q = $pdo->prepare("SELECT s.* FROM sessions s JOIN agenda a ON a.session_id = s.id WHERE a.attendee_id = ? ORDER BY s.start_time");
$q->execute([$att['id']]);
$sessions = $q->fetchAll(PDO::FETCH_ASSOC);

$filename = "agenda_{$reg}.ics";
header('Content-type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

function fmt_dt($dt){ return gmdate('Ymd\THis\Z', strtotime($dt)); }

echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Vibeathon//EN\r\n";
foreach ($sessions as $s) {
    $uid = uniqid();
    $start = fmt_dt($s['start_time']);
    $end = fmt_dt($s['end_time']);
    $summary = addcslashes($s['title'], ",");
    $desc = addcslashes($s['description'] ?? '', "\n\r,");
    echo "BEGIN:VEVENT\r\n";
    echo "UID:$uid\r\n";
    echo "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
    echo "DTSTART:$start\r\n";
    echo "DTEND:$end\r\n";
    echo "SUMMARY:$summary\r\n";
    echo "DESCRIPTION:$desc\r\n";
    echo "LOCATION:" . addcslashes($s['session_location'] ?? '', ",") . "\r\n";
    echo "END:VEVENT\r\n";
}
echo "END:VCALENDAR\r\n";
