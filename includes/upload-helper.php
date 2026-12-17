<?php
/**
 * AROVA — Secure Image Upload & Validation Helper
 * Enforces real MIME verification via finfo_file(), image structure via getimagesize(),
 * strict size limits, and uniform directory storage.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

/**
 * Validates and uploads an image file securely.
 *
 * @param array  $file         Single $_FILES entry (name, type, tmp_name, error, size)
 * @param string $subDir       Relative subdirectory inside uploads/ (e.g. 'designs', 'fabrics', 'orders', 'hero', 'shops', 'tailors', 'alterations')
 * @param string $prefix       Filename prefix
 * @param int    $maxSizeMB    Maximum allowed file size in megabytes
 * @param bool   $mirrorPublic Whether to mirror the uploaded file into public/uploads/<subDir>/
 * @return array ['success' => bool, 'filename' => string, 'relative_path' => string, 'error' => string]
 */
function uploadValidatedImage(
    array $file,
    string $subDir,
    string $prefix = 'img',
    int $maxSizeMB = 5,
    bool $mirrorPublic = true
): array {
    $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode !== UPLOAD_ERR_OK) {
        $errMap = [
            UPLOAD_ERR_INI_SIZE   => 'حجم الملف يتجاوز الحد المسموح به في الخادم.',
            UPLOAD_ERR_FORM_SIZE  => 'حجم الملف يتجاوز الحد المسموح به في النموذج.',
            UPLOAD_ERR_PARTIAL    => 'تم رفع جزء من الملف فقط، يرجى إعادة المحاولة.',
            UPLOAD_ERR_NO_FILE    => 'لم يتم تحديد ملف للرفع.',
            UPLOAD_ERR_NO_TMP_DIR => 'مجلد الرفع المؤقت غير متوفر.',
            UPLOAD_ERR_CANT_WRITE => 'تعذر حفظ الملف على القرص.',
        ];
        return [
            'success' => false,
            'filename' => '',
            'relative_path' => '',
            'error' => $errMap[$errCode] ?? 'فشل رفع الصورة، يرجى المحاولة مجدداً.',
        ];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    $size = (int)($file['size'] ?? 0);
    if ($tmpPath === '' || !is_uploaded_file($tmpPath) && !file_exists($tmpPath)) {
        return ['success' => false, 'filename' => '', 'relative_path' => '', 'error' => 'الملف المؤقت غير صالح.'];
    }

    $maxBytes = max(1, $maxSizeMB) * 1024 * 1024;
    if ($size <= 0 || $size > $maxBytes) {
        return [
            'success' => false,
            'filename' => '',
            'relative_path' => '',
            'error' => "حجم الصورة يجب أن يكون بين 1 بايت و {$maxSizeMB} ميجابايت.",
        ];
    }

    // 1. Inspect real MIME type from file contents via finfo_file
    $allowedMimeMap = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string)@finfo_file($finfo, $tmpPath);
            @finfo_close($finfo);
        }
    } elseif (function_exists('mime_content_type')) {
        $detectedMime = (string)@mime_content_type($tmpPath);
    }

    if (!isset($allowedMimeMap[$detectedMime])) {
        return [
            'success' => false,
            'filename' => '',
            'relative_path' => '',
            'error' => 'نوع الملف الحقيقي غير مدعوم. يُسمح فقط بصور JPG أو PNG أو WEBP الصالحة.',
        ];
    }

    // 2. Verify actual image structure with getimagesize()
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return [
            'success' => false,
            'filename' => '',
            'relative_path' => '',
            'error' => 'الملف المرفوع تالف أو لا يمثل صورة حقيقية صالحة.',
        ];
    }

    // Extension derived strictly from verified MIME type
    $safeExt = $allowedMimeMap[$detectedMime];
    $cleanSubDir = trim(str_replace(['..', '\\'], ['', '/'], $subDir), '/');
    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'img';
    $filename = $safePrefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;

    $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
    $destDir = $root . '/uploads/' . $cleanSubDir . '/';
    if (!is_dir($destDir) && !@mkdir($destDir, 0775, true)) {
        return ['success' => false, 'filename' => '', 'relative_path' => '', 'error' => 'تعذر إنشاء مجلد حفظ الصور.'];
    }

    $destPath = $destDir . $filename;
    $moved = is_uploaded_file($tmpPath) ? @move_uploaded_file($tmpPath, $destPath) : @copy($tmpPath, $destPath);
    if (!$moved) {
        return ['success' => false, 'filename' => '', 'relative_path' => '', 'error' => 'تعذر نقل الصورة إلى مجلد الحفظ.'];
    }

    if ($mirrorPublic) {
        $pubDir = $root . '/public/uploads/' . $cleanSubDir . '/';
        if (!is_dir($pubDir)) {
            @mkdir($pubDir, 0775, true);
        }
        @copy($destPath, $pubDir . $filename);
    }

    return [
        'success' => true,
        'filename' => $filename,
        'relative_path' => 'uploads/' . $cleanSubDir . '/' . $filename,
        'error' => '',
    ];
}
