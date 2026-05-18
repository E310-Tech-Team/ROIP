<?php

namespace Tests\Unit;

use App\Support\MysqlClientCredentials;
use Tests\TestCase;

class MysqlClientCredentialsTest extends TestCase
{
    public function test_creates_owner_readable_defaults_file_with_credentials(): void
    {
        $credentials = MysqlClientCredentials::fromConfig([
            'host' => 'db.example.com',
            'port' => 3307,
            'username' => 'roip_user',
            'password' => 'p4$$"w\'ord',
        ]);

        try {
            $path = $credentials->path();
            $this->assertFileExists($path);

            // Owner-only permissions so the secret cannot leak via group reads.
            $perms = fileperms($path) & 0777;
            $this->assertSame(0600, $perms, sprintf('Expected 0600, got %o', $perms));

            $contents = file_get_contents($path);
            $this->assertStringContainsString('[client]', $contents);
            $this->assertStringContainsString('user="roip_user"', $contents);
            $this->assertStringContainsString('host="db.example.com"', $contents);
            $this->assertStringContainsString('port="3307"', $contents);
            // Password special characters must be escaped, not appear raw.
            $this->assertStringContainsString('password="p4$$\\"w\'ord"', $contents);

            // The flag is shell-safe and points at the path.
            $this->assertSame('--defaults-extra-file='.escapeshellarg($path), $credentials->flag());
        } finally {
            $credentials->delete();
            $this->assertFileDoesNotExist($credentials->path());
        }
    }
}
