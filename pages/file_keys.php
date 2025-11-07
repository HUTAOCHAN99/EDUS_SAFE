<?php
// pages/file_keys.php - UNTUK DOSEN MELIHAT KEYS
require_once '../includes/auth.php';
require_once '../includes/file_key_manager.php';
Auth::requireLogin();

// Hanya dosen yang bisa akses halaman ini
if ($_SESSION['role'] !== 'dosen') {
    header('Location: file_download_decrypt.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_files = FileKeyManager::getUserFiles($user_id);

// Highlight file jika ada parameter
$highlight_file = $_GET['highlight'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My File Keys - SecureFile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #fd7e14 0%, #e74a3b 100%); color: white; padding: 30px; text-align: center; }
        .nav { margin-top: 15px; }
        .nav a { color: white; text-decoration: none; margin: 0 10px; padding: 8px 16px; border: 2px solid rgba(255,255,255,0.3); border-radius: 25px; transition: all 0.3s ease; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .content { padding: 30px; }
        .warning-box { background: #fff3cd; border: 2px solid #ffc107; border-radius: 10px; padding: 20px; margin-bottom: 30px; }
        .key-item { border: 1px solid #e9ecef; padding: 20px; margin-bottom: 20px; border-radius: 10px; transition: all 0.3s ease; }
        .key-item.highlighted { border-color: #fd7e14; background: #fff3cd; box-shadow: 0 0 0 3px rgba(253, 126, 20, 0.1); }
        .key-value { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; font-family: 'Courier New', monospace; word-break: break-all; }
        .btn { background: #fd7e14; color: white; padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .file-info { background: #e7f3ff; padding: 10px 15px; border-radius: 5px; margin: 10px 0; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .share-instruction { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔑 My File Keys - DOSEN</h1>
            <div class="nav">
                <a href="dashboard.php">← Dashboard</a>
                <a href="file_upload_encrypt.php">⬆️ Upload File</a>
                <a href="file_manager.php">📁 File Manager</a>
                <a href="file_download_decrypt.php">⬇️ Download File</a>
            </div>
        </div>

        <div class="content">
            <div class="warning-box">
                <h3>⚠️ PENTING: KELOLA KEYS DENGAN AMAN</h3>
                <p><strong>Sebagai dosen, Anda bertanggung jawab untuk membagikan encryption keys kepada mahasiswa.</strong></p>
                <ul style="margin-left: 20px; margin-top: 10px; line-height: 1.6;">
                    <li>Bagikan keys <strong>HANYA kepada mahasiswa yang berhak</strong></li>
                    <li>Keys <strong>TIDAK DAPAT DIPULIHKAN</strong> jika hilang</li>
                    <li>Simpan keys di tempat yang aman</li>
                    <li>Setiap file ujian memiliki key yang unik</li>
                </ul>
            </div>

            <?php if (empty($user_files)): ?>
                <div class="empty-state">
                    <h2>📭 Belum ada file ujian</h2>
                    <p>Upload file ujian pertama Anda untuk mendapatkan encryption key</p>
                    <a href="file_upload_encrypt.php" class="btn" style="padding: 12px 24px; margin-top: 15px;">
                        ⬆️ Upload File Ujian Pertama
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($user_files as $file): ?>
                    <div class="key-item <?= $file['file_id'] === $highlight_file ? 'highlighted' : '' ?>" id="file-<?= $file['file_id'] ?>">
                        <h3>📄 <?= htmlspecialchars($file['file_name']) ?></h3>
                        
                        <div class="file-info">
                            <strong>📊 Info File Ujian:</strong><br>
                            - File ID: <?= $file['file_id'] ?><br>
                            - Size: <?= number_format($file['file_size']) ?> bytes<br>
                            - Uploaded: <?= date('d M Y H:i', strtotime($file['created_at'])) ?><br>
                            - Total Downloads: <?= $file['download_count'] ?><br>
                            <?php if ($file['last_downloaded']): ?>
                                - Last Download: <?= date('d M Y H:i', strtotime($file['last_downloaded'])) ?>
                            <?php endif; ?>
                        </div>

                        <div class="share-instruction">
                            <strong>📋 Cara Berbagi dengan Mahasiswa:</strong><br>
                            1. Berikan <strong>Nama File</strong>: <?= htmlspecialchars($file['file_name']) ?><br>
                            2. Berikan <strong>Encryption Key</strong> di bawah ini kepada mahasiswa
                        </div>

                        <div style="margin: 15px 0;">
                            <strong>🔑 ENCRYPTION KEY (Berikan kepada mahasiswa):</strong>
                            <div class="key-value" id="key-<?= $file['file_id'] ?>">
                                <!-- Key akan di-load via JavaScript untuk keamanan -->
                                <em>Klik tombol "Show Key" untuk menampilkan encryption key</em>
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button onclick="showKey('<?= $file['file_id'] ?>')" class="btn">👁️ Show Key</button>
                            <button onclick="copyKey('<?= $file['file_id'] ?>')" class="btn" style="background: #28a745;">📋 Copy Key</button>
                            <button onclick="hideKey('<?= $file['file_id'] ?>')" class="btn" style="background: #6c757d;">🙈 Hide Key</button>
                            <a href="file_download_decrypt.php" class="btn" style="background: #007bff;">⬇️ Download File</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Simpan keys dalam JavaScript (dalam real application, ini harus dari API yang aman)
        const fileKeys = {
            <?php foreach ($user_files as $file): ?>
                '<?= $file['file_id'] ?>': '<?= bin2hex(FileKeyManager::getFileKey($file['file_id'], $user_id)) ?>',
            <?php endforeach; ?>
        };

        function showKey(fileId) {
            const keyElement = document.getElementById('key-' + fileId);
            if (fileKeys[fileId]) {
                keyElement.innerHTML = '<strong style="color: #28a745; font-size: 16px;">' + fileKeys[fileId] + '</strong>';
            } else {
                keyElement.innerHTML = '<span style="color: #dc3545;">Key tidak ditemukan</span>';
            }
        }

        function hideKey(fileId) {
            const keyElement = document.getElementById('key-' + fileId);
            keyElement.innerHTML = '<em>Klik tombol "Show Key" untuk menampilkan encryption key</em>';
        }

        function copyKey(fileId) {
            if (!fileKeys[fileId]) {
                alert('Key tidak ditemukan. Tampilkan key terlebih dahulu.');
                return;
            }

            navigator.clipboard.writeText(fileKeys[fileId]).then(() => {
                alert('✅ Key berhasil disalin ke clipboard! Berikan key ini kepada mahasiswa.');
            }).catch(err => {
                alert('❌ Gagal menyalin key: ' + err);
            });
        }

        function hideKey(fileId) {
            const keyElement = document.getElementById('key-' + fileId);
            keyElement.innerHTML = '<em>Klik tombol "Show Key" untuk menampilkan encryption key</em>';
        }
        // Auto-show key jika di-highlight
        <?php if ($highlight_file): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showKey('<?= $highlight_file ?>');
                document.getElementById('file-<?= $highlight_file ?>').scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'center'
                });
            });
        <?php endif; ?>
    </script>
</body>
</html>