<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'datasets' => [
        [
            'id' => 'doc-id',
            'name' => 'Document Verification Samples',
            'source' => __DIR__ . '/../docs/samples/documents',
            'tasks' => ['document-classification', 'face-match'],
            'retention_days' => 30,
            'db_table' => 'vision_documents',
            'labels' => ['id_card', 'passport'],
            'metadata' => [
                'owner' => 'vision-team',
                'security_tier' => 'restricted',
            ],
            'encryption' => [
                'enabled' => true,
                'context' => 'vision.documents',
            ],
        ],
        [
            'id' => 'edge-cameras',
            'name' => 'Edge Cameras (Retail)',
            'source' => __DIR__ . '/../docs/samples/retail-cameras',
            'tasks' => ['object-detection', 'anomaly'],
            'retention_days' => 7,
            'db_table' => 'vision_frames',
            'labels' => ['storefront', 'queue', 'inventory'],
            'metadata' => [
                'owner' => 'ops',
                'security_tier' => 'confidential',
            ],
            'encryption' => [
                'enabled' => true,
                'context' => 'vision.cameras',
            ],
        ],
    ],
    'models' => [
        [
            'id' => 'doc-matcher',
            'version' => '1.0.0',
            'type' => 'onnx',
            'entrypoint' => 'vision.doc.matcher',
            'artifact' => __DIR__ . '/../docs/models/doc-matcher.onnx',
            'hash' => '${file:' . __DIR__ . '/../docs/models/doc-matcher.sha1}',
            'signed_by' => '${env:BLACKCAT_VISION_SIGNER}',
            'supports' => ['doc-id'],
            'thresholds' => ['match' => 0.92],
        ],
        [
            'id' => 'edge-classifier',
            'version' => '0.4.0',
            'type' => 'onnx',
            'entrypoint' => 'vision.edge.classifier',
            'artifact' => __DIR__ . '/../docs/models/edge-classifier.onnx',
            'hash' => '${file:' . __DIR__ . '/../docs/models/edge-classifier.sha1}',
            'signed_by' => '${env:BLACKCAT_VISION_SIGNER}',
            'supports' => ['doc-id', 'edge-cameras'],
            'thresholds' => ['anomaly' => 0.80],
        ],
    ],
    'pipeline' => [
        'predictions_file' => __DIR__ . '/../var/predictions.ndjson',
        'artifacts_dir' => __DIR__ . '/../var/artifacts',
        'reports_dir' => __DIR__ . '/../var/reports',
    ],
    'telemetry' => [
        'prometheus_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'integrations' => [
        'database_outbox' => __DIR__ . '/../var/outbox.ndjson',
        'orchestrator' => [
            'workflow' => 'vision.pipeline',
            'config_file' => dirname(__DIR__) . '/../blackcat-orchestrator/config/example.orchestrator.php',
            'mirror_file' => __DIR__ . '/../var/orchestrator.ndjson',
        ],
        'auth' => [
            'config_file' => dirname(__DIR__) . '/../blackcat-auth/config/example.auth.php',
            'client_id' => 'vision-cli',
            'client_secret' => '${env:BLACKCAT_VISION_CLIENT_SECRET}',
            'scopes' => ['vision:pipeline', 'vision:datasets'],
        ],
    ],
    'crypto' => [
        'context' => 'vision.pipeline',
    ],
    'security' => [
        'allowed_models' => ['doc-matcher', 'edge-classifier'],
        'require_signed_artifacts' => true,
        'expected_tasks' => ['document-classification', 'face-match', 'anomaly', 'object-detection'],
    ],
];
