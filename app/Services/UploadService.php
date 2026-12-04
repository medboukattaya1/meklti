<?php
/** Secure image upload handling: MIME verification, random names, size limits. */

class UploadService
{
    /**
     * Handle one image upload from $_FILES[$field].
     * Returns public web path (e.g. 'uploads/logos/abc123.png') or '' on failure/no file.
     * On failure, $error is set to a translation key.
     */
    public function image(string $field, string $folder, ?string &$error = null): string
    {
        $error = null;
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        $file = $_FILES[$field];
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $error = 'upload.too_large';
            return '';
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'upload.error_generic';
            return '';
        }
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            $error = 'upload.too_large';
            return '';
        }
        // MIME by content, never by name
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        if (!in_array($mime, UPLOAD_ALLOWED_MIME, true)) {
            $error = 'upload.bad_type';
            return '';
        }
        // extension from the verified mime type only
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        // extra safety: verify it decodes as an image
        if (function_exists('getimagesize')) {
            $info = @getimagesize($file['tmp_name']);
            if ($info === false) {
                $error = 'upload.bad_type';
                return '';
            }
        }
        $dir = UPLOADS_PATH . '/' . basename($folder);
        if (!is_dir($dir))
            @mkdir($dir, 0775, true);
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $error = 'upload.error_generic';
            return '';
        }
        @chmod($dest, 0644);
        return 'uploads/' . basename($folder) . '/' . $name;
    }

    /** Delete an uploaded file given a stored web path (basename-guarded). */
    public function remove(?string $webPath): void
    {
        if (!$webPath)
            return;
        $clean = preg_replace('#[^a-zA-Z0-9/._-]#', '', $webPath);
        $full = PUBLIC_PATH . '/' . ltrim($clean, '/');
        if (str_starts_with(realpath(dirname($full)) ?: '', realpath(UPLOADS_PATH) ?: "\0") && is_file($full)) {
            @unlink($full);
        }
    }
}
