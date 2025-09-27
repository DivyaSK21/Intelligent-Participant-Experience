<?php
// sessions.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

$reg = isset($_GET['reg']) ? $_GET['reg'] : null;
$attendee = null;
if ($reg) {
    $s = $pdo->prepare("SELECT * FROM attendees WHERE registration_id = ?");
    $s->execute([$reg]);
    $attendee = $s->fetch(PDO::FETCH_ASSOC);
}

$stmt = $pdo->query("SELECT * FROM sessions ORDER BY start_time ASC");
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Sessions</title></head>
<body style="font-family: Arial; max-width:1000px;margin:20px">
  <h2>Event Sessions</h2>
  <?php if ($attendee): ?>
    <p>Welcome, <?php echo htmlspecialchars($attendee['full_name']); ?> — <a href="my_agenda.php?reg=<?php echo urlencode($reg); ?>">My Agenda</a></p>
  <?php else: ?>
    <p><em>Not logged in. After registering you'll get a Registration ID — use it as ?reg=REGXXXX to add sessions.</em></p>
  <?php endif; ?>

  <table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
    <tr><th>Title</th><th>Speaker</th><th>Time</th><th>Track</th><th>Location</th><th>Action</th></tr>
    <?php foreach($sessions as $s): ?>
      <tr>
        <td><?php echo htmlspecialchars($s['title']); ?></td>
        <td><?php echo htmlspecialchars($s['speaker']); ?></td>
        <td><?php echo date('d M Y H:i', strtotime($s['start_time'])) . ' - ' . date('H:i', strtotime($s['end_time'])); ?></td>
        <td><?php echo htmlspecialchars($s['track']); ?></td>
        <td><?php echo htmlspecialchars($s['session_location']); ?></td>
        <td>
          <?php if ($attendee): ?>
            <form method="post" action="add_to_agenda.php" style="margin:0">
              <input type="hidden" name="reg" value="<?php echo htmlspecialchars($reg); ?>">
              <input type="hidden" name="session_id" value="<?php echo $s['id']; ?>">
              <button type="submit">Add to My Agenda</button>
            </form>
          <?php else: ?>
            <small>Login to add</small>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>
