<?php
// admin_dashboard.php
require 'db_connect.php';
error_reporting(E_ALL); ini_set('display_errors', 1);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendees.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Registration ID','Name','Email','Category','Food','Checked In','Created At']);
    $q = $pdo->query("SELECT * FROM attendees ORDER BY created_at DESC");
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [
            $r['registration_id'],
            $r['full_name'],
            $r['email'],
            $r['category'],
            $r['food_choice'],
            $r['checked_in'] ? 'Yes' : 'No',
            $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

$q = $pdo->query("SELECT * FROM attendees ORDER BY created_at DESC");
$attendees = $q->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Admin Dashboard</title></head>
<body style="font-family:Arial;max-width:1100px;margin:20px">
  <h2>Admin Dashboard</h2>
  <p><a href="?export=csv">Export CSV</a> | <a href="checkin_scan.php">Check-in</a></p>

  <table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
    <tr><th>Reg ID</th><th>Name</th><th>Email</th><th>Category</th><th>Food</th><th>Checked In</th><th>Actions</th></tr>
    <?php foreach($attendees as $a): ?>
      <tr>
        <td><?php echo htmlspecialchars($a['registration_id']); ?></td>
        <td><?php echo htmlspecialchars($a['full_name']); ?></td>
        <td><?php echo htmlspecialchars($a['email']); ?></td>
        <td><?php echo $a['category']; ?></td>
        <td><?php echo $a['food_choice']; ?></td>
        <td><?php echo $a['checked_in'] ? 'Yes' : 'No'; ?></td>
        <td>
          <form method="post" action="checkin_scan.php" style="display:inline">
            <input type="hidden" name="reg" value="<?php echo htmlspecialchars($a['registration_id']); ?>">
            <button type="submit">Toggle Check-in</button>
          </form>
          &nbsp;
          <a href="my_agenda.php?reg=<?php echo urlencode($a['registration_id']); ?>">View Agenda</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>
