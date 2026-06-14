<?php
$pageTitle = 'Attendance';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
if ($_SESSION['role'] !== 'admin') header('Location: /system/teacher/dashboard.php');

$today = date('Y-m-d');
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE attendance_date = ? AND status = 'present'");
    $stmt->execute([$today]);
    $today_present = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE attendance_date = ?");
    $stmt->execute([$today]);
    $today_total = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
} catch (Exception $e) {
    $today_present = $today_total = 0;
}
?>
<?php require_once __DIR__ . '/../../includes/modern-layout-start.php'; ?>
<div class="page-header mb-5">
    <h1 class="page-title"><i class="bi bi-clipboard-check"></i> Attendance</h1>
    <p class="page-subtitle">Manage attendance records</p>
</div>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-2xl);">
    <div style="background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: var(--spacing-lg); text-align: center;">
        <div style="font-size: 2rem; font-weight: 700; color: var(--success); margin-bottom: var(--spacing-sm);"><?= $today_present ?></div>
        <div style="color: var(--text-tertiary); font-size: var(--text-sm);">Present Today</div>
    </div>
    <div style="background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: var(--spacing-lg); text-align: center;">
        <div style="font-size: 2rem; font-weight: 700; color: var(--primary); margin-bottom: var(--spacing-sm);"><?= $today_total ?></div>
        <div style="color: var(--text-tertiary); font-size: var(--text-sm);">Total Records</div>
    </div>
</div>
<button class="btn btn-primary"><i class="bi bi-download"></i> Download Report</button>
<?php require_once __DIR__ . '/../../includes/modern-layout-end.php'; ?>
