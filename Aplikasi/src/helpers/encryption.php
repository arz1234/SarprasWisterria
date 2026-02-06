<?php
/**
 * Data Encryption & Security Hardening Helper
 * For sensitive data (photo kerusakan, riwayat alat mahal)
 * SarprasONE - School Infrastructure Management System
 */

class DataEncryption
{
    private $encryptionKey;
    private $cipher = 'AES-256-CBC';

    public function __construct()
    {
        // Get encryption key from environment or config
        $this->encryptionKey = $this->getEncryptionKey();
    }

    /**
     * Get or generate encryption key
     */
    private function getEncryptionKey()
    {
        $keyFile = __DIR__ . '/../../.encryption_key';

        // Check if key file exists
        if (file_exists($keyFile)) {
            return file_get_contents($keyFile);
        }

        // Generate new key
        $key = bin2hex(random_bytes(32)); // 256-bit key

        // Save key to file
        file_put_contents($keyFile, $key);
        chmod($keyFile, 0600); // Read/write only for owner

        return $key;
    }

    /**
     * Encrypt data
     */
    public function encrypt($data)
    {
        if (empty($data)) {
            return null;
        }

        // Generate IV (Initialization Vector)
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = openssl_random_pseudo_bytes($ivLength);

        // Encrypt the data
        $encrypted = openssl_encrypt(
            $data,
            $this->cipher,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        // Combine IV and encrypted data
        $result = base64_encode($iv . $encrypted);

        return $result;
    }

    /**
     * Decrypt data
     */
    public function decrypt($encryptedData)
    {
        if (empty($encryptedData)) {
            return null;
        }

        try {
            // Decode the data
            $data = base64_decode($encryptedData);

            // Extract IV and encrypted data
            $ivLength = openssl_cipher_iv_length($this->cipher);
            $iv = substr($data, 0, $ivLength);
            $encrypted = substr($data, $ivLength);

            // Decrypt the data
            $decrypted = openssl_decrypt(
                $encrypted,
                $this->cipher,
                $this->encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );

            return $decrypted;
        } catch (Exception $e) {
            error_log("Decryption error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Encrypt file (for photos, documents)
     */
    public function encryptFile($sourceFile, $destinationFile = null)
    {
        if (!file_exists($sourceFile)) {
            return ['success' => false, 'message' => 'Source file not found'];
        }

        if ($destinationFile === null) {
            $destinationFile = $sourceFile . '.enc';
        }

        try {
            $data = file_get_contents($sourceFile);
            $encrypted = $this->encrypt($data);

            file_put_contents($destinationFile, $encrypted);

            return [
                'success' => true,
                'encrypted_file' => $destinationFile,
                'original_size' => strlen($data),
                'encrypted_size' => strlen($encrypted)
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Decrypt file
     */
    public function decryptFile($encryptedFile, $destinationFile = null)
    {
        if (!file_exists($encryptedFile)) {
            return ['success' => false, 'message' => 'Encrypted file not found'];
        }

        if ($destinationFile === null) {
            $destinationFile = str_replace('.enc', '', $encryptedFile);
        }

        try {
            $encryptedData = file_get_contents($encryptedFile);
            $decrypted = $this->decrypt($encryptedData);

            if ($decrypted === null) {
                return ['success' => false, 'message' => 'Decryption failed'];
            }

            file_put_contents($destinationFile, $decrypted);

            return [
                'success' => true,
                'decrypted_file' => $destinationFile,
                'size' => strlen($decrypted)
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Hash sensitive data (one-way, for comparison only)
     */
    public function hash($data)
    {
        return hash('sha256', $data . $this->encryptionKey);
    }

    /**
     * Verify hashed data
     */
    public function verifyHash($data, $hash)
    {
        return hash_equals($this->hash($data), $hash);
    }

    /**
     * Encrypt sensitive fields in array
     */
    public function encryptFields($data, $fields)
    {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                $data[$field] = $this->encrypt($data[$field]);
            }
        }
        return $data;
    }

    /**
     * Decrypt sensitive fields in array
     */
    public function decryptFields($data, $fields)
    {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                $data[$field] = $this->decrypt($data[$field]);
            }
        }
        return $data;
    }

    /**
     * Securely delete file (overwrite before deletion)
     */
    public function secureDelete($file)
    {
        if (!file_exists($file)) {
            return ['success' => false, 'message' => 'File not found'];
        }

        try {
            $size = filesize($file);

            // Overwrite with random data 3 times
            for ($i = 0; $i < 3; $i++) {
                $randomData = random_bytes($size);
                file_put_contents($file, $randomData);
            }

            // Finally delete
            unlink($file);

            return ['success' => true, 'message' => 'File securely deleted'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

/**
 * Helper functions for easy access
 */

/**
 * Encrypt data
 */
function encryptData($data)
{
    $encryption = new DataEncryption();
    return $encryption->encrypt($data);
}

/**
 * Decrypt data
 */
function decryptData($encryptedData)
{
    $encryption = new DataEncryption();
    return $encryption->decrypt($encryptedData);
}

/**
 * Hash sensitive data
 */
function hashData($data)
{
    $encryption = new DataEncryption();
    return $encryption->hash($data);
}

/**
 * Verify hashed data
 */
function verifyHashedData($data, $hash)
{
    $encryption = new DataEncryption();
    return $encryption->verifyHash($data, $hash);
}

/**
 * Encrypt file
 */
function encryptFile($sourceFile, $destinationFile = null)
{
    $encryption = new DataEncryption();
    return $encryption->encryptFile($sourceFile, $destinationFile);
}

/**
 * Decrypt file
 */
function decryptFile($encryptedFile, $destinationFile = null)
{
    $encryption = new DataEncryption();
    return $encryption->decryptFile($encryptedFile, $destinationFile);
}

/**
 * Securely delete file
 */
function secureDeleteFile($file)
{
    $encryption = new DataEncryption();
    return $encryption->secureDelete($file);
}
