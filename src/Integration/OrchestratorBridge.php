<?php

declare(strict_types=1);

namespace BlackCat\Vision\Integration;

use BlackCat\Orchestrator\Config\OrchestratorConfig;
use BlackCat\Orchestrator\Orchestrator;
use Throwable;

final class OrchestratorBridge
{
    private function __construct(
        private readonly ?Orchestrator $orchestrator,
        private readonly ?string $workflow,
        private readonly ?string $mirrorFile
    ) {
        if ($this->mirrorFile !== null) {
            $dir = dirname($this->mirrorFile);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    public static function boot(?string $workflow, ?string $configFile, ?string $mirrorFile): self
    {
        $orchestrator = null;
        if ($workflow !== null && class_exists(Orchestrator::class)) {
            try {
                $config = $configFile && is_file($configFile)
                    ? OrchestratorConfig::fromFile($configFile)
                    : OrchestratorConfig::fromArray(['workflows' => []]);
                $orchestrator = Orchestrator::boot($config);
            } catch (Throwable) {
                $orchestrator = null;
            }
        }

        return new self($orchestrator, $workflow, $mirrorFile);
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function dispatch(array $payload): ?string
    {
        if ($this->orchestrator !== null && $this->workflow !== null) {
            try {
                return $this->orchestrator->dispatch($this->workflow, $payload);
            } catch (Throwable) {
                // fallthrough to mirror file
            }
        }

        if ($this->mirrorFile === null || $this->workflow === null) {
            return null;
        }

        $jobId = uniqid('vision-job-', true);
        $line = [
            'job_id' => $jobId,
            'workflow' => $this->workflow,
            'payload' => $payload,
            'recorded_at' => date(DATE_ATOM),
        ];
        file_put_contents($this->mirrorFile, json_encode($line, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
        return $jobId;
    }

    /**
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        return [
            'workflow' => $this->workflow,
            'connected' => $this->orchestrator !== null,
        ];
    }
}
