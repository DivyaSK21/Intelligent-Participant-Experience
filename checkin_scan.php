<?php
// checkin_scan.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reg = trim($_POST['reg'] ?? '');
    if (!$reg) { echo "Registration id missing.<p><a href='admin_dashboard.php'>Back</a></p>"; exit; }

    $stmt = $pdo->prepare("SELECT id, full_name, checked_in FROM attendees WHERE registration_id = ?");
    $stmt->execute([$reg]);
    $a = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$a) { echo "Attendee not found: " . htmlspecialchars($reg) . "<p><a href='admin_dashboard.php'>Back</a></p>"; exit; }

    $new = $a['checked_in'] ? 0 : 1;
    $u = $pdo->prepare("UPDATE attendees SET checked_in = ? WHERE id = ?");
    $u->execute([$new, $a['id']]);

    echo htmlspecialchars($a['full_name']) . " is now: " . ($new ? '<strong>Checked In</strong>' : '<strong>Checked Out</strong>');
    echo "<p><a href='admin_dashboard.php'>Back to Admin</a></p>";
    exit;
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Check-in</title></head>
<body style="font-family:Arial;max-width:600px;margin:20px">
  <h2>Check-in</h2>
  <p>Paste Registration ID from attendee's QR code and press Check-in:</p>
  <form method="post">
    <input name="reg" style="width:100%;padding:8px" placeholder="REGxxxx">
    <div style="margin-top:8px"><button type="submit">Check-in / Toggle</button></div>
  </form>
  <p><a href="admin_dashboard.php">Back to Admin</a></p>
</body></html>
