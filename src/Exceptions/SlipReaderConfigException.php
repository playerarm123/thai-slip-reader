<?php

namespace Playerarm123\SlipReader\Exceptions;

use InvalidArgumentException;

/**
 * ตั้งค่า slip reader ผิด เป็น bug ของการตั้งค่า ไม่ใช่ผลการอ่านสลิป
 *
 * ไม่ใส่ค่าของ config ลงใน message เพราะอาจเป็น access token
 */
final class SlipReaderConfigException extends InvalidArgumentException
{
    public static function unknownDriver(string $driver): self
    {
        return new self("ไม่รู้จัก slip reader driver [{$driver}]");
    }

    public static function missingOption(string $driver, string $option): self
    {
        return new self("slip reader driver [{$driver}] ไม่ได้ตั้งค่า [{$option}]");
    }

    public static function invalidOption(string $driver, string $option): self
    {
        return new self("ค่า [{$option}] ของ slip reader driver [{$driver}] ไม่ถูกต้อง");
    }
}
