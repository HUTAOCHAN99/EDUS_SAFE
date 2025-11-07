<?php
// includes/file_key_manager.php - MANAGER KEY UNTUK FILE
require_once 'database.php';
require_once 'file_encryption_engine.php';
require_once '../config/file_encryption_config.php';

class FileKeyManager {
    
    /**
     * Simpan encryption key ke database (dienkripsi dengan master key)
     */
    public static function saveFileKey($fileId, $encryptionKey, $userId, $fileName, $fileSize) {
    $db = DatabaseConfig::getConnection();
    
    // Simpan key dalam format HEX (bukan dienkripsi)
    $encryptionKeyHex = bin2hex($encryptionKey);
    
    $stmt = $db->prepare("
        INSERT INTO encrypted_files 
        (file_id, file_name, file_size, encrypted_key, user_id, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    return $stmt->execute([$fileId, $fileName, $fileSize, $encryptionKeyHex, $userId]);
}
    /**
     * Ambil dan dekripsi key dari database (hanya untuk pemilik file)
     */
    public static function getFileKey($fileId, $userId) {
    $db = DatabaseConfig::getConnection();
    $stmt = $db->prepare("
        SELECT encrypted_key FROM encrypted_files 
        WHERE file_id = ? AND user_id = ?
    ");
    $stmt->execute([$fileId, $userId]);
    
    $result = $stmt->fetch();
    if (!$result) {
        throw new Exception("❌ Key tidak ditemukan untuk file ini");
    }
    
    // Key sudah dalam format HEX, langsung return
    return $result['encrypted_key'];
}
    
    /**
     * Dapatkan SEMUA file (untuk mahasiswa melihat semua file dosen)
     */
    public static function getAllFiles() {
        try {
            $db = DatabaseConfig::getConnection();
            $stmt = $db->prepare("
                SELECT file_id, file_name, file_size, download_count, 
                       last_downloaded, created_at, user_id 
                FROM encrypted_files 
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all files: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Dapatkan file milik user tertentu (untuk dosen melihat file mereka sendiri)
     */
    public static function getUserFiles($userId) {
        try {
            $db = DatabaseConfig::getConnection();
            $stmt = $db->prepare("
                SELECT file_id, file_name, file_size, download_count, 
                       last_downloaded, created_at 
                FROM encrypted_files 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user files: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Dapatkan info file (tanpa validasi user - untuk mahasiswa)
     */
    public static function getFileInfo($fileId) {
        $db = DatabaseConfig::getConnection();
        $stmt = $db->prepare("
            SELECT * FROM encrypted_files 
            WHERE file_id = ?
        ");
        $stmt->execute([$fileId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Hapus file dan key dari database (hanya pemilik)
     */
    public static function deleteFile($fileId, $userId) {
        $db = DatabaseConfig::getConnection();
        $stmt = $db->prepare("
            DELETE FROM encrypted_files 
            WHERE file_id = ? AND user_id = ?
        ");
        return $stmt->execute([$fileId, $userId]);
    }
    
    /**
     * Update file info (untuk download count)
     */
    public static function updateFileInfo($fileId, $data) {
        $db = DatabaseConfig::getConnection();
        
        $fields = [];
        $values = [];
        
        foreach ($data as $field => $value) {
            $fields[] = "$field = ?";
            $values[] = $value;
        }
        
        $values[] = $fileId;
        
        $stmt = $db->prepare("
            UPDATE encrypted_files 
            SET " . implode(', ', $fields) . " 
            WHERE file_id = ?
        ");
        
        return $stmt->execute($values);
    }
}
?>