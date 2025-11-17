<?php

declare(strict_types=1);

namespace BlackCat\Vision;

/**
 * Auto-generated descriptor stub to anchor blackcat-vision source tree.
 * Populate orchestrators/services per docs/ROADMAP.md.
 */
final class Manifest
{
    public const REPOSITORY = 'blackcat-vision';

    public static function describe(): array
    {
        return [
            'repository' => self::REPOSITORY,
            'role' => 'Computer vision AI.',
            'integrations' => 'Document capture, identity verification modules integrated with auth/security.',
            'status' => 'bootstrap',
        ];
    }
}
