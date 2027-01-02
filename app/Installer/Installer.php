<?php
declare(strict_types=1);

namespace Monoverse\Installer;

use Monoverse\Core\Request;

class Installer
{
    private const WRITE_DIRECTORIES = ['config/', 'storage/'];

    public function isInstalled(): bool
    {
        return file_exists(__DIR__ . '/../../storage/installed.lock');
    }

    public function shouldRun(Request $request): bool
    {
        if ($this->isInstalled()) {
            return false;
        }

        $path = $request->path();

        return $path === '/'
            || $path === '/locale'
            || str_starts_with($path, '/install');
    }

    public function requirements(): array
    {
        $gdInfo = extension_loaded('gd')
            ? gd_info()
            : [];

        $ffmpeg = '/usr/bin/ffmpeg';

        $requirements = [
            [
                'name' => 'PHP 8.2+',
                'ok' => version_compare(
                    PHP_VERSION,
                    '8.2.0',
                    '>='
                ),
                'current' => PHP_VERSION,
            ],
            [
                'name' => 'PDO',
                'ok' => extension_loaded('pdo'),
                'current' => extension_loaded('pdo')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'PDO MySQL',
                'ok' => extension_loaded('pdo_mysql'),
                'current' => extension_loaded('pdo_mysql')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'JSON',
                'ok' => extension_loaded('json'),
                'current' => extension_loaded('json')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'mbstring',
                'ok' => extension_loaded('mbstring'),
                'current' => extension_loaded('mbstring')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'cURL',
                'ok' => extension_loaded('curl'),
                'current' => extension_loaded('curl')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'GD',
                'ok' => extension_loaded('gd'),
                'current' => extension_loaded('gd')
                    ? 'loaded'
                    : 'missing',
            ],
            [
                'name' => 'GD JPEG',
                'ok' => !empty(
                    $gdInfo['JPEG Support']
                ),
                'current' => !empty(
                    $gdInfo['JPEG Support']
                )
                    ? 'supported'
                    : 'missing',
            ],
            [
                'name' => 'GD PNG',
                'ok' => !empty(
                    $gdInfo['PNG Support']
                ),
                'current' => !empty(
                    $gdInfo['PNG Support']
                )
                    ? 'supported'
                    : 'missing',
            ],
            [
                'name' => 'GD WebP',
                'ok' => !empty(
                    $gdInfo['WebP Support']
                ),
                'current' => !empty(
                    $gdInfo['WebP Support']
                )
                    ? 'supported'
                    : 'missing',
            ],
            [
                'name' => 'FFmpeg',
                'ok' => is_file($ffmpeg)
                    && is_executable($ffmpeg),
                'current' => is_file($ffmpeg)
                    && is_executable($ffmpeg)
                        ? $ffmpeg
                        : 'missing',
            ],
        ];

        foreach (self::writeChecks() as $name => $ok) {
            $requirements[] = [
                'name' => $name,
                'ok' => $ok,
                'writeCheck' => true,
                'current' => $ok ? 'writable' : (
                    file_exists(dirname(__DIR__, 2) . '/' . $name) ? 'not writable' : 'missing'
                ),
            ];
        }

        return $requirements;
    }

    /** @return array<string, bool> Paths relative to the installation root. */
    private static function writeChecks(): array
    {
        clearstatcache(true);
        $root = dirname(__DIR__, 2) . '/';
        $checks = [];

        foreach (self::WRITE_DIRECTORIES as $dir) {
            $path = $root . $dir;
            $checks[$dir] = is_dir($path) && is_writable($path)
                && (PHP_OS_FAMILY === 'Windows' || is_executable($path));
        }

        // app.php is updated in place. The other files may not exist yet.
        foreach (['config/app.php', 'config/database.php', 'config/oauth.php'] as $name) {
            $path = $root . $name;
            if ($name !== 'config/app.php' && !file_exists($path) && !is_link($path)) {
                continue;
            }

            $checks[$name] = is_file($path) && is_readable($path) && is_writable($path);
        }

        // A second installer may have finished while the form was open.
        $lock = 'storage/installed.lock';
        if (file_exists($root . $lock) || is_link($root . $lock)) {
            $checks[$lock] = false;
        }

        return $checks;
    }

    /** @return list<string> */
    public static function blockedWritePaths(bool $probe = false): array
    {
        $blocked = array_keys(self::writeChecks(), false, true);
        if (!$probe || $blocked !== []) {
            return $blocked;
        }

        // Only the final POST tests file creation. Never open a target for writing here.
        foreach (self::WRITE_DIRECTORIES as $dir) {
            $path = dirname(__DIR__, 2) . '/' . $dir . '.mv-' . bin2hex(random_bytes(12));
            $file = @fopen($path, 'xb');
            if ($file === false) {
                $blocked[] = $dir;
                continue;
            }

            try {
                $written = @fwrite($file, '1') === 1 && @fflush($file);
            } finally {
                fclose($file);
                $removed = @unlink($path);
            }

            if (!$written || !$removed) {
                $blocked[] = $dir;
            }
        }

        return $blocked;
    }
}