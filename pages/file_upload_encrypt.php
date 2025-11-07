<?php
// pages/file_upload_encrypt.php - UNTUK DOSEN UPLOAD FILE
require_once '../includes/auth.php';
require_once '../includes/file_encryption_engine.php';
require_once '../includes/file_key_manager.php';
require_once '../config/file_encryption_config.php';
Auth::requireLogin();

// Hanya dosen yang bisa upload file
if ($_SESSION['role'] !== 'dosen') {
    header('Location: file_download_decrypt.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$error = '';
$success = '';
$generated_key = '';
$file_info = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $file_description = trim($_POST['file_description'] ?? '');
    
    if (empty($file_description)) {
        $error = "Harap isi deskripsi file ujian";
    } elseif (!isset($_FILES['file_upload']) || $_FILES['file_upload']['error'] !== UPLOAD_ERR_OK) {
        $error = "Harap pilih file ujian untuk diupload";
    } else {
        $uploaded_file = $_FILES['file_upload'];
        
        // Validasi file
        if ($uploaded_file['size'] > FILE_MAX_SIZE) {
            $error = "Ukuran file terlalu besar. Maksimal " . (FILE_MAX_SIZE / 1024 / 1024) . "MB.";
        } elseif ($uploaded_file['size'] == 0) {
            $error = "File tidak boleh kosong";
        } else {
            try {
                // Buat folder uploads jika belum ada
                $upload_dir = FILE_UPLOAD_DIR;
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Generate unique file ID dan encryption key
                $file_id = uniqid('ujian_', true);
                $encryption_key = FileEncryptionEngine::generateKey();
                $generated_key = bin2hex($encryption_key); // Tampilkan ke dosen
                
                // Path file
                $original_filename = $uploaded_file['name'];
                $encrypted_filename = $file_id . '.encrypted';
                $encrypted_path = $upload_dir . $encrypted_filename;
                
                // Pindahkan file uploaded temporary
                $temp_path = $upload_dir . $file_id . '_temp';
                if (!move_uploaded_file($uploaded_file['tmp_name'], $temp_path)) {
                    throw new Exception("Gagal mengupload file");
                }
                
                // Enkripsi file
                $file_info = FileEncryptionEngine::encryptFile($temp_path, $encrypted_path, $encryption_key);
                
                // Hapus file temporary
                unlink($temp_path);
                
                // Simpan key ke database (dienkripsi)
                FileKeyManager::saveFileKey(
                    $file_id, 
                    $encryption_key, 
                    $user_id, 
                    $original_filename,
                    $uploaded_file['size']
                );
                
                $success = "File ujian berhasil dienkripsi dan disimpan!";
                
            } catch (Exception $e) {
                $error = "Error: " . $e->getMessage();
                // Clean up
                if (isset($temp_path) && file_exists($temp_path)) unlink($temp_path);
                if (isset($encrypted_path) && file_exists($encrypted_path)) unlink($encrypted_path);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload File Ujian - SecureFile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center; }
        .nav { margin-top: 15px; }
        .nav a { color: white; text-decoration: none; margin: 0 10px; padding: 8px 16px; border: 2px solid rgba(255,255,255,0.3); border-radius: 25px; transition: all 0.3s ease; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .content { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #495057; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; transition: all 0.3s ease; }
        .form-group input:focus, .form-group textarea:focus { border-color: #28a745; box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1); outline: none; }
        .btn { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 12px 30px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 600; transition: all 0.3s ease; width: 100%; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3); }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745; }
        .key-display { background: #e7f3ff; border: 2px solid #007bff; border-radius: 10px; padding: 20px; margin: 15px 0; }
        .info-box { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .file-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .role-info { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Upload File Ujian - DOSEN</h1>
            <div class="nav">
                <a href="dashboard.php">← Dashboard</a>
                <a href="file_manager.php">📁 File Manager</a>
                <a href="file_keys.php">🔑 My Keys</a>
                <a href="file_download_decrypt.php">⬇️ Download File</a>
            </div>
        </div>

        <div class="content">
            <div class="role-info">
                <strong>👨‍🏫 Anda login sebagai DOSEN</strong>
                <p style="margin-top: 8px; margin-bottom: 0;">Anda dapat mengupload file ujian yang akan dienkripsi dan dibagikan kepada mahasiswa.</p>
            </div>

            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success">
                    <h3>✅ File Ujian Berhasil Dienkripsi!</h3>
                    
                    <?php if (!empty($file_info)): ?>
                        <div class="file-info">
                            <strong>📊 Info File Ujian:</strong><br>
                            - Ukuran Asli: <?= number_format($file_info['original_size']) ?> bytes<br>
                            - Ukuran Terenkripsi: <?= number_format($file_info['encrypted_size']) ?> bytes<br>
                            - Algoritma: <?= htmlspecialchars($file_info['algorithm']) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="key-display">
                        <strong>🔑 ENCRYPTION KEY (Berikan kepada mahasiswa):</strong><br>
                        <code style="font-size: 16px; background: white; padding: 10px; border-radius: 5px; display: block; margin: 10px 0; word-break: break-all; font-family: 'Courier New', monospace;">
                            <?= htmlspecialchars($generated_key) ?>
                        </code>
                        <small style="color: #dc3545; font-weight: bold;">
                            ⚠️ SIMPAN KEY INI! Key diperlukan untuk mendownload file ujian dan TIDAK DAPAT DIPULIHKAN jika hilang.
                        </small>
                        <div style="margin-top: 10px;">
                            <a href="file_keys.php?highlight=<?= $file_id ?>" class="btn" style="background: #fd7e14; width: auto;">
                                📋 Kelola Keys di My Keys
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>📝 Deskripsi File Ujian:</label>
                    <input type="text" name="file_description" placeholder="Contoh: Ujian Mid Semester Matematika Diskrit - 2024" value="<?= htmlspecialchars($_POST['file_description'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label>📁 Pilih File Ujian:</label>
                    <input type="file" name="file_upload" required>
                    <small style="color: #6c757d;">Maksimal <?= (FILE_MAX_SIZE / 1024 / 1024) ?>MB - File ujian dalam format PDF, DOC, ZIP, dll.</small>
                </div>

                <div class="info-box">
                    <h4>🔐 Sistem Keamanan File Ujian</h4>
                    <p><strong>File ujian Anda dilindungi dengan:</strong></p>
                    <ul style="margin-left: 20px; line-height: 1.6;">
                        <li><strong>ChaCha20-Poly1305</strong> - Enkripsi authenticated yang sangat cepat dan aman</li>
                        <li><strong>HMAC-SHA512</strong> - Verifikasi integritas file 512-bit</li>
                        <li><strong>Key 256-bit</strong> - Kunci enkripsi yang unik untuk setiap file</li>
                        <li><strong>Kontrol Akses</strong> - Hanya mahasiswa dengan encryption key yang bisa download</li>
                    </ul>
                    
                    <p style="margin-top: 15px; font-weight: bold;">
                        📋 <strong>Proses:</strong> Upload file → Dapatkan encryption key → Bagikan key ke mahasiswa → Mahasiswa download dengan key
                    </p>
                </div>

                <button type="submit" name="upload_file" class="btn">
                    🔒 Upload & Encrypt File Ujian
                </button>
            </form>
        </div>
    </div>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const fileInput = document.querySelector('input[type="file"]');
            const file = fileInput.files[0];
            
            if (!file) {
                e.preventDefault();
                alert('Harap pilih file ujian terlebih dahulu.');
                return false;
            }
            
            if (file.size > <?= FILE_MAX_SIZE ?>) {
                e.preventDefault();
                alert('Ukuran file terlalu besar. Maksimal <?= (FILE_MAX_SIZE / 1024 / 1024) ?>MB.');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>