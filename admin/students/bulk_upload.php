<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

$step = 1;
$preview_data = [];
$stats = ['total' => 0, 'valid' => 0, 'errors' => 0];

// Fetch trades for validation
$trades = $pdo->query("SELECT id, trade_name FROM trades WHERE status = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$trade_names = array_map('strtolower', $trades); // lowercase trade names to trade IDs

// Fetch existing student codes to check for duplicates
$existing_codes = $pdo->query("SELECT student_code FROM students")->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    if (isset($_POST['upload'])) {
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
            $file = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($file, "r");
            if ($handle !== FALSE) {
                $header = fgetcsv($handle, 1000, ","); // Skip header
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    if (count($data) < 4) continue; // Skip malformed rows
                    
                    $student_code = trim($data[0] ?? '');
                    $name = trim($data[1] ?? '');
                    $email = trim($data[2] ?? '');
                    $trade_name_input = trim($data[3] ?? '');
                    
                    $error = [];
                    $trade_id = null;
                    
                    if (empty($student_code)) $error[] = "Missing Student Code";
                    if (empty($name)) $error[] = "Missing Name";
                    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error[] = "Invalid Email";
                    
                    if (empty($trade_name_input)) {
                        $error[] = "Missing Trade";
                    } else {
                        // Find trade ID
                        $found_trade_id = array_search(strtolower($trade_name_input), $trade_names);
                        if ($found_trade_id !== false) {
                            $trade_id = $found_trade_id;
                        } else {
                            $error[] = "Invalid Trade";
                        }
                    }
                    
                    if (in_array($student_code, $existing_codes)) {
                        $error[] = "Duplicate Student Code";
                    }
                    
                    $is_valid = empty($error);
                    
                    $preview_data[] = [
                        'student_code' => $student_code,
                        'name' => $name,
                        'email' => $email,
                        'trade_name' => $trade_name_input,
                        'trade_id' => $trade_id,
                        'is_valid' => $is_valid,
                        'errors' => implode(", ", $error)
                    ];
                    
                    $stats['total']++;
                    if ($is_valid) {
                        $stats['valid']++;
                    } else {
                        $stats['errors']++;
                    }
                }
                fclose($handle);
                
                $_SESSION['bulk_upload_data'] = $preview_data;
                $step = 2; // Preview Step
            }
        } else {
            set_flash_message('danger', 'Please upload a valid CSV file.');
        }
    } elseif (isset($_POST['import'])) {
        $preview_data = $_SESSION['bulk_upload_data'] ?? [];
        if (!empty($preview_data)) {
            $imported = 0;
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO students (student_code, name, email, trade_id, status) VALUES (?, ?, ?, ?, 1)");
                
                foreach ($preview_data as $row) {
                    if ($row['is_valid']) {
                        $stmt->execute([$row['student_code'], $row['name'], $row['email'], $row['trade_id']]);
                        $imported++;
                    }
                }
                $pdo->commit();
                log_activity($pdo, $_SESSION['user_id'], 'Bulk Upload Students', "Imported $imported students");
                set_flash_message('success', "Successfully imported $imported students.");
                unset($_SESSION['bulk_upload_data']);
                redirect('index.php');
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
                set_flash_message('danger', 'An error occurred during import.');
            }
        }
    }
}

require_once $base_path . '/includes/header.php';
require_once $base_path . '/includes/sidebar.php';
require_once $base_path . '/includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4">Bulk Upload Students</h2>
        <?php display_flash_message(); ?>
        
        <?php if ($step == 1): ?>
        <div class="card w-50">
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="mb-3">
                        <label class="form-label">Upload CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <small class="text-muted">Format: Student Code, Name, Email, Trade Name</small>
                    </div>
                    <button type="submit" name="upload" class="btn btn-primary"><i class="fas fa-upload"></i> Upload & Preview</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php elseif ($step == 2): ?>
        <div class="card mb-4">
            <div class="card-body bg-light">
                <h5 class="card-title">Import Summary</h5>
                <p class="mb-1">Total Rows: <strong><?= $stats['total'] ?></strong></p>
                <p class="mb-1 text-success">Valid Rows: <strong><?= $stats['valid'] ?></strong></p>
                <p class="mb-0 text-danger">Errors: <strong><?= $stats['errors'] ?></strong></p>
                
                <form action="" method="POST" class="mt-3">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <button type="submit" name="import" class="btn btn-success" <?= $stats['valid'] == 0 ? 'disabled' : '' ?>>Import Valid Rows</button>
                    <a href="bulk_upload.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Student Code</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Trade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview_data as $row): ?>
                        <tr class="<?= $row['is_valid'] ? '' : 'table-danger' ?>">
                            <td><?= htmlspecialchars($row['student_code']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['trade_name']) ?></td>
                            <td>
                                <?php if ($row['is_valid']): ?>
                                    <span class="badge bg-success">Valid</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Invalid: <?= htmlspecialchars($row['errors']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>
