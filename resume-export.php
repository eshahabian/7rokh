<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

casting_nocache();

const CASTING_RESUME_EXPORT_TTL = 1200;
const CASTING_RESUME_EXPORT_MAX = 12582912;

function casting_resume_export_dir(): string
{
    $dir = rtrim(sys_get_temp_dir(), '\\/') . '/7rokh-resume';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        return '';
    }

    return $dir;
}

function casting_resume_export_cleanup(string $dir): void
{
    $cut = time() - CASTING_RESUME_EXPORT_TTL;
    $items = scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_file($path) && filemtime($path) !== false && filemtime($path) < $cut) {
            unlink($path);
        }
    }
}

function casting_resume_export_token_path(string $dir, string $token, string $ext): string
{
    if (!preg_match('/\A[a-f0-9]{32}\z/', $token)) {
        return '';
    }

    return $dir . '/' . $token . $ext;
}

function casting_resume_export_filename(string $raw): string
{
    $name = trim(str_replace(["\0", '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $raw));
    if (function_exists('mb_strlen') && function_exists('mb_substr') && mb_strlen($name) > 80) {
        $name = mb_substr($name, 0, 80);
    } elseif (strlen($name) > 120) {
        $name = 'resume';
    }
    if ($name === '' || !str_ends_with(strtolower($name), '.pdf')) {
        $name = ($name === '' ? 'resume' : $name) . '.pdf';
    }

    return $name;
}

function casting_resume_export_json(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode($payload);
    exit;
}

$dir = casting_resume_export_dir();
if ($dir === '') {
    casting_resume_export_json(500, ['ok' => false, 'error' => 'ذخیره ممکن نشد.']);
}
casting_resume_export_cleanup($dir);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = (string) ($_GET['t'] ?? '');
    $path = casting_resume_export_token_path($dir, $token, '.pdf');
    $namePath = $path !== '' ? casting_resume_export_token_path($dir, $token, '.name') : '';
    if ($path === '' || !is_file($path) || !is_readable($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'فایل پیدا نشد.';
        exit;
    }
    $name = 'resume.pdf';
    if ($namePath !== '' && is_file($namePath)) {
        $stored = trim((string) file_get_contents($namePath));
        if ($stored !== '') {
            $name = casting_resume_export_filename($stored);
        }
    }
    $size = (int) filesize($path);
    $headerName = str_replace(['"', '\\', "\r", "\n"], '', $name);
    if ($headerName === '' || !preg_match('/\.pdf$/iu', $headerName)) {
        $headerName = 'resume.pdf';
    }
    header('Content-Type: application/pdf');
    header(
        'Content-Disposition: attachment; filename*=UTF-8\'\''
        . rawurlencode($headerName)
        . '; filename="' . $headerName . '"'
    );
    header('Content-Length: ' . $size);
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    casting_resume_export_json(405, ['ok' => false, 'error' => 'روش نامعتبر است.']);
}

casting_require_api_casting_user();
$nonce = (string) ($_POST['_wpnonce'] ?? '');
if ($nonce === '' || !wp_verify_nonce($nonce, 'casting_resume_export')) {
    casting_resume_export_json(403, ['ok' => false, 'error' => 'نشست منقضی شده. صفحه را رفرش کنید.']);
}

$file = $_FILES['file'] ?? null;
if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    casting_resume_export_json(400, ['ok' => false, 'error' => 'فایل رزومه نرسید.']);
}
$tmp = (string) ($file['tmp_name'] ?? '');
$size = (int) ($file['size'] ?? 0);
if ($tmp === '' || !is_uploaded_file($tmp) || $size < 5 || $size > CASTING_RESUME_EXPORT_MAX) {
    casting_resume_export_json(400, ['ok' => false, 'error' => 'حجم فایل معتبر نیست.']);
}
$head = file_get_contents($tmp, false, null, 0, 5);
if (!is_string($head) || !str_starts_with($head, '%PDF')) {
    casting_resume_export_json(400, ['ok' => false, 'error' => 'فقط فایل PDF پذیرفته می‌شود.']);
}

try {
    $token = bin2hex(random_bytes(16));
} catch (Throwable $e) {
    casting_resume_export_json(500, ['ok' => false, 'error' => 'ذخیره ممکن نشد.']);
}
$dest = casting_resume_export_token_path($dir, $token, '.pdf');
$nameDest = casting_resume_export_token_path($dir, $token, '.name');
if ($dest === '' || !move_uploaded_file($tmp, $dest)) {
    casting_resume_export_json(500, ['ok' => false, 'error' => 'ذخیره ممکن نشد.']);
}
file_put_contents($nameDest, casting_resume_export_filename((string) ($_POST['filename'] ?? '')));

casting_resume_export_json(200, [
    'ok'  => true,
    'url' => casting_url('resume-export.php?t=' . $token),
]);
