<?php

namespace App\Utils;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class UploadSecurity
{
    /**
     * Extensions that must NEVER be uploaded or stored in web-accessible directories.
     */
    public const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'pht',
        'shtml', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'zsh', 'ksh',
        'exe', 'bat', 'cmd', 'com', 'scr', 'msi', 'dll', 'vbs', 'vbe', 'ps1',
        'js', 'mjs', 'cjs', 'jsp', 'jspx', 'asp', 'aspx', 'asa', 'cer', 'cdx',
        'htaccess', 'htpasswd', 'ini', 'conf', 'config', 'env',
        'svg', 'svgz', 'html', 'htm', 'xhtml', 'mhtml', 'swf',
    ];

    /**
     * Strict extension => allowed MIME types map per upload context.
     */
    public const ALLOWED_TYPES = [
        'image' => [
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png', 'image/x-png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ],
        'spreadsheet' => [
            'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream', 'application/cdfv2'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        ],
        'document' => [
            'pdf' => ['application/pdf'],
            'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream', 'application/cdfv2'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
            'doc' => ['application/msword', 'application/octet-stream', 'application/cdfv2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'txt' => ['text/plain'],
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png', 'image/x-png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ],
        'media' => [
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png', 'image/x-png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream', 'application/cdfv2'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
            'doc' => ['application/msword', 'application/octet-stream', 'application/cdfv2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'txt' => ['text/plain'],
        ],
    ];

    /**
     * Validate an UploadedFile against extension allowlist, real MIME type,
     * image structure (for images), size cap, and anti-polyglot PHP-tag scan.
     *
     * Returns the validated lowercase extension and safe sanitized filename.
     *
     * @throws \Exception
     */
    public static function validateUploadedFile(UploadedFile $file, string $context = 'document', ?int $maxBytes = null): array
    {
        if (! $file->isValid()) {
            throw new \Exception('Invalid uploaded file.');
        }

        $maxSize = $maxBytes ?? (int) config('constants.document_size_limit', 5000000);
        if ($maxSize <= 0) {
            $maxSize = 5000000;
        }
        if ($file->getSize() > $maxSize) {
            throw new \Exception('Uploaded file exceeds maximum allowed size.');
        }

        $originalName = (string) $file->getClientOriginalName();
        if (strpos($originalName, "\0") !== false) {
            throw new \Exception('Invalid filename.');
        }

        // Check EVERY dot-separated segment after the base name to block double extensions like shell.php.jpg
        $baseOnly = basename(str_replace('\\', '/', $originalName));
        $parts = explode('.', $baseOnly);
        if (count($parts) < 2) {
            throw new \Exception('Uploaded file must have a valid file extension.');
        }

        $ext = strtolower(end($parts));
        if (in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
            throw new \Exception('File type is not allowed for security reasons.');
        }

        // Reject embedded executable extensions like payload.php.jpg
        for ($i = 1; $i < count($parts) - 1; $i++) {
            if (in_array(strtolower($parts[$i]), self::BLOCKED_EXTENSIONS, true)) {
                throw new \Exception('Suspicious multi-extension filename rejected.');
            }
        }

        $allowedMap = self::ALLOWED_TYPES[$context] ?? self::ALLOWED_TYPES['document'];
        if (! array_key_exists($ext, $allowedMap)) {
            throw new \Exception('Unsupported file extension: .' . $ext);
        }

        $realPath = $file->getRealPath();
        if (empty($realPath) || ! is_file($realPath)) {
            throw new \Exception('Unable to read uploaded file.');
        }

        $detectedMime = strtolower((string) $file->getMimeType());
        if (! in_array($detectedMime, $allowedMap[$ext], true)) {
            throw new \Exception('File content does not match its extension.');
        }

        // Structural validation for images
        $isImageExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
        if ($context === 'image' || $isImageExt) {
            $imgInfo = @getimagesize($realPath);
            $validImgTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
            if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || ! in_array($imgInfo[2], $validImgTypes, true)) {
                throw new \Exception('Uploaded file is not a valid image.');
            }
        }

        // Anti-polyglot / anti-webshell scan (scan header + tail bytes for PHP open tags)
        self::scanFileForMaliciousTags($realPath, $isImageExt);

        $rawBase = pathinfo($baseOnly, PATHINFO_FILENAME);
        $slug = Str::slug(substr($rawBase, 0, 60));
        if ($slug === '') {
            $slug = 'file';
        }
        $safeFilename = time() . '_' . Str::random(8) . '_' . $slug . '.' . $ext;

        return [
            'extension' => $ext,
            'filename' => $safeFilename,
            'mime' => $detectedMime,
        ];
    }

    /**
     * Validate decoded base64 image bytes and return safe binary + canonical extension.
     *
     * @throws \Exception
     */
    public static function validateBase64Image(string $base64String, int $maxBytes = 5000000): array
    {
        $binary = base64_decode($base64String, true);
        if ($binary === false || $binary === '') {
            throw new \Exception('Invalid base64 image data.');
        }
        if (strlen($binary) > $maxBytes) {
            throw new \Exception('Image exceeds maximum allowed size.');
        }

        $imgInfo = @getimagesizefromstring($binary);
        $typeToExt = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        if ($imgInfo === false || ! isset($typeToExt[$imgInfo[2]])) {
            throw new \Exception('Decoded data is not a valid image.');
        }

        self::assertNoPhpTags($binary);

        return [
            'binary' => $binary,
            'extension' => $typeToExt[$imgInfo[2]],
        ];
    }

    /**
     * SSRF-safe remote image download for CSV imports.
     * Blocks private/internal/metadata IPs, non-HTTP schemes, redirects, and non-image payloads.
     */
    public static function safeDownloadImage(string $url, string $destDirectory, int $maxBytes = 5000000): ?string
    {
        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \Exception('Only public http/https image URLs are allowed.');
        }

        if (in_array($host, ['localhost', 'localhost.localdomain', 'metadata.google.internal'], true)) {
            throw new \Exception('Blocked internal URL host.');
        }

        // Resolve host to IPv4/IPv6 addresses and ensure ALL resolved IPs are public
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $rec) {
                    if (! empty($rec['ip'])) {
                        $ips[] = $rec['ip'];
                    }
                    if (! empty($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
            if (empty($ips)) {
                $fallback = @gethostbynamel($host);
                if (is_array($fallback)) {
                    $ips = $fallback;
                }
            }
        }

        if (empty($ips)) {
            throw new \Exception('Unable to resolve image URL host.');
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \Exception('Blocked private or reserved IP address in image URL.');
            }
        }

        $response = Http::timeout(10)
            ->withOptions(['allow_redirects' => false])
            ->get($url);

        if (! $response->successful()) {
            throw new \Exception('Failed to fetch remote image URL.');
        }

        $body = $response->body();
        if (strlen($body) === 0 || strlen($body) > $maxBytes) {
            throw new \Exception('Remote image is empty or exceeds size limit.');
        }

        $imgInfo = @getimagesizefromstring($body);
        $typeToExt = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        if ($imgInfo === false || ! isset($typeToExt[$imgInfo[2]])) {
            throw new \Exception('Remote URL did not return a valid image.');
        }

        self::assertNoPhpTags($body);

        if (! is_dir($destDirectory)) {
            @mkdir($destDirectory, 0755, true);
        }

        $safeName = time() . '_' . Str::random(10) . '.' . $typeToExt[$imgInfo[2]];
        $destPath = rtrim($destDirectory, '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (file_put_contents($destPath, $body) === false) {
            throw new \Exception('Unable to save downloaded image.');
        }

        return $safeName;
    }

    /**
     * Ensure a resolved file path strictly resides inside a base directory (prevents path traversal).
     */
    public static function resolveSafePath(string $baseDir, string $fileName): ?string
    {
        $cleanName = basename(str_replace('\\', '/', $fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..' || strpos($cleanName, "\0") !== false) {
            return null;
        }

        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }

        $target = realpath($realBase . DIRECTORY_SEPARATOR . $cleanName);
        if ($target === false) {
            return null;
        }

        $normalizedBase = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($target, $normalizedBase) !== 0) {
            return null;
        }

        return $target;
    }

    /**
     * Scan uploaded file content for embedded PHP web-shell markers.
     *
     * @throws \Exception
     */
    protected static function scanFileForMaliciousTags(string $realPath, bool $isImage): void
    {
        $size = @filesize($realPath);
        if ($size === false || $size === 0) {
            return;
        }

        $fh = @fopen($realPath, 'rb');
        if (! $fh) {
            throw new \Exception('Unable to inspect uploaded file.');
        }

        try {
            $head = fread($fh, min($size, 65536));
            self::assertNoPhpTags((string) $head);

            if ($size > 65536) {
                fseek($fh, max(0, $size - 65536));
                $tail = fread($fh, 65536);
                self::assertNoPhpTags((string) $tail);
            }

            if ($isImage && stripos((string) $head, '<script') !== false) {
                throw new \Exception('Malicious script content detected in image.');
            }
        } finally {
            fclose($fh);
        }
    }

    /**
     * Reject payloads containing PHP open tags or short echo tags.
     *
     * @throws \Exception
     */
    protected static function assertNoPhpTags(string $bytes): void
    {
        if (preg_match('/<\?(php|=)/i', $bytes)) {
            throw new \Exception('Malicious executable code detected in uploaded file.');
        }
    }
}
