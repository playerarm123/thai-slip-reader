<?php

namespace Playerarm123\SlipReader\Slip;

/**
 * ผลการอ่านสลิป
 */
final class SlipReadingResult
{
    private function __construct(
        /**
         * ผลการอ่าน
         *
         * @var boolean true = อ่านได้ , false = อ่านไม่ได้
         */
        public readonly bool $isRead,
        public readonly string $message,
        public readonly ?string $errorCode,
        public readonly ?string $errorMessage,
        public readonly ?TransferSlip $data,
    ) {}

    public static function failed(string $message, ?string $errorCode, ?string $errorMessage): self
    {
        return new self(false, $message, $errorCode, $errorMessage, null);
    }
    public static function success(TransferSlip $data, string $message = "Read successfully"): self
    {
        return new self(true, $message, null, null, $data);
    }
}
