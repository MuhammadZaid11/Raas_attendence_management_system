<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
if ($_SESSION['role'] !== 'admin') header('Location: /system/teacher/dashboard.php');
?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>
<style>
    .report-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-2xl); }
    .report-filters input, .report-filters select { padding: var(--spacing-md); border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-primary); color: var(--text-primary); }
    .report-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-2xl); }
    .report-card { background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: var(--spacing-lg); cursor: pointer; transition: all 0.3s ease; }
    .report-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(79, 70, 229, 0.1); }
    .report-icon { font-size: 2.5rem; margin-bottom: var(--spacing-md); }
    .report-title { font-weight: 600; color: var(--text-primary); margin-bottom: var(--spacing-sm); }
    .report-desc { color: var(--text-tertiary); font-size: var(--text-sm); }
</style>
<div class="page-header mb-5">
    <h1 class="page-title"><i class="bi bi-file-earmark-text"></i> Reports</h1>
    <p class="page-subtitle">Generate attendance and performance reports</p>
</div>
<div class="report-filters">
    <input type="date" placeholder="From Date">
    <input type="date" placeholder="To Date">
    <select><option>All Trades</option></select>
    <button class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
</div>
<div class="report-cards">
    <div class="report-card">
        <div class="report-icon">📊</div>
        <div class="report-title">Attendance Report</div>
        <div class="report-desc">Generate overall attendance statistics</div>
    </div>
    <div class="report-card">
        <div class="report-icon">📈</div>
        <div class="report-title">Trade Report</div>
        <div class="report-desc">Trade-wise attendance analysis</div>
    </div>
    <div class="report-card">
        <div class="report-icon">👤</div>
        <div class="report-title">Student Report</div>
        <div class="report-desc">Individual student attendance</div>
    </div>
    <div class="report-card">
        <div class="report-icon">⬇️</div>
        <div class="report-title">Export Report</div>
        <div class="report-desc">Download as PDF or Excel</div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
