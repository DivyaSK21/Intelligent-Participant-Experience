<?php
// seed_sessions.php
// Put this in C:\wamp64\www\vibeathon\seed_sessions.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Attempt to load existing DB connection
$dbName = 'vibeathon';
try {
    require 'db_connect.php';
} catch (Throwable $e) {
    // ignore, we'll try to create a connection below
}

$pdoAvailable = (isset($pdo) && $pdo instanceof PDO);

// If $pdo not available, create one with WAMP defaults
if (! $pdoAvailable) {
    $dbHost = '127.0.0.1';
    $dbUser = 'root';
    $dbPass = ''; // WAMP default is blank
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (Exception $ex) {
        die("Could not connect to DB. Make sure database '{$dbName}' exists. Error: " . $ex->getMessage());
    }
}

try {
    // detect whether the column is 'session_location' or 'location'
    $colStmt = $pdo->prepare("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = :db
          AND TABLE_NAME = 'sessions'
          AND COLUMN_NAME IN ('session_location','location')
    ");
    $colStmt->execute([':db' => $dbName]);
    $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('session_location', $cols)) {
        $locCol = 'session_location';
    } elseif (in_array('location', $cols)) {
        $locCol = 'location';
    } else {
        throw new Exception("sessions table does not contain 'session_location' or 'location' column. Please check your sessions table schema.");
    }

    // prepare dynamic SQL using detected location column
    $sql = "INSERT INTO sessions (title, speaker, start_time, end_time, track, {$locCol}, description)
            VALUES (:title, :speaker, :start, :end, :track, :loc, :desc)";
    $stmt = $pdo->prepare($sql);

    // rows to insert
    $rows = [
        ['Opening Keynote','Dr. A','2025-10-01 09:00:00','2025-10-01 10:00:00','Main','Hall A','Welcome and keynote'],
        ['AI in Industry','Ms. B','2025-10-01 10:15:00','2025-10-01 11:00:00','AI','Hall B','Practical AI use-cases'],
        ['Career Guidance','Mr. C','2025-10-01 11:15:00','2025-10-01 12:00:00','Career','Hall C','Advice for students'],
        ['Lunch & Networking','-','2025-10-01 12:00:00','2025-10-01 13:00:00','General','Cafeteria','Networking lunch'],
        ['Workshop: Build a Bot','Ms. D','2025-10-01 14:00:00','2025-10-01 16:00:00','Workshop','Lab 1','Hands-on workshop']
    ];

    $pdo->beginTransaction();
    foreach ($rows as $r) {
        $stmt->execute([
            ':title'  => $r[0],
            ':speaker'=> $r[1],
            ':start'  => $r[2],
            ':end'    => $r[3],
            ':track'  => $r[4],
            ':loc'    => $r[5],
            ':desc'   => $r[6],
        ]);
    }
    $pdo->commit();

    echo "Seeded sessions successfully.";
} catch (Exception $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "Error seeding sessions: " . $e->getMessage();
    exit;
}
