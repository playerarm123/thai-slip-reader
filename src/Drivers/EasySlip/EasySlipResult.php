<?php

namespace Playerarm123\SlipReader\Drivers\EasySlip;

final class EasySlipResult
{
    private function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly array $data,
        /** @var int HTTP status, 0 = ไม่ได้ส่ง request, 500 = เชื่อมต่อไม่ได้, 999 = error อื่น */
        public readonly int $status,
        public readonly ?string $errorMessage,
        public readonly ?string $errorCode,
    ) {
    }

    public static function success(array $data, string $message, int $status): self
    {
        return new self(true, $message, $data, $status, null, null);
    }

    public static function fail(array $data, string $message, int $status, ?string $errorMessage = null, ?string $errorCode = null): self
    {
        return new self(false, $message, $data, $status, $errorMessage, $errorCode);
    }
}
