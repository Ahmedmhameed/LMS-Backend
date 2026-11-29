<?php

namespace App\Services\AI;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AiCredentials
{
    public const NOT_CONFIGURED = 'AI not configured.';

    /** @return array{api_key: ?string, base_url: ?string} */
    public function resolve(string $provider): array
    {
        return $this->values($provider, $this->rows());
    }

    /** @return array<string, array<string, mixed>> */
    public function status(string $provider): array
    {
        $rows = $this->rows();
        $values = $this->values($provider, $rows);
        $status = [];

        foreach ($values as $field => $value) {
            $row = $rows->get('ai.'.$field);
            $status[$field] = [
                'configured' => $value !== null,
                'stored' => $row !== null,
                'masked' => $field === 'api_key' && $value !== null && mb_strlen($value) >= 20
                    ? '••••'.mb_substr($value, -4)
                    : null,
                'updated_at' => $row?->updated_at?->toISOString(),
                'updated_by' => $row === null ? null : $row->updated_by,
            ];
        }

        $status['base_url']['value'] = $values['base_url'];

        return $status;
    }

    public function store(string $field, #[\SensitiveParameter] string $value, User $admin): void
    {
        if ($field === 'base_url') {
            try {
                app(AiEndpointGuard::class)->assertAllowed($value);
            } catch (InvalidArgumentException) {
                throw ValidationException::withMessages(['base_url' => AiEndpointGuard::REJECTED]);
            }
        }

        DB::transaction(function () use ($field, $value, $admin): void {
            $now = now();
            DB::table('settings')->upsert([[
                'key' => 'ai.'.$field,
                'value' => json_encode(Crypt::encryptString($value), JSON_THROW_ON_ERROR),
                'updated_by' => $admin->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['key'], ['value', 'updated_by', 'updated_at']);

            $this->audit('ai_credentials.updated', $field, $admin);
        });
    }

    public function delete(string $field, User $admin): void
    {
        DB::transaction(function () use ($field, $admin): void {
            if (Setting::where('key', 'ai.'.$field)->delete() > 0) {
                $this->audit('ai_credentials.deleted', $field, $admin);
            }
        });
    }

    public static function validBaseUrl(string $value): bool
    {
        $url = parse_url($value);

        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && is_array($url)
            && in_array(strtolower($url['scheme'] ?? ''), app()->environment('local', 'testing') ? ['http', 'https'] : ['https'], true)
            && isset($url['host'])
            && ! array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($url));
    }

    private function rows(): Collection
    {
        return Setting::whereIn('key', ['ai.api_key', 'ai.base_url'])->get()->keyBy('key');
    }

    private function values(string $provider, Collection $rows): array
    {
        $storedKey = $rows->get('ai.api_key');
        $storedUrl = $rows->get('ai.base_url');
        $key = $this->decrypt($storedKey);
        $url = $this->decrypt($storedUrl);

        if (! app()->isProduction() || config('ai.env_fallback')) {
            $genericKey = $this->nonEmpty(config('ai.api_key'));
            if ($storedKey === null) {
                $key = $genericKey ?? $this->nonEmpty(config("services.{$provider}.api_key"));
            }
            if ($storedUrl === null) {
                $url = $this->nonEmpty(config('ai.base_url'));
                // Preserve the built-in endpoints for legacy provider-specific bootstrap keys.
                if ($url === null && $storedKey === null && $genericKey === null && $key !== null) {
                    $url = match ($provider) {
                        'openai' => 'https://api.openai.com/v1',
                        'anthropic' => 'https://api.anthropic.com/v1',
                        default => null,
                    };
                }
            }
        }

        return [
            'api_key' => $key !== null && ! preg_match('/\s/u', $key) ? $key : null,
            'base_url' => $url !== null && self::validBaseUrl($url) ? $url : null,
        ];
    }

    private function decrypt(?Setting $row): ?string
    {
        if ($row === null) {
            return null;
        }

        try {
            $encrypted = json_decode($row->value, true, flags: JSON_THROW_ON_ERROR);
            if (is_string($encrypted)) {
                return $this->nonEmpty(Crypt::decryptString($encrypted));
            }
        } catch (DecryptException|\JsonException) {
            // A broken or rotated APP_KEY must never silently switch a stored credential to an environment value.
        }

        return null;
    }

    private function nonEmpty(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private function audit(string $event, string $field, User $admin): void
    {
        activity('SECURITY')->causedBy($admin)->event($event)
            ->withProperties(['field' => $field])->log($event);
    }
}
