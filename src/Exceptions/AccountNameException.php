<?php

namespace Playerarm123\SlipReader\Exceptions;

use InvalidArgumentException;

/**
 * ค่าที่ส่งให้ AccountName ไม่ถูกต้อง
 *
 * ไม่ใส่ชื่อบัญชีลงใน message เพราะ message อาจถูกเขียนลง log
 */
class AccountNameException extends InvalidArgumentException
{
    public static function withoutName(): self
    {
        return new self("ชื่อบัญชีธนาคารต้องมีชื่ออย่างน้อย 1 คำ (ไม่นับคำนำหน้า)");
    }
}
