<?php

namespace Playerarm123\SlipReader\Drivers\EasySlip;

use Playerarm123\SlipReader\Exceptions\SlipReaderConfigException;

/**
 * config ของ EasySlip สำหรับ tenant หนึ่ง
 *
 * token เป็น null ได้ (tenant ยังไม่ได้ตั้งค่า) client จะตอบ NOT_CONFIGURED โดยไม่เรียก API
 * token ไม่ถูกแสดงใน var_dump / print_r / dd()
 */
final class EasySlipConfig
{
    private const DEFAULT_TIMEOUT = 15;
    private const MASKED_TOKEN = '********';

    private ?string $accessToken;

    private function __construct(
        public readonly string $url,
        #[\SensitiveParameter] ?string $accessToken,
        public readonly int $timeout,
        public readonly bool $checkDuplicate,
    ) {
        $this->accessToken = $accessToken;
    }

    /**
     * @param array{url?: mixed, access_token?: mixed, timeout?: mixed, check_duplicate?: mixed} $config
     */
    public static function fromArray(#[\SensitiveParameter] array $config): self
    {
        $url = $config['url'] ?? null;
        if (!is_string($url) || trim($url) === '') {
            throw SlipReaderConfigException::missingOption(EasySlipDriver::NAME, 'url');
        }

        $timeout = $config['timeout'] ?? self::DEFAULT_TIMEOUT;
        if (!is_numeric($timeout) || (int) $timeout < 1) {
            throw SlipReaderConfigException::invalidOption(EasySlipDriver::NAME, 'timeout');
        }

        $token = $config['access_token'] ?? null;
        $token = is_string($token) && trim($token) !== '' ? trim($token) : null;

        return new self(trim($url), $token, (int) $timeout, (bool) ($config['check_duplicate'] ?? false));
    }

    public function isConfigured(): bool
    {
        return $this->accessToken !== null;
    }

    public function accessToken(): ?string
    {
        return $this->accessToken;
    }

    public function __debugInfo(): array
    {
        return [
            'url' => $this->url,
            'accessToken' => $this->accessToken === null ? null : self::MASKED_TOKEN,
            'timeout' => $this->timeout,
            'checkDuplicate' => $this->checkDuplicate,
        ];
    }
}
