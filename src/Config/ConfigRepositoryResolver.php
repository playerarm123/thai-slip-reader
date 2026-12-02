<?php

namespace Playerarm123\SlipReader\Config;

use Illuminate\Contracts\Config\Repository;
use Playerarm123\SlipReader\Contracts\SlipConfigResolver;

/**
 * resolver ตั้งต้นสำหรับแอปแบบ single-tenant อ่านค่าจาก config/slip-reader.php
 */
final class ConfigRepositoryResolver implements SlipConfigResolver
{
    public function __construct(
        private Repository $config,
    ) {
    }

    public function driverName(): string
    {
        return (string) $this->config->get('slip-reader.default');
    }

    public function configFor(string $driver): array
    {
        $credentials = $this->config->get("slip-reader.credentials.{$driver}", []);

        return is_array($credentials) ? $credentials : [];
    }
}
