<?php

namespace Playerarm123\SlipReader\Exceptions;

use InvalidArgumentException;

/**
 * ค่าที่ส่งให้ AccountNumber หรือ BankAccountNumber ไม่ถูกต้อง
 *
 * ไม่ใส่เลขบัญชีลงใน message เพราะ message อาจถูกเขียนลง log
 */
class AccountNumberException extends InvalidArgumentException
{
    public static function withoutDigits(): self
    {
        return new self("หมายเลขบัญชีต้องมีตัวเลขอย่างน้อย 1 หลัก");
    }

    public static function invalidDigitLength(int $length): self
    {
        return new self("จำนวนหลักต้องมากกว่า 0 (ได้รับ {$length})");
    }
}
