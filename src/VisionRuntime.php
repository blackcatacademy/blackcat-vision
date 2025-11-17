<?php

declare(strict_types=1);

namespace BlackCat\Vision;

use BlackCat\Vision\Config\VisionConfig;
use BlackCat\Vision\Dataset\DatasetRegistry;
use BlackCat\Vision\Integration\AuthBridge;
use BlackCat\Vision\Integration\CryptoBridge;
use BlackCat\Vision\Integration\DatabaseBridge;
use BlackCat\Vision\Integration\OrchestratorBridge;
use BlackCat\Vision\Model\ModelRegistry;
use BlackCat\Vision\Pipeline\PipelineRunner;
use BlackCat\Vision\Security\SecurityScanner;
use BlackCat\Vision\Telemetry\VisionMetrics;

final class VisionRuntime
{
    private function __construct(
        private readonly VisionConfig $config,
        private readonly DatasetRegistry $datasets,
        private readonly ModelRegistry $models,
        private readonly PipelineRunner $pipeline,
        private readonly VisionMetrics $metrics,
        private readonly SecurityScanner $security,
        private readonly AuthBridge $auth,
        private readonly CryptoBridge $crypto,
        private readonly DatabaseBridge $database,
        private readonly OrchestratorBridge $orchestrator,
    ) {
    }

    public static function fromFile(string $path): self
    {
        return self::boot(VisionConfig::fromFile($path));
    }

    public static function boot(VisionConfig $config): self
    {
        $datasets = new DatasetRegistry($config->datasetDefinitions());
        $models = new ModelRegistry($config->modelDefinitions());
        $metrics = new VisionMetrics($config->telemetryFile());
        $database = DatabaseBridge::boot($config->databaseOutboxFile());
        $crypto = CryptoBridge::boot($config->cryptoContext());
        $auth = AuthBridge::boot($config->authBridgeConfig());

        $rawIntegrations = $config->raw()['integrations'] ?? [];
        $orchestratorConfig = is_array($rawIntegrations['orchestrator'] ?? null) ? $rawIntegrations['orchestrator'] : [];
        $mirrorFile = is_string($orchestratorConfig['mirror_file'] ?? null) ? $orchestratorConfig['mirror_file'] : null;
        $orchestrator = OrchestratorBridge::boot(
            $config->orchestratorWorkflow(),
            $config->orchestratorConfigFile(),
            $mirrorFile,
        );

        $pipeline = new PipelineRunner(
            datasets: $datasets,
            models: $models,
            metrics: $metrics,
            database: $database,
            crypto: $crypto,
            orchestrator: $orchestrator,
            auth: $auth,
            predictionsFile: $config->predictionsFile(),
            reportsDir: $config->reportsDir(),
            artifactsDir: $config->artifactsDir(),
        );

        $security = new SecurityScanner($config, $datasets, $models);

        return new self($config, $datasets, $models, $pipeline, $metrics, $security, $auth, $crypto, $database, $orchestrator);
    }

    public function config(): VisionConfig
    {
        return $this->config;
    }

    public function datasets(): DatasetRegistry
    {
        return $this->datasets;
    }

    public function models(): ModelRegistry
    {
        return $this->models;
    }

    public function pipeline(): PipelineRunner
    {
        return $this->pipeline;
    }

    public function metrics(): VisionMetrics
    {
        return $this->metrics;
    }

    public function security(): SecurityScanner
    {
        return $this->security;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    public function integrationsStatus(): array
    {
        return [
            'auth' => $this->auth->describe(),
            'crypto' => $this->crypto->describe(),
            'database' => $this->database->describe(),
            'orchestrator' => $this->orchestrator->describe(),
        ];
    }
}
