<?php
// add_to_agenda.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

function bail($msg){
    echo "<p style='color:red'>$msg</p><p><a href='javascript:history.back()'>Back</a></p>";
    exit;
}

$reg = $_POST['reg'] ?? null;
$session_id = intval($_POST['session_id'] ?? 0);

if (!$reg || !$session_id) bail("Missing registration or session.");

$attStmt = $pdo->prepare("SELECT id, full_name FROM attendees WHERE registration_id = ?");
$attStmt->execute([$reg]);
$att = $attStmt->fetch(PDO::FETCH_ASSOC);
if (!$att) bail("Attendee not found.");

$sessStmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$sessStmt->execute([$session_id]);
$sess = $sessStmt->fetch(PDO::FETCH_ASSOC);
if (!$sess) bail("Session not found.");

// check time conflict
$conflictStmt = $pdo->prepare("
  SELECT s.* FROM sessions s
  JOIN agenda a ON a.session_id = s.id
  WHERE a.attendee_id = :att AND (
    (s.start_time <= :start AND s.end_time > :start) OR
    (s.start_time < :end AND s.end_time >= :end) OR
    (s.start_time >= :start AND s.end_time <= :end)
  )
");
$conflictStmt->execute([
    ':att' => $att['id'],
    ':start' => $sess['start_time'],
    ':end' => $sess['end_time']
]);
if ($conflictStmt->fetch()) {
    bail("This session conflicts with another session already in your agenda.");
}

// insert if not already added
$exists = $pdo->prepare("SELECT id FROM agenda WHERE attendee_id = ? AND session_id = ?");
$exists->execute([$att['id'], $session_id]);
if ($exists->fetch()) {
    header("Location: my_agenda.php?reg=" . urlencode($reg));
    exit;
}

$ins = $pdo->prepare("INSERT INTO agenda (attendee_id, session_id) VALUES (?, ?)");
$ins->execute([$att['id'], $session_id]);

header("Location: my_agenda.php?reg=" . urlencode($reg));
exit;
