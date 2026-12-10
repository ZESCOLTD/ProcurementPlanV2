<?php

namespace App\Support\SubmissionUpload;

/**
 * Where a checked upload waits for the user's decision.
 *
 * One folder per upload under storage/app/upload-staging/{token}:
 *   meta.json     counts and the small samples shown on the preview
 *   ok.jsonl      rows that passed every check (one JSON document per line)
 *   errors.jsonl  rows that failed, with their messages
 *
 * Line files are read from a byte offset, so saving in chunks never reloads what is already saved.
 * Nothing here touches the database.
 */
class Staging
{
    public const TOKEN_PATTERN = '/^[a-f0-9]{32}$/';

    private const KEEP_SECONDS = 172800; // 2 days

    public function __construct(public readonly string $token)
    {
    }

    /** A new, empty staging folder. Also clears out folders nobody came back for. */
    public static function create(): self
    {
        self::prune();

        $staging = new self(bin2hex(random_bytes(16)));
        $staging->ensure();

        return $staging;
    }

    /** The staging folder for a token, only when it exists and belongs to this user. */
    public static function find(mixed $token, mixed $userId): ?self
    {
        if (!is_string($token) || !preg_match(self::TOKEN_PATTERN, $token)) {
            return null;
        }

        $staging = new self($token);
        $meta = $staging->meta();

        if (!$meta || (string)($meta['user'] ?? '') !== (string)$userId) {
            return null;
        }

        return $staging;
    }

    public static function root(): string
    {
        return storage_path('app/upload-staging');
    }

    public function dir(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . $this->token;
    }

    public function path(string $file): string
    {
        return $this->dir() . DIRECTORY_SEPARATOR . $file;
    }

    public function has(string $file): bool
    {
        return is_file($this->path($file));
    }

    public function ensure(): void
    {
        if (!is_dir($this->dir()) && !@mkdir($this->dir(), 0775, true) && !is_dir($this->dir())) {
            throw new UploadProblem('The server could not prepare space for your file. Please try again, and tell the system administrator if it keeps happening.');
        }
    }

    public function meta(): ?array
    {
        $path = $this->path('meta.json');

        if (!is_file($path)) {
            return null;
        }

        $meta = json_decode((string)file_get_contents($path), true);

        return is_array($meta) ? $meta : null;
    }

    public function writeMeta(array $meta): void
    {
        $this->ensure();

        $path = $this->path('meta.json');
        $temp = $path . '.tmp';

        file_put_contents($temp, self::encode($meta), LOCK_EX);
        rename($temp, $path);
    }

    /** Open a line file for writing (truncates). */
    public function open(string $file)
    {
        $this->ensure();

        $handle = fopen($this->path($file), 'wb');

        if ($handle === false) {
            throw new UploadProblem('The server could not store your file for checking. Please try again.');
        }

        return $handle;
    }

    public static function put($handle, array $row): void
    {
        fwrite($handle, self::encode($row) . "\n");
    }

    /**
     * Up to $limit rows starting at a byte offset.
     *
     * @return array{0: array<int, array>, 1: int} the rows, and the offset to continue from
     */
    public function read(string $file, int $offset = 0, int $limit = 250): array
    {
        $path = $this->path($file);

        if (!is_file($path)) {
            return [[], $offset];
        }

        $handle = fopen($path, 'rb');
        fseek($handle, max(0, $offset));

        $rows = [];

        while (count($rows) < $limit && ($line = fgets($handle)) !== false) {
            $line = trim($line);

            if ($line !== '') {
                $rows[] = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            }
        }

        $next = (int)ftell($handle);
        fclose($handle);

        return [$rows, $next];
    }

    public function remove(string $file): void
    {
        @unlink($this->path($file));
    }

    public function destroy(): void
    {
        self::deleteDir($this->dir());
    }

    public static function prune(): void
    {
        $root = self::root();

        if (!is_dir($root)) {
            return;
        }

        foreach (glob($root . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (filemtime($dir) < time() - self::KEEP_SECONDS) {
                self::deleteDir($dir);
            }
        }
    }

    public static function encode(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    private static function deleteDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                @unlink($dir . DIRECTORY_SEPARATOR . $entry);
            }
        }

        @rmdir($dir);
    }
}
