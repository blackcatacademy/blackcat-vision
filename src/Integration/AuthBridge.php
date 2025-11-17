<?php

declare(strict_types=1);

namespace BlackCat\Vision\Integration;

use BlackCat\Auth\AuthManager;
use BlackCat\Auth\Config\AuthConfig;
use BlackCat\Auth\Identity\ArrayUserProvider;
use Throwable;

final class AuthBridge
{
    /** @param list<string> $scopes */
    private function __construct(
        private readonly ?AuthManager $manager,
        private readonly ?string $clientId,
        private readonly ?string $clientSecret,
        private readonly array $scopes
    ) {
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config): self
    {
        if ($config === null || !class_exists(AuthManager::class)) {
            return new self(null, null, null, []);
        }

        $file = $config['config_file'] ?? null;
        $clientId = is_string($config['client_id'] ?? null) ? $config['client_id'] : null;
        $clientSecret = is_string($config['client_secret'] ?? null) ? $config['client_secret'] : null;
        $scopes = array_values(array_filter(is_array($config['scopes'] ?? null) ? $config['scopes'] : []));

        $manager = null;
        if (is_string($file) && is_file($file)) {
            $raw = require $file;
            if (is_array($raw)) {
                $profileEnv = self::loadProfileEnv($raw);
                $resolved = self::resolve($raw, $profileEnv);
                $auth = $resolved['auth'] ?? [];
                $users = $resolved['seed_users'] ?? [];
                $manager = self::bootManager($auth, $users);
                if ($clientSecret === null && $clientId && isset($auth['clients'][$clientId]['secret'])) {
                    $candidate = $auth['clients'][$clientId]['secret'];
                    $clientSecret = is_string($candidate) ? $candidate : null;
                }
            }
        }

        return new self($manager, $clientId, $clientSecret, $scopes);
    }

    /**
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>|null
     */
    public function serviceToken(array $overrides = []): ?array
    {
        if ($this->manager === null) {
            return null;
        }

        $clientId = $overrides['client_id'] ?? $this->clientId;
        $clientSecret = $overrides['client_secret'] ?? $this->clientSecret;
        $scopes = $overrides['scopes'] ?? $this->scopes;

        if ($clientId === null || $clientSecret === null) {
            return null;
        }

        try {
            $pair = $this->manager->clientCredentials($clientId, $clientSecret, $scopes);
            return [
                'client_id' => $clientId,
                'scopes' => $scopes,
                'access_token' => $pair->accessToken,
                'expires_at' => $pair->expiresAt,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        return [
            'client_id' => $this->clientId,
            'scopes' => $this->scopes,
            'available' => $this->manager !== null,
        ];
    }

    /**
     * @param array<string,mixed> $auth
     * @param array<int,array<string,mixed>> $users
     */
    private static function bootManager(array $auth, array $users): ?AuthManager
    {
        try {
            $config = new AuthConfig(
                issuer: (string)($auth['issuer'] ?? 'blackcat-auth'),
                audience: (string)($auth['audience'] ?? 'blackcat-clients'),
                signingKey: (string)($auth['signing_key'] ?? base64_encode(random_bytes(32))),
                accessTtl: (int)($auth['access_ttl'] ?? 900),
                refreshTtl: (int)($auth['refresh_ttl'] ?? 604800),
                roles: is_array($auth['roles'] ?? null) ? $auth['roles'] : [],
                clients: is_array($auth['clients'] ?? null) ? $auth['clients'] : [],
                pkceWindow: (int)($auth['pkce_window'] ?? 300),
                publicBaseUrl: (string)($auth['public_base_url'] ?? 'blackcat-auth'),
                sessionTtl: isset($auth['session']['ttl']) ? (int)$auth['session']['ttl'] : null,
                sessionStore: is_array($auth['session']['store'] ?? null) ? $auth['session']['store'] : [],
                magicLinkTtl: isset($auth['magic_link']['ttl']) ? (int)$auth['magic_link']['ttl'] : null,
                magicLinkUrl: (string)($auth['magic_link']['url'] ?? ($auth['public_base_url'] ?? 'blackcat-auth') . '/magic'),
                webauthnRpId: isset($auth['webauthn']['rp_id']) ? (string)$auth['webauthn']['rp_id'] : null,
                webauthnRpName: isset($auth['webauthn']['rp_name']) ? (string)$auth['webauthn']['rp_name'] : null,
                eventsBufferSize: (int)($auth['events']['buffer_size'] ?? 200),
                eventWebhooks: array_values(array_filter(is_array($auth['events']['webhooks'] ?? null) ? $auth['events']['webhooks'] : [])),
            );

            $seed = array_map(static function ($user): array {
                $user['id'] = (string)($user['id'] ?? uniqid('vision-user-', true));
                $user['email'] = (string)($user['email'] ?? ($user['id'] . '@vision.local'));
                $user['password'] = (string)($user['password'] ?? 'secret');
                $user['roles'] = array_values(array_filter(is_array($user['roles'] ?? null) ? $user['roles'] : ['admin']));
                return $user;
            }, $users ?: [[
                'id' => 'vision-admin',
                'email' => 'vision-admin@example.com',
                'password' => 'secret',
                'roles' => ['admin'],
            ]]);

            $provider = new ArrayUserProvider($seed);
            return AuthManager::boot($config, $provider);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $m)) {
                return $profileEnv[$m[1]] ?? getenv($m[1]) ?: '';
            }
            if (preg_match('/^\$\{file:([^}]+)}/', $value, $m)) {
                return is_file($m[1]) ? trim((string)file_get_contents($m[1])) : '';
            }
            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $inner) {
                $resolved[$key] = self::resolve($inner, $profileEnv);
            }
            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $match = ($targetName && $configProfile->name() === $targetName)
                    || ($targetEnv && $configProfile->environment() === $targetEnv);
                if ($match) {
                    return $configProfile->env();
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            $match = ($targetName && ($candidate['name'] ?? null) === $targetName)
                || ($targetEnv && ($candidate['environment'] ?? null) === $targetEnv);
            if ($match) {
                $env = $candidate['env'] ?? [];
                return is_array($env) ? $env : [];
            }
        }

        return [];
    }
}
