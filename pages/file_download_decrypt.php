<?php
// pages/file_download_decrypt.php - UNTUK MAHASISWA DOWNLOAD FILE
require_once '../includes/auth.php';
require_once '../includes/file_encryption_engine.php';
require_once '../includes/file_key_manager.php';
require_once '../config/file_encryption_config.php';
Auth::requireLogin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$error = '';
$success = '';
$file_info = null;

// Get ALL files untuk dropdown
$all_files = FileKeyManager::getAllFiles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['decrypt_file'])) {
        $file_id = $_POST['file_id'] ?? '';
        $encryption_key = trim($_POST['encryption_key'] ?? '');
        
        if (empty($file_id)) {
            $error = "Pilih file terlebih dahulu";
        } elseif (empty($encryption_key)) {
            $error = "Masukkan encryption key";
        } else {
            try {
                // Validasi key format
                $encryption_key = strtolower($encryption_key); // Convert ke lowercase untuk konsistensi
                if (strlen($encryption_key) !== 64 || !ctype_xdigit($encryption_key)) {
                    throw new Exception("Format key tidak valid. Key harus 64 karakter hexadecimal.");
                }
                
                // DEBUG: Tampilkan key yang diinput
                error_log("Key yang diinput: " . $encryption_key);
                
                $encryption_key_bin = hex2bin($encryption_key);
                
                // Dapatkan info file
                $file_info = FileKeyManager::getFileInfo($file_id);
                if (!$file_info) {
                    throw new Exception("File tidak ditemukan");
                }
                
                // DEBUG: Tampilkan info file
                error_log("File info: " . print_r($file_info, true));
                
                $encrypted_path = FILE_UPLOAD_DIR . $file_id . '.encrypted';
                if (!file_exists($encrypted_path)) {
                    throw new Exception("File terenkripsi tidak ditemukan di server");
                }
                
                // Generate temporary output path
                $temp_output = FILE_UPLOAD_DIR . 'temp_' . $file_id . '_' . time() . '_' . $file_info['file_name'];
                
                // DEBUG: Coba baca file encrypted
                $encrypted_file_size = filesize($encrypted_path);
                error_log("Encrypted file size: " . $encrypted_file_size);
                
                // Dekripsi file
                $decrypt_info = FileEncryptionEngine::decryptFile($encrypted_path, $temp_output, $encryption_key_bin);
                
                // Update download count
                FileKeyManager::updateFileInfo($file_id, [
                    'download_count' => $file_info['download_count'] + 1,
                    'last_downloaded' => date('Y-m-d H:i:s')
                ]);
                
                // Set headers untuk download
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $file_info['file_name'] . '"');
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($temp_output));
                
                readfile($temp_output);
                unlink($temp_output);
                exit;
                
            } catch (Exception $e) {
                $error = "Dekripsi gagal: " . $e->getMessage();
                // DEBUG: Log error detail
                error_log("Decryption error: " . $e->getMessage());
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
    <title>Download & Decrypt File - SecureFile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 30px; text-align: center; }
        .nav { margin-top: 15px; }
        .nav a { color: white; text-decoration: none; margin: 0 10px; padding: 8px 16px; border: 2px solid rgba(255,255,255,0.3); border-radius: 25px; transition: all 0.3s ease; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .content { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #495057; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { border-color: #007bff; box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1); outline: none; }
        .btn { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 12px 30px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 600; transition: all 0.3s ease; width: 100%; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0, 123, 255, 0.3); }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745; }
        .info-box { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .file-item { border: 1px solid #e9ecef; padding: 15px; margin-bottom: 10px; border-radius: 8px; background: #f8f9fa; }
        .file-owner { background: #e7f3ff; border-left: 4px solid #007bff; }
        .role-badge { background: #6c757d; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8em; margin-left: 8px; }
        .dosen-badge { background: #dc3545; }
        .mahasiswa-badge { background: #28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔓 Download & Decrypt File</h1>
            <div class="nav">
                <a href="dashboard.php">← Dashboard</a>
                <?php if ($user_role === 'dosen'): ?>
                    <a href="file_upload_encrypt.php">⬆️ Upload File</a>
                    <a href="file_manager.php">📁 File Manager</a>
                    <a href="file_keys.php">🔑 My Keys</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="content">
            <!-- Info Role -->
            <div style="background: #e7f3ff; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #007bff;">
                <strong>👤 Anda login sebagai: 
                    <span class="role-badge <?= $user_role === 'dosen' ? 'dosen-badge' : 'mahasiswa-badge' ?>">
                        <?= strtoupper($user_role) ?>
                    </span>
                </strong>
                <?php if ($user_role === 'mahasiswa'): ?>
                    <p style="margin-top: 8px; margin-bottom: 0;">Anda dapat mendownload file ujian dengan memasukkan encryption key dari dosen.</p>
                <?php else: ?>
                    <p style="margin-top: 8px; margin-bottom: 0;">Anda dapat mengupload file dan membagikan key kepada mahasiswa.</p>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>📁 Pilih File Ujian:</label>
                    <select name="file_id" required>
                        <option value="">Pilih file ujian...</option>
                        <?php foreach ($all_files as $file): ?>
                            <?php 
                            $is_owner = ($file['user_id'] == $user_id);
                            $owner_badge = $is_owner ? ' 👤 (File Anda)' : '';
                            ?>
                            <option value="<?= $file['file_id'] ?>" 
                                    data-size="<?= $file['file_size'] ?>"
                                    data-downloads="<?= $file['download_count'] ?>">
                                <?= htmlspecialchars($file['file_name']) ?> 
                                (<?= number_format($file['file_size']) ?> bytes)
                                <?= $owner_badge ?>
                                - Downloads: <?= $file['download_count'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($all_files)): ?>
                        <small style="color: #dc3545;">Tidak ada file ujian yang tersedia.</small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label>🔑 Encryption Key dari Dosen:</label>
                    <input type="text" name="encryption_key" placeholder="Masukkan 64 karakter encryption key dari dosen..." required maxlength="64" pattern="[a-fA-F0-9]{64}">
                    <small style="color: #6c757d;">Minta encryption key kepada dosen yang mengupload file</small>
                </div>

                <div class="info-box">
                    <h4>📋 Cara Download File Ujian:</h4>
                    <ol style="margin-left: 20px; line-height: 1.6;">
                        <li><strong>Pilih file ujian</strong> yang ingin didownload</li>
                        <li><strong>Dapatkan encryption key</strong> dari dosen pengampu</li>
                        <li><strong>Masukkan encryption key</strong> yang diberikan (64 karakter hexadecimal)</li>
                        <li><strong>Klik tombol "Download & Decrypt File"</strong></li>
                        <li>File ujian akan terdownload secara otomatis setelah didekripsi</li>
                    </ol>
                    
                    <p style="margin-top: 15px; font-weight: bold; color: #856404;">
                        🔒 <strong>Keamanan:</strong> File hanya bisa didekripsi dengan encryption key yang benar dari dosen. 
                        Tanpa key yang tepat, file tidak dapat dibuka.
                    </p>
                </div>

                <button type="submit" name="decrypt_file" class="btn">
                    ⬇️ Download & Decrypt File Ujian
                </button>
            </form>

            <?php if (!empty($all_files)): ?>
                <div style="margin-top: 30px;">
                    <h3>📂 Semua File Ujian Tersedia</h3>
                    <p><small>File dengan border biru adalah file yang Anda upload</small></p>
                    
                    <?php foreach ($all_files as $file): ?>
                        <?php $is_owner = ($file['user_id'] == $user_id); ?>
                        <div class="file-item <?= $is_owner ? 'file-owner' : '' ?>">
                            <strong>
                                <?= htmlspecialchars($file['file_name']) ?>
                                <?php if ($is_owner): ?>
                                    <span style="color: #007bff;">👤 (File Anda)</span>
                                <?php endif; ?>
                            </strong><br>
                            <small>
                                📏 <strong>Size:</strong> <?= number_format($file['file_size']) ?> bytes | 
                                👤 <strong>Uploader ID:</strong> <?= $file['user_id'] ?> | 
                                📥 <strong>Downloads:</strong> <?= $file['download_count'] ?> | 
                                📅 <strong>Upload:</strong> <?= date('d M Y H:i', strtotime($file['created_at'])) ?>
                                <?php if ($file['last_downloaded']): ?>
                                    | ⏰ <strong>Last Download:</strong> <?= date('d M Y H:i', strtotime($file['last_downloaded'])) ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

   <script>
    // Auto-format key input - HILANGKAN CONVERT TO UPPERCASE
    document.querySelector('input[name="encryption_key"]').addEventListener('input', function(e) {
        // Hanya allow hexadecimal characters TANPA uppercase
        this.value = this.value.replace(/[^a-fA-F0-9]/g, '');
        
        // Update placeholder jika sudah mulai mengetik
        if (this.value.length > 0) {
            this.setAttribute('placeholder', this.value.length + '/64 karakter...');
        } else {
            this.setAttribute('placeholder', 'Masukkan 64 karakter encryption key dari dosen...');
        }
    });

    // Validasi sebelum submit
    document.querySelector('form').addEventListener('submit', function(e) {
        const keyInput = document.querySelector('input[name="encryption_key"]');
        if (keyInput.value.length !== 64) {
            alert('Encryption key harus tepat 64 karakter hexadecimal!');
            e.preventDefault();
            keyInput.focus();
        }
    });
</script>
</body>
</html>