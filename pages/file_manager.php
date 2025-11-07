<?php
// pages/file_manager.php - UNTUK DOSEN MANAGER FILE
require_once '../includes/auth.php';
require_once '../includes/file_key_manager.php';
Auth::requireLogin();

// Hanya dosen yang bisa akses halaman ini
if ($_SESSION['role'] !== 'dosen') {
    header('Location: file_download_decrypt.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user files (hanya file dosen sendiri)
$user_files = FileKeyManager::getUserFiles($user_id);

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    $file_id = $_POST['file_id'] ?? '';
    
    if (empty($file_id)) {
        $error = "File ID tidak valid";
    } else {
        try {
            // Hapus file encrypted dari server
            $encrypted_path = FILE_UPLOAD_DIR . $file_id . '.encrypted';
            if (file_exists($encrypted_path)) {
                unlink($encrypted_path);
            }
            
            // Hapus dari database
            if (FileKeyManager::deleteFile($file_id, $user_id)) {
                $success = "File berhasil dihapus";
                // Refresh file list
                $user_files = FileKeyManager::getUserFiles($user_id);
            } else {
                throw new Exception("Gagal menghapus file dari database");
            }
            
        } catch (Exception $e) {
            $error = "Error menghapus file: " . $e->getMessage();
        }
    }
}

// Calculate statistics
$total_files = count($user_files);
$total_size = 0;
$total_downloads = 0;

foreach ($user_files as $file) {
    $total_size += $file['file_size'];
    $total_downloads += $file['download_count'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Manager - SecureFile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); color: white; padding: 30px; text-align: center; }
        .nav { margin-top: 15px; }
        .nav a { color: white; text-decoration: none; margin: 0 10px; padding: 8px 16px; border: 2px solid rgba(255,255,255,0.3); border-radius: 25px; transition: all 0.3s ease; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .content { padding: 30px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 20px; border-radius: 10px; text-align: center; border-left: 4px solid #6f42c1; }
        .stat-number { font-size: 2rem; font-weight: bold; color: #6f42c1; }
        .stat-label { color: #6c757d; font-size: 0.9rem; }
        .file-table { width: 100%; border-collapse: collapse; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .file-table th, .file-table td { padding: 15px; text-align: left; border-bottom: 1px solid #e9ecef; }
        .file-table th { background: #f8f9fa; font-weight: 600; color: #495057; }
        .file-table tr:hover { background: #f8f9fa; }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; text-align: center; }
        .btn-download { background: #28a745; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-keys { background: #ffc107; color: #212529; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .role-info { background: #e7f3ff; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📁 File Manager - DOSEN</h1>
            <div class="nav">
                <a href="dashboard.php">← Dashboard</a>
                <a href="file_upload_encrypt.php">⬆️ Upload File</a>
                <a href="file_download_decrypt.php">⬇️ Download File</a>
                <a href="file_keys.php">🔑 My Keys</a>
            </div>
        </div>

        <div class="content">
            <div class="role-info">
                <strong>👨‍🏫 File Manager untuk DOSEN</strong>
                <p style="margin-top: 8px; margin-bottom: 0;">Kelola semua file ujian yang Anda upload. File akan muncul di halaman download untuk mahasiswa.</p>
            </div>

            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $total_files ?></div>
                    <div class="stat-label">Total File Ujian</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($total_size) ?></div>
                    <div class="stat-label">Total Size (bytes)</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $total_downloads ?></div>
                    <div class="stat-label">Total Downloads</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count(array_filter($user_files, function($f) { return $f['download_count'] > 0; })) ?></div>
                    <div class="stat-label">Files Downloaded</div>
                </div>
            </div>

            <!-- File Table -->
            <?php if (empty($user_files)): ?>
                <div class="empty-state">
                    <h2>📭 Belum ada file ujian</h2>
                    <p>Upload file ujian pertama Anda untuk mulai menggunakan sistem</p>
                    <a href="file_upload_encrypt.php" class="btn" style="background: #28a745; color: white; padding: 12px 24px; margin-top: 15px;">
                        ⬆️ Upload File Ujian Pertama
                    </a>
                </div>
            <?php else: ?>
                <table class="file-table">
                    <thead>
                        <tr>
                            <th>Nama File Ujian</th>
                            <th>Ukuran</th>
                            <th>Downloads</th>
                            <th>Upload Date</th>
                            <th>Last Download</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($user_files as $file): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($file['file_name']) ?></strong><br>
                                    <small style="color: #6c757d;">ID: <?= $file['file_id'] ?></small>
                                </td>
                                <td><?= number_format($file['file_size']) ?> bytes</td>
                                <td>
                                    <span style="font-weight: bold; color: <?= $file['download_count'] > 0 ? '#28a745' : '#6c757d' ?>">
                                        <?= $file['download_count'] ?>
                                    </span>
                                </td>
                                <td><?= date('d M Y H:i', strtotime($file['created_at'])) ?></td>
                                <td>
                                    <?php if ($file['last_downloaded']): ?>
                                        <?= date('d M Y H:i', strtotime($file['last_downloaded'])) ?>
                                    <?php else: ?>
                                        <span style="color: #6c757d;">Belum didownload</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <a href="file_download_decrypt.php" class="btn btn-download">⬇️ Download</a>
                                        <a href="file_keys.php?highlight=<?= $file['file_id'] ?>" class="btn btn-keys">🔑 Key</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus file ujian <?= htmlspecialchars($file['file_name']) ?>? Tindakan ini tidak dapat dibatalkan!')">
                                            <input type="hidden" name="file_id" value="<?= $file['file_id'] ?>">
                                            <button type="submit" name="delete_file" class="btn btn-delete">🗑️ Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>