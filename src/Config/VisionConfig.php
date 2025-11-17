<?php

declare(strict_types=1);

namespace BlackCat\Vision\Config;

use InvalidArgumentException;

final class VisionConfig
{
    /** @var array<string,mixed> */
    private array $payload;

    private function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Vision config missing: {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new InvalidArgumentException('Vision config must return array.');
        }

        $profileEnv = self::loadProfileEnv($data);
        return new self(self::resolve($data, $profileEnv));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(self::resolve($payload, []));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function datasetDefinitions(): array
    {
        $datasets = $this->payload['datasets'] ?? [];
        return array_values(array_filter(is_array($datasets) ? $datasets : []));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function modelDefinitions(): array
    {
        $models = $this->payload['models'] ?? [];
        return array_values(array_filter(is_array($models) ? $models : []));
    }

    public function predictionsFile(): string
    {
        $pipeline = $this->payload['pipeline'] ?? [];
        return (string)($pipeline['predictions_file'] ?? (__DIR__ . '/../../var/predictions.ndjson'));
    }

    public function artifactsDir(): string
    {
        $pipeline = $this->payload['pipeline'] ?? [];
        return (string)($pipeline['artifacts_dir'] ?? (__DIR__ . '/../../var/artifacts'));
    }

    public function reportsDir(): string
    {
        $pipeline = $this->payload['pipeline'] ?? [];
        return (string)($pipeline['reports_dir'] ?? (__DIR__ . '/../../var/reports'));
    }

    public function telemetryFile(): ?string
    {
        $file = $this->payload['telemetry']['prometheus_file'] ?? null;
        return is_string($file) ? $file : null;
    }

    public function databaseOutboxFile(): ?string
    {
        $file = $this->payload['integrations']['database_outbox'] ?? null;
        return is_string($file) ? $file : null;
    }

    public function orchestratorWorkflow(): ?string
    {
        $workflow = $this->payload['integrations']['orchestrator']['workflow'] ?? null;
        return is_string($workflow) ? $workflow : null;
    }

    public function orchestratorConfigFile(): ?string
    {
        $file = $this->payload['integrations']['orchestrator']['config_file'] ?? null;
        return is_string($file) ? $file : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function authBridgeConfig(): ?array
    {
        $config = $this->payload['integrations']['auth'] ?? null;
        return is_array($config) ? $config : null;
    }

    public function cryptoContext(): string
    {
        $context = $this->payload['crypto']['context'] ?? 'vision.pipeline';
        return (string)$context;
    }

    /**
     * @return array<string,mixed>
     */
    public function securityPolicy(): array
    {
        $policy = $this->payload['security'] ?? [];
        return is_array($policy) ? $policy : [];
    }

    /**
     * @return array<string,mixed>
     */
    public function raw(): array
    {
        return $this->payload;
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
