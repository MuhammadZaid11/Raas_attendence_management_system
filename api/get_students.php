<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$trade_id = $_GET['trade_id'] ?? null;
$date = $_GET['date'] ?? null;

if (!$trade_id || !$date) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

// Check if attendance is already marked
$stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE trade_id = ? AND attendance_date = ?");
$stmt->execute([$trade_id, $date]);
$existing_attendance = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [student_id => status]

$is_marked = count($existing_attendance) > 0;

// Fetch students for the trade
$stmt = $pdo->prepare("SELECT id, student_code, name FROM students WHERE trade_id = ? AND status = 1 ORDER BY name ASC");
$stmt->execute([$trade_id]);
$students = $stmt->fetchAll();

$response = [
    'is_marked' => $is_marked,
    'students' => []
];

foreach ($students as $student) {
    $status = $existing_attendance[$student['id']] ?? 'present'; // default 'present'
    $student['status'] = $status;
    $response['students'][] = $student;
}

echo json_encode($response);
?>
