<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Vision\Config\VisionConfig;
use BlackCat\Vision\VisionRuntime;

$tempDir = sys_get_temp_dir() . '/vision-smoke-' . bin2hex(random_bytes(4));
mkdir($tempDir, 0775, true);

$config = VisionConfig::fromArray([
    'datasets' => [[
        'id' => 'demo',
        'name' => 'Demo Dataset',
        'source' => $tempDir . '/dataset',
        'tasks' => ['document-classification'],
        'labels' => ['id_card', 'passport'],
        'encryption' => ['context' => 'vision.demo'],
    ]],
    'models' => [[
        'id' => 'demo-model',
        'version' => '0.0.1',
        'entrypoint' => 'vision.demo.model',
        'artifact' => $tempDir . '/model.onnx',
        'supports' => ['demo'],
        'hash' => 'abc123',
        'signed_by' => 'local',
    ]],
    'pipeline' => [
        'predictions_file' => $tempDir . '/predictions.ndjson',
        'reports_dir' => $tempDir . '/reports',
        'artifacts_dir' => $tempDir . '/artifacts',
    ],
    'telemetry' => [
        'prometheus_file' => $tempDir . '/metrics.prom',
    ],
    'integrations' => [
        'database_outbox' => $tempDir . '/outbox.ndjson',
        'auth' => null,
        'orchestrator' => [
            'workflow' => 'vision.pipeline',
            'mirror_file' => $tempDir . '/orchestrator.ndjson',
        ],
    ],
    'crypto' => [
        'context' => 'vision.test',
    ],
    'security' => [
        'allowed_models' => ['demo-model'],
        'require_signed_artifacts' => true,
        'expected_tasks' => ['document-classification'],
    ],
]);

$runtime = VisionRuntime::boot($config);
$result = $runtime->pipeline()->run('demo', 'demo-model', ['limit' => 2]);
assert(($result['generated'] ?? 0) === 2);
assert(is_file($config->predictionsFile()));
assert($runtime->security()->run()['status'] === 'ok');

echo "Vision smoke test ok\n";
