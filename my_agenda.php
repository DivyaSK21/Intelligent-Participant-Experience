<?php
// my_agenda.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

$reg = $_GET['reg'] ?? null;
if (!$reg) { echo "Missing registration id."; exit; }

$att = $pdo->prepare("SELECT * FROM attendees WHERE registration_id = ?");
$att->execute([$reg]);
$att = $att->fetch(PDO::FETCH_ASSOC);
if (!$att) { echo "Attendee not found."; exit; }

$q = $pdo->prepare("SELECT s.* FROM sessions s JOIN agenda a ON a.session_id = s.id WHERE a.attendee_id = ? ORDER BY s.start_time");
$q->execute([$att['id']]);
$sessions = $q->fetchAll(PDO::FETCH_ASSOC);

// decrypt mobile if available and you want to display (optional)
// $mobile_plain = decrypt_text($att['mobile']); // only if you have decrypt_text()
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>My Agenda</title></head>
<body style="font-family:Arial;max-width:900px;margin:20px">
  <h2>My Agenda — <?php echo htmlspecialchars($att['full_name']); ?></h2>
  <p>Registration ID: <strong><?php echo htmlspecialchars($att['registration_id']); ?></strong></p>

  <p>QR Code (use for check-in):<br>
    <img src="https://chart.googleapis.com/chart?cht=qr&chs=250x250&chl=<?php echo urlencode($att['registration_id']); ?>" alt="QR">
  </p>

  <?php if (count($sessions) === 0): ?>
    <p>No sessions added yet. <a href="sessions.php?reg=<?php echo urlencode($att['registration_id']); ?>">Add sessions</a></p>
  <?php else: ?>
    <table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
      <tr><th>Title</th><th>Time</th><th>Track</th><th>Location</th></tr>
      <?php foreach($sessions as $s): ?>
        <tr>
          <td><?php echo htmlspecialchars($s['title']); ?></td>
          <td><?php echo date('d M Y H:i', strtotime($s['start_time'])) . ' - ' . date('H:i', strtotime($s['end_time'])); ?></td>
          <td><?php echo htmlspecialchars($s['track']); ?></td>
          <td><?php echo htmlspecialchars($s['session_location']); ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <p style="margin-top:12px"><a href="sessions.php?reg=<?php echo urlencode($att['registration_id']); ?>">Back to Sessions</a></p>
</body></html>
