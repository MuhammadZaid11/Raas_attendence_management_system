<?php
/**
 * Modern Bulk Upload - Drag & Drop File Uploader
 */

$pageTitle = 'Bulk Upload';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

$upload_status = null;
$upload_message = null;

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload_file'])) {
    try {
        $file = $_FILES['upload_file'];
        $filename = basename($file['name']);
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        // Validate file
        if (!in_array(strtolower($ext), ['csv', 'xlsx', 'xls'])) {
            throw new Exception('Only CSV and Excel files are allowed');
        }

        if ($file['size'] > 5242880) { // 5MB
            throw new Exception('File size must not exceed 5MB');
        }

        // Store uploaded file
        $upload_dir = __DIR__ . '/../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $new_filename = uniqid() . '.' . $ext;
        $filepath = $upload_dir . $new_filename;

        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to upload file');
        }

        $upload_status = 'success';
        $upload_message = 'File uploaded successfully! Processing...';

    } catch (Exception $e) {
        $upload_status = 'error';
        $upload_message = $e->getMessage();
    }
}

?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>

<style>
    .upload-container {
        background: var(--bg-secondary);
        border: 2px dashed var(--primary);
        border-radius: var(--radius-lg);
        padding: var(--spacing-3xl);
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .upload-container:hover {
        background: var(--primary-light);
        border-color: var(--primary-dark);
    }

    .upload-icon {
        font-size: 3rem;
        margin-bottom: var(--spacing-lg);
    }

    .upload-text {
        color: var(--text-primary);
        font-size: var(--text-lg);
        font-weight: 600;
        margin-bottom: var(--spacing-sm);
    }

    .upload-subtext {
        color: var(--text-tertiary);
        font-size: var(--text-sm);
    }

    .file-input {
        display: none;
    }

    .upload-progress {
        width: 100%;
        height: 8px;
        background: var(--bg-tertiary);
        border-radius: 10px;
        overflow: hidden;
        margin-top: var(--spacing-lg);
    }

    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), var(--primary-light));
        width: 0%;
        transition: width 0.3s ease;
    }

    .alert {
        padding: var(--spacing-lg);
        border-radius: var(--radius-lg);
        margin-bottom: var(--spacing-lg);
    }

    .alert-success {
        background: rgba(34, 197, 94, 0.1);
        border: 1px solid var(--success);
        color: var(--success);
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid var(--danger);
        color: var(--danger);
    }

    .record-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: var(--spacing-2xl);
    }

    .record-table th {
        background: var(--bg-tertiary);
        padding: var(--spacing-md);
        text-align: left;
        font-weight: 600;
        color: var(--text-primary);
        border-bottom: 2px solid var(--border-color);
    }

    .record-table td {
        padding: var(--spacing-md);
        border-bottom: 1px solid var(--border-color);
    }

    .record-table tr:hover {
        background: var(--bg-tertiary);
    }

    .badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: var(--text-xs);
        font-weight: 600;
    }

    .badge-success {
        background: rgba(34, 197, 94, 0.2);
        color: var(--success);
    }

    .badge-error {
        background: rgba(239, 68, 68, 0.2);
        color: var(--danger);
    }

    .btn-secondary {
        background: var(--bg-tertiary);
        color: var(--text-primary);
    }

    .btn-secondary:hover {
        background: var(--border-color);
    }
</style>

<!-- Page Header -->
<div class="page-header mb-5">
    <h1 class="page-title">
        <i class="bi bi-cloud-upload"></i> Bulk Upload
    </h1>
    <p class="page-subtitle">Upload CSV or Excel files to bulk import students, teachers, or attendance data</p>
</div>

<!-- Status Messages -->
<?php if ($upload_status === 'success'): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($upload_message) ?>
    </div>
<?php elseif ($upload_status === 'error'): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($upload_message) ?>
    </div>
<?php endif; ?>

<!-- Upload Section -->
<div class="row mb-5">
    <div class="col-lg-8 mx-auto">
        <form id="uploadForm" enctype="multipart/form-data" method="POST">
            <div class="upload-container" id="dragZone">
                <div class="upload-icon">📁</div>
                <div class="upload-text">Drag & Drop your file here</div>
                <div class="upload-subtext">or click to select • CSV, XLSX, XLS • Max 5MB</div>
                <input type="file" id="fileInput" class="file-input" name="upload_file" accept=".csv,.xlsx,.xls" required>
            </div>
            <div class="upload-progress" id="progressContainer" style="display: none;">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <button type="submit" class="btn btn-primary mt-4" id="submitBtn" style="display: none;">
                <i class="bi bi-upload"></i> Upload File
            </button>
        </form>
    </div>
</div>

<!-- Sample Data Section -->
<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="chart-container">
            <h5 class="mb-4">
                <i class="bi bi-info-circle"></i> Upload Instructions
            </h5>
            
            <div class="mb-4">
                <h6>📋 Students Data Format:</h6>
                <table class="record-table">
                    <tr>
                        <th>student_code</th>
                        <th>name</th>
                        <th>email</th>
                        <th>phone</th>
                        <th>trade_id</th>
                        <th>status</th>
                    </tr>
                    <tr>
                        <td>S001</td>
                        <td>Ahmed Khan</td>
                        <td>ahmed@example.com</td>
                        <td>03001234567</td>
                        <td>1</td>
                        <td>1</td>
                    </tr>
                </table>
            </div>

            <div class="mb-4">
                <h6>👨‍🏫 Teachers Data Format:</h6>
                <table class="record-table">
                    <tr>
                        <th>emp_id</th>
                        <th>name</th>
                        <th>email</th>
                        <th>phone</th>
                        <th>status</th>
                    </tr>
                    <tr>
                        <td>E001</td>
                        <td>Dr. Hassan Ali</td>
                        <td>hassan@example.com</td>
                        <td>03001234567</td>
                        <td>1</td>
                    </tr>
                </table>
            </div>

            <div class="text-muted" style="font-size: var(--text-sm);">
                <i class="bi bi-lightbulb"></i> <strong>Tip:</strong> Make sure column headers match exactly. Use 1 for active, 0 for inactive.
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('dragZone').addEventListener('click', () => {
    document.getElementById('fileInput').click();
});

['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    document.getElementById('dragZone').addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    document.getElementById('dragZone').addEventListener(eventName, highlight, false);
});

['dragleave', 'drop'].forEach(eventName => {
    document.getElementById('dragZone').addEventListener(eventName, unhighlight, false);
});

function highlight(e) {
    document.getElementById('dragZone').style.borderColor = 'var(--primary-dark)';
    document.getElementById('dragZone').style.background = 'var(--primary-light)';
}

function unhighlight(e) {
    document.getElementById('dragZone').style.borderColor = 'var(--primary)';
    document.getElementById('dragZone').style.background = 'var(--bg-secondary)';
}

document.getElementById('dragZone').addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    document.getElementById('fileInput').files = files;
    document.getElementById('submitBtn').style.display = 'block';
}

document.getElementById('fileInput').addEventListener('change', function() {
    if (this.files.length > 0) {
        document.getElementById('submitBtn').style.display = 'block';
    }
});

document.getElementById('uploadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    
    progressContainer.style.display = 'block';
    progressBar.style.width = '0%';

    const xhr = new XMLHttpRequest();
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            progressBar.style.width = percentComplete + '%';
        }
    });

    xhr.addEventListener('load', function() {
        if (xhr.status === 200) {
            window.location.reload();
        } else {
            progressContainer.style.display = 'none';
        }
    });

    xhr.open('POST', window.location.href);
    xhr.send(formData);
});
</script>

<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
