<?php
/**
 * Modern Teacher Dashboard - SaaS Quality Design
 */

$pageTitle = 'Teacher Dashboard';

$base_path = dirname(__DIR__);
require_once $base_path . '/includes/teacher_auth_check.php';
require_once $base_path . '/config/database.php';
require_once $base_path . '/includes/functions.php';

$teacher_id = $_SESSION['user_id'];

// Initialize stats
$trades = [];
$trade_ids = [];
$total_students = 0;
$today_present = 0;
$today_absent = 0;
$today_leave = 0;
$total_attendance_records = 0;

// Get assigned trades
try {
    $trades_stmt = $pdo->prepare("
        SELECT t.id, t.trade_name 
        FROM trades t
        LEFT JOIN teacher_trades tt ON t.id = tt.trade_id
        WHERE tt.teacher_id = ? OR 1=1
        ORDER BY t.trade_name
    ");
    $trades_stmt->execute([$teacher_id]);
    $trades = $trades_stmt->fetchAll(PDO::FETCH_ASSOC);
    $trade_ids = array_column($trades, 'id');

    if (!empty($trade_ids)) {
        $placeholders = str_repeat('?,', count($trade_ids) - 1) . '?';
        
        // Total students
        $students_stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT s.id) as count
            FROM students s
            WHERE s.trade_id IN ($placeholders) AND s.status = 1
        ");
        $students_stmt->execute($trade_ids);
        $result = $students_stmt->fetch(PDO::FETCH_ASSOC);
        $total_students = (int)($result['count'] ?? 0);

        // Today's attendance
        $today = date('Y-m-d');
        $attendance_stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END), 0) as present,
                COALESCE(SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END), 0) as absent,
                COALESCE(SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END), 0) as leave,
                COUNT(*) as total
            FROM attendance 
            WHERE attendance_date = ? AND trade_id IN ($placeholders)
        ");
        $params = [$today];
        $params = array_merge($params, $trade_ids);
        $attendance_stmt->execute($params);
        $today_data = $attendance_stmt->fetch(PDO::FETCH_ASSOC);
        $today_present = (int)($today_data['present'] ?? 0);
        $today_absent = (int)($today_data['absent'] ?? 0);
        $today_leave = (int)($today_data['leave'] ?? 0);
    }
} catch (Exception $e) {
    error_log("Teacher Dashboard Error: " . $e->getMessage());
}

?>
<?php require_once $base_path . '/includes/modern-layout-start.php'; ?>

<style>
    .page-header {
        margin-bottom: var(--spacing-2xl);
    }

    .page-title {
        font-size: var(--text-3xl);
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: var(--spacing-sm);
    }

    .page-subtitle {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: var(--spacing-lg);
        margin-bottom: var(--spacing-2xl);
    }

    .kpi-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        display: flex;
        flex-direction: column;
        transition: all var(--transition-base);
    }

    .kpi-card:hover {
        border-color: var(--primary-500);
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }

    .kpi-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: var(--spacing-md);
    }

    .kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .kpi-icon.primary {
        background: rgba(79, 70, 229, 0.1);
        color: var(--primary-600);
    }

    .kpi-icon.success {
        background: rgba(34, 197, 94, 0.1);
        color: var(--success);
    }

    .kpi-icon.danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    .kpi-icon.warning {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning);
    }

    .kpi-label {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
        font-weight: 500;
        margin-bottom: var(--spacing-sm);
    }

    .kpi-value {
        font-size: var(--text-3xl);
        font-weight: 700;
        color: var(--text-primary);
    }

    .chart-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-lg);
    }

    .chart-title {
        font-size: var(--text-lg);
        font-weight: 600;
        color: var(--text-primary);
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: var(--spacing-lg);
    }

    .action-card {
        background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
        color: white;
        padding: var(--spacing-lg);
        border-radius: var(--radius-lg);
        text-align: center;
        cursor: pointer;
        transition: all var(--transition-base);
        text-decoration: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: var(--spacing-md);
    }

    .action-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(79, 70, 229, 0.3);
        text-decoration: none;
        color: white;
    }

    .action-card-icon {
        font-size: 32px;
    }

    .action-card-title {
        font-weight: 600;
        font-size: var(--text-base);
    }

    .trades-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: var(--spacing-lg);
    }

    .trade-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        text-align: center;
    }

    .trade-card:hover {
        border-color: var(--primary-500);
        box-shadow: var(--shadow-md);
    }

    .trade-name {
        font-size: var(--text-lg);
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: var(--spacing-sm);
    }

    .trade-icon {
        font-size: 32px;
        margin-bottom: var(--spacing-md);
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">
        <i class="bi bi-speedometer2"></i> Teacher Dashboard
    </h1>
    <p class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>!</p>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
    <!-- Total Students -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon primary">👥</div>
        </div>
        <div class="kpi-label">Total Students</div>
        <div class="kpi-value"><?= number_format($total_students) ?></div>
    </div>

    <!-- Today Present -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon success">✓</div>
        </div>
        <div class="kpi-label">Present Today</div>
        <div class="kpi-value" style="color: var(--success);"><?= number_format($today_present) ?></div>
    </div>

    <!-- Today Absent -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon danger">✗</div>
        </div>
        <div class="kpi-label">Absent Today</div>
        <div class="kpi-value" style="color: var(--danger);"><?= number_format($today_absent) ?></div>
    </div>

    <!-- Today Leave -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon warning">⏸</div>
        </div>
        <div class="kpi-label">Leave Today</div>
        <div class="kpi-value" style="color: var(--warning);"><?= number_format($today_leave) ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="chart-container">
    <div class="chart-header">
        <h5 class="chart-title">
            <i class="bi bi-lightning"></i> Quick Actions
        </h5>
    </div>
    <div class="quick-actions">
        <a href="/system/teacher/mark_attendance.php" class="action-card" style="background: linear-gradient(135deg, #4F46E5, #6366F1);">
            <div class="action-card-icon">📋</div>
            <div class="action-card-title">Mark Attendance</div>
        </a>
        <a href="/system/teacher/students.php" class="action-card" style="background: linear-gradient(135deg, #22C55E, #16A34A);">
            <div class="action-card-icon">👥</div>
            <div class="action-card-title">View Students</div>
        </a>
        <a href="/system/teacher/attendance_history.php" class="action-card" style="background: linear-gradient(135deg, #3B82F6, #2563EB);">
            <div class="action-card-icon">📊</div>
            <div class="action-card-title">Attendance History</div>
        </a>
        <a href="/system/teacher/reports.php" class="action-card" style="background: linear-gradient(135deg, #F59E0B, #D97706);">
            <div class="action-card-icon">📈</div>
            <div class="action-card-title">Reports</div>
        </a>
    </div>
</div>

<!-- Assigned Trades -->
<?php if (!empty($trades)): ?>
<div class="chart-container">
    <div class="chart-header">
        <h5 class="chart-title">
            <i class="bi bi-briefcase"></i> Assigned Trades
        </h5>
    </div>
    <div class="trades-list">
        <?php foreach ($trades as $trade): ?>
        <div class="trade-card">
            <div class="trade-icon">🏢</div>
            <div class="trade-name"><?= htmlspecialchars($trade['trade_name']) ?></div>
            <small style="color: var(--text-tertiary);">Trade ID: <?= $trade['id'] ?></small>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
