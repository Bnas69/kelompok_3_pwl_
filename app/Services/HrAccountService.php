<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class HrAccountService
{
    private const ACCOUNT_FILE = 'app/private/hr_account.json';

    public function publicAccount(): array
    {
        return Arr::except($this->account(), ['password_hash']);
    }

    public function attempt(string $username, string $password): ?array
    {
        $account = $this->account();

        if (! hash_equals((string) $account['username'], $username)) {
            return null;
        }

        if ($this->passwordMatches($account, $password)) {
            if ($this->needsPasswordMigration($account, $password)) {
                $account['password_hash'] = Hash::make($password);
                $this->save($account);
            }

            return $this->recordLogin();
        }

        return null;
    }

    public function updateProfile(array $data): array
    {
        $account = $this->account();
        $account['display_name'] = $data['display_name'];
        $account['email'] = $data['email'] ?? null;

        $this->save($account);

        return $this->publicAccount();
    }

    public function updatePreferences(array $data): array
    {
        $account = $this->account();
        $account['theme'] = $data['theme'];
        $account['theme_color'] = $data['theme_color'];

        $this->save($account);

        return $this->publicAccount();
    }

    public function updatePassword(string $currentPassword, string $newPassword): array
    {
        $account = $this->account();

        if (! $this->passwordMatches($account, $currentPassword)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password lama tidak sesuai.',
            ]);
        }

        $account['password_hash'] = Hash::make($newPassword);
        $this->save($account);

        return $this->publicAccount();
    }

    public function sessionPayload(array $account): array
    {
        return [
            'hr_logged_in' => true,
            'hr_username' => $account['username'],
            'hr_display_name' => $account['display_name'],
            'hr_email' => $account['email'],
            'hr_role' => $account['role'],
            'hr_theme' => $account['theme'],
            'hr_theme_color' => $account['theme_color'],
            'hr_last_login_at' => $account['last_login_at'],
        ];
    }

    private function recordLogin(): array
    {
        $account = $this->account();
        $account['last_login_at'] = now()->format('Y-m-d H:i:s');
        $account['last_login_ip'] = request()->ip();

        $this->save($account);

        return $this->publicAccount();
    }

    private function account(): array
    {
        return $this->normalize(array_replace($this->defaults(), $this->read()));
    }

    private function defaults(): array
    {
        return [
            'username' => (string) config('app.login_username', 'admin'),
            'password_hash' => (string) config('app.login_password_hash', ''),
            'role' => (string) config('app.login_role', 'admin'),
            'display_name' => (string) config('app.login_display_name', 'Admin Kelompok 3'),
            'email' => config('app.login_email'),
            'theme' => 'light',
            'theme_color' => 'blue',
            'last_login_at' => null,
            'last_login_ip' => null,
        ];
    }

    private function normalize(array $account): array
    {
        $account['role'] = in_array($account['role'] ?? 'admin', ['admin', 'user'], true)
            ? $account['role']
            : 'user';
        $account['theme'] = in_array($account['theme'] ?? 'light', ['light', 'dark'], true)
            ? $account['theme']
            : 'light';
        $account['theme_color'] = in_array($account['theme_color'] ?? 'blue', ['blue', 'green', 'amber'], true)
            ? $account['theme_color']
            : 'blue';

        return $account;
    }

    private function read(): array
    {
        $path = $this->path();

        if (! File::exists($path)) {
            return [];
        }

        $data = json_decode(File::get($path), true);

        return is_array($data) ? $data : [];
    }

    private function save(array $account): void
    {
        $path = $this->path();
        File::ensureDirectoryExists(dirname($path), 0750);
        File::put($path, json_encode($this->normalize($account), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), true);
        @chmod($path, 0640);
    }

    private function passwordMatches(array $account, string $password): bool
    {
        $hash = (string) ($account['password_hash'] ?? '');

        if ($hash !== '') {
            return Hash::check($password, $hash);
        }

        $legacyPassword = (string) config('app.login_password', '');

        return $legacyPassword !== '' && hash_equals($legacyPassword, $password);
    }

    private function needsPasswordMigration(array $account, string $password): bool
    {
        $hash = (string) ($account['password_hash'] ?? '');

        if ($hash === '') {
            return true;
        }

        return Hash::check($password, $hash) && Hash::needsRehash($hash);
    }

    private function path(): string
    {
        return storage_path(self::ACCOUNT_FILE);
    }
}
