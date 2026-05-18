<?php

namespace App\Support;

use RuntimeException;

/**
 * Writes a short-lived MySQL [client] defaults file containing user / password
 * / host / port so we never pass `-pPASSWORD` on the command line (which
 * exposes credentials via `ps`). Always wrap usage in try/finally and call
 * `delete()` so the file does not outlive its purpose.
 */
class MysqlClientCredentials
{
    private string $path;

    private function __construct(string $path)
    {
        $this->path = $path;
    }

    /**
     * @param  array{host?:string,port?:int|string,username?:string,password?:string}  $config
     */
    public static function fromConfig(array $config): self
    {
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $user = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $path = tempnam(sys_get_temp_dir(), 'roip_my_cnf_');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate temporary mysql credentials file.');
        }

        // Owner-only read/write before content is written.
        @chmod($path, 0600);

        $body = "[client]\n"
              . 'user='.self::escape($user)."\n"
              . 'password='.self::escape($password)."\n"
              . 'host='.self::escape($host)."\n"
              . 'port='.self::escape($port)."\n";

        $written = file_put_contents($path, $body, LOCK_EX);
        if ($written === false) {
            @unlink($path);
            throw new RuntimeException('Unable to write temporary mysql credentials file.');
        }

        @chmod($path, 0600);

        return new self($path);
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * Returns the shell-escaped `--defaults-extra-file=...` flag, ready to
     * concatenate into a mysqldump / mysql command.
     */
    public function flag(): string
    {
        return '--defaults-extra-file='.escapeshellarg($this->path);
    }

    public function delete(): void
    {
        if (is_file($this->path)) {
            @unlink($this->path);
        }
    }

    /**
     * Escape a value for a my.cnf-style key=value entry. Wrap in double quotes
     * and escape backslashes and double quotes inside the value.
     */
    private static function escape(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
