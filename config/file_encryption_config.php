<?php
// config/file_encryption_config.php - CONFIGURASI ENKRIPSI FILE
require_once '../includes/file_encryption_engine.php';

// ⚠️ MASTER KEY UNTUK ENKRIPSI KEY DI DATABASE
// Generate dengan: bin2hex(FileEncryptionEngine::generateMasterKey())
// JANGAN COMMIT FILE INI KE REPOSITORY!

$FILE_ENCRYPTION_MASTER_KEY = hex2bin('a1b2c3d4e5f67890123456789012345678901234567890123456789012345678');

// Validasi master key
if (strlen($FILE_ENCRYPTION_MASTER_KEY) !== 32) {
    die("❌ ERROR: Master key harus 32 bytes (256-bit)");
}

// Cek support ChaCha20-Poly1305
if (!FileEncryptionEngine::isSupported()) {
    die("❌ ERROR: ChaCha20-Poly1305 tidak didukung di server ini. Update OpenSSL ke versi terbaru.");
}

// Konstanta untuk aplikasi
define('FILE_ENCRYPTION_ALGORITHM', 'ChaCha20-Poly1305');
define('FILE_HMAC_ALGORITHM', 'SHA512');
define('FILE_KEY_LENGTH', 32);
define('FILE_MAX_SIZE', 100 * 1024 * 1024); // 100MB
define('FILE_UPLOAD_DIR', '../uploads/encrypted_files/');

// Algorithm info
$FILE_ALGORITHM_INFO = FileEncryptionEngine::getAlgorithmInfo();

// Log info
error_log("File Encryption System Initialized: " . FILE_ENCRYPTION_ALGORITHM . " + " . FILE_HMAC_ALGORITHM);
?>