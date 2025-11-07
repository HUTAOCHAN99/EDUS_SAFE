<?php
// includes/file_encryption_engine.php - CHACHA20-POLY1305 + HMAC-SHA512
class FileEncryptionEngine {
    
    private static $ALGORITHM = 'chacha20-poly1305';
    private static $HMAC_ALGORITHM = 'sha512';
    private static $KEY_ALGORITHM = 'aes-256-cbc';
    
    /**
     * Enkripsi file dengan ChaCha20-Poly1305 + HMAC-SHA512
     */
    public static function encryptFile($inputPath, $outputPath, $key) {
        // Validasi file
        if (!file_exists($inputPath)) {
            throw new Exception("❌ File tidak ditemukan: $inputPath");
        }
        
        // Generate random nonce (24 bytes untuk ChaCha20)
        $nonce = random_bytes(24);
        
        // Derive encryption key dari user key
        $encryptionKey = hash_hkdf('sha256', $key, 32, 'file-encryption');
        
        // Baca file content
        $fileContent = file_get_contents($inputPath);
        if ($fileContent === false) {
            throw new Exception("❌ Gagal membaca file: $inputPath");
        }
        
        // Enkripsi dengan ChaCha20-Poly1305
        $encrypted = openssl_encrypt(
            $fileContent,
            self::$ALGORITHM,
            $encryptionKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );
        
        if ($encrypted === false) {
            throw new Exception("❌ Enkripsi gagal: " . openssl_error_string());
        }
        
        // Generate HMAC-SHA512 untuk integritas
        $hmacKey = hash_hkdf('sha256', $key, 64, 'file-hmac');
        $hmac = hash_hmac(self::$HMAC_ALGORITHM, $nonce . $encrypted, $hmacKey, true);
        
        // Tambahkan file header
        $fileInfo = [
            'original_size' => strlen($fileContent),
            'encrypted_size' => strlen($encrypted),
            'timestamp' => time(),
            'algorithm' => self::$ALGORITHM,
            'hmac_algorithm' => self::$HMAC_ALGORITHM
        ];
        $header = json_encode($fileInfo) . "\n";
        
        // Format: [header][nonce(24)][tag(16)][hmac(64)][encrypted_data]
        $outputData = $header . $nonce . $tag . $hmac . $encrypted;
        
        // Simpan file terenkripsi
        if (file_put_contents($outputPath, $outputData) === false) {
            throw new Exception("❌ Gagal menyimpan file terenkripsi: $outputPath");
        }
        
        return [
            'original_size' => $fileInfo['original_size'],
            'encrypted_size' => strlen($outputData),
            'algorithm' => self::$ALGORITHM
        ];
    }
    
    /**
     * Dekripsi file dengan ChaCha20-Poly1305 + HMAC-SHA512
     */
    public static function decryptFile($inputPath, $outputPath, $key) {
        if (!file_exists($inputPath)) {
            throw new Exception("❌ File terenkripsi tidak ditemukan: $inputPath");
        }
        
        // Baca file terenkripsi
        $encryptedData = file_get_contents($inputPath);
        if ($encryptedData === false) {
            throw new Exception("❌ Gagal membaca file terenkripsi: $inputPath");
        }
        
        // Parse header
        $headerEnd = strpos($encryptedData, "\n");
        if ($headerEnd === false) {
            throw new Exception("❌ Format file tidak valid: header tidak ditemukan");
        }
        
        $header = substr($encryptedData, 0, $headerEnd);
        $fileInfo = json_decode($header, true);
        $encryptedContent = substr($encryptedData, $headerEnd + 1);
        
        // Parse bagian-bagian encrypted data
        // Format: [nonce(24)][tag(16)][hmac(64)][encrypted_data]
        if (strlen($encryptedContent) < 24 + 16 + 64) {
            throw new Exception("❌ File terenkripsi corrupt");
        }
        
        $nonce = substr($encryptedContent, 0, 24);
        $tag = substr($encryptedContent, 24, 16);
        $hmac = substr($encryptedContent, 40, 64);
        $encryptedDataContent = substr($encryptedContent, 104);
        
        // Verifikasi HMAC-SHA512
        $hmacKey = hash_hkdf('sha256', $key, 64, 'file-hmac');
        $calculatedHmac = hash_hmac(self::$HMAC_ALGORITHM, $nonce . $encryptedDataContent, $hmacKey, true);
        
        if (!hash_equals($hmac, $calculatedHmac)) {
            throw new Exception("❌ HMAC verification failed - file mungkin dimodifikasi atau key salah");
        }
        
        // Dekripsi konten
        $encryptionKey = hash_hkdf('sha256', $key, 32, 'file-encryption');
        
        $decrypted = openssl_decrypt(
            $encryptedDataContent,
            self::$ALGORITHM,
            $encryptionKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );
        
        if ($decrypted === false) {
            throw new Exception("❌ Dekripsi gagal: " . openssl_error_string());
        }
        
        // Verifikasi size
        if (strlen($decrypted) !== $fileInfo['original_size']) {
            throw new Exception("❌ Ukuran file tidak match setelah dekripsi");
        }
        
        // Simpan file terdekripsi
        if (file_put_contents($outputPath, $decrypted) === false) {
            throw new Exception("❌ Gagal menyimpan file terdekripsi: $outputPath");
        }
        
        return [
            'original_size' => $fileInfo['original_size'],
            'decrypted_size' => strlen($decrypted),
            'algorithm' => $fileInfo['algorithm']
        ];
    }
    
    /**
     * Generate encryption key (32 bytes = 256-bit)
     */
    public static function generateKey() {
        return random_bytes(32);
    }
    
    /**
     * Enkripsi key untuk disimpan di database (AES-256-CBC)
     */
    public static function encryptKeyForStorage($key, $masterKey) {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt(
            $key,
            self::$KEY_ALGORITHM,
            $masterKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Dekripsi key dari database
     */
    public static function decryptKeyFromStorage($encryptedKey, $masterKey) {
        $data = base64_decode($encryptedKey);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        
        $decrypted = openssl_decrypt(
            $encrypted,
            self::$KEY_ALGORITHM,
            $masterKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($decrypted === false) {
            throw new Exception("❌ Gagal mendekripsi key dari storage");
        }
        
        return $decrypted;
    }
    
    /**
     * Generate master key untuk aplikasi
     */
    public static function generateMasterKey() {
        return random_bytes(32);
    }
    
    /**
     * Validasi ChaCha20-Poly1305 support
     */
    public static function isSupported() {
        $supported = in_array(self::$ALGORITHM, openssl_get_cipher_methods());
        if (!$supported) {
            error_log("ChaCha20-Poly1305 tidak didukung. Cipher methods: " . implode(', ', openssl_get_cipher_methods()));
        }
        return $supported;
    }
    
    /**
     * Get algorithm info
     */
    public static function getAlgorithmInfo() {
        return [
            'encryption' => self::$ALGORITHM,
            'hmac' => self::$HMAC_ALGORITHM,
            'key_algorithm' => self::$KEY_ALGORITHM,
            'key_size' => 32,
            'nonce_size' => 24,
            'tag_size' => 16,
            'hmac_size' => 64
        ];
    }
}
?>