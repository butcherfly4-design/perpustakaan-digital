<?php
namespace App\Core;

use RuntimeException;

/**
 * Unggah gambar cover buku.
 * - tipe ditentukan dari ISI file (finfo + getimagesize), bukan dari nama/ekstensi kiriman pengguna
 * - nama file acak (16 hex) + ekstensi dari tipe terdeteksi -> tidak bisa menimpa file lain / menyisipkan skrip
 */
class Upload
{
    public const COVER_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function coverDir(): string
    {
        return ROOT_PATH . '/public/uploads/covers';
    }

    /**
     * Simpan file dari $_FILES[$field]. Mengembalikan nama file, atau null bila tidak ada file dipilih.
     * @throws RuntimeException bila file tidak valid.
     */
    public static function cover(string $field = 'cover'): ?string
    {
        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || is_array($f['error'] ?? null)) {
            return null;
        }
        $err = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('Ukuran cover terlalu besar. Maksimal 2 MB.');
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Cover gagal diunggah. Silakan coba lagi.');
        }
        $tmp = (string) $f['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            throw new RuntimeException('Cover gagal diunggah. Silakan coba lagi.');
        }
        if ((int) $f['size'] > self::COVER_MAX_BYTES) {
            throw new RuntimeException('Ukuran cover terlalu besar. Maksimal 2 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $info = @getimagesize($tmp);
        if (!isset(self::TYPES[$mime]) || !$info || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('Cover harus berupa gambar JPG, PNG, atau WebP.');
        }
        if ($info[0] > 6000 || $info[1] > 6000) {
            throw new RuntimeException('Dimensi cover terlalu besar (maksimal 6000 px).');
        }

        $dir = self::coverDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder penyimpanan cover tidak dapat dibuat.');
        }
        $name = bin2hex(random_bytes(8)) . '.' . self::TYPES[$mime];
        if (!@move_uploaded_file($tmp, $dir . '/' . $name)) {
            throw new RuntimeException('Cover gagal disimpan. Periksa izin tulis folder public/uploads/covers.');
        }
        @chmod($dir . '/' . $name, 0644);
        return $name;
    }

    /** Hapus file cover lama (diam-diam bila tidak ada / nama tidak valid). */
    public static function hapusCover(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $name)) {
            @unlink(self::coverDir() . '/' . $name);
        }
    }
}
