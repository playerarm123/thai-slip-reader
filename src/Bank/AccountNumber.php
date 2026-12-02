<?php

namespace Playerarm123\SlipReader\Bank;

use Playerarm123\SlipReader\Exceptions\AccountNumberException;

/**
 * หมายเลขบัญชี รองรับเลขที่ถูก mask บางหลัก (เช่นเลขบัญชีบนสลิป)
 *
 * mask อยู่ตรงไหนก็ได้ เช่น "xxx-x-x1234-x", "123-4-xxxxx-5"
 * ตัวอักษรที่นับเป็น mask คือ x, X, *, •, ● ส่วนตัวอื่นที่ไม่ใช่ตัวเลข (ขีด, ช่องว่าง) จะถูกตัดทิ้ง
 * หลักที่ถูก mask จะแทนด้วย MASK_CHARACTER ใน value() เพื่อให้ตำแหน่งของแต่ละหลักยังถูกต้อง
 */
class AccountNumber
{
    public const MASK_CHARACTER = 'x';

    private const MASK_PATTERN = '/[xX*\x{2022}\x{25CF}]/u';

    private string $value;
    private string $rawValue;

    protected function __construct(
        string $value,
    ) {
        $normalized = $this->normalize($value);
        if (!preg_match('/[0-9]/', $normalized)) {
            throw AccountNumberException::withoutDigits();
        }
        $this->rawValue = $value;
        $this->value = $normalized;
    }

    public static function from(string $accountNumber):self
    {
        return new self($accountNumber);
    }

    /**
     * แปลง mask ทุกแบบเป็น MASK_CHARACTER แล้วตัดทุกอย่างที่ไม่ใช่ตัวเลขหรือ mask ทิ้ง
     */
    private function normalize(string $value): string
    {
        $masked = preg_replace(self::MASK_PATTERN, self::MASK_CHARACTER, $value);
        return preg_replace('/[^0-9' . self::MASK_CHARACTER . ']/', '', $masked);
    }
    public function rawValue(): string
    {
        return $this->rawValue;
    }
    /**
     * เลขบัญชีที่ตัดตัวคั่นออกแล้ว หลักที่ถูก mask จะเป็น "x" เช่น "123-4-xxxxx-5" => "1234xxxxx5"
     */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * มีหลักที่ถูก mask อย่างน้อย 1 หลัก
     */
    public function isMasked(): bool
    {
        return str_contains($this->value, self::MASK_CHARACTER);
    }
    /**
     * เทียบกับเลขบัญชีอีกเลขทีละหลัก หลักที่ถูก mask (ฝั่งใดก็ได้) นับว่าตรงกันเสมอ
     *
     * ความยาวต้องเท่ากัน และต้องมีหลักที่เห็นทั้งสองฝั่งตรงกันอย่างน้อย 1 หลัก
     * เช่น "123-4-xxxxx-5" ตรงกับ "1234567895" แต่ไม่ตรงกับ "1234567890"
     */
    public function matches(self|string $other): bool
    {
        $otherValue = $other instanceof self ? $other->value() : $this->normalize($other);

        if (strlen($this->value) !== strlen($otherValue)) {
            return false;
        }

        $comparedDigits = 0;
        for ($i = 0; $i < strlen($this->value); $i++) {
            $mine = $this->value[$i];
            $theirs = $otherValue[$i];
            if ($mine === self::MASK_CHARACTER || $theirs === self::MASK_CHARACTER) {
                continue;
            }
            if ($mine !== $theirs) {
                return false;
            }
            $comparedDigits++;
        }

        return $comparedDigits > 0;
    }
    /**
     * $length ตัวท้ายของ value() ถ้าหลักท้ายถูก mask ผลจะมี "x" ปนอยู่ด้วย
     * เช่น "xxx-x-x1234-x" => getLastDigits(4) = "234x"
     */
    public function getLastDigits(int $length = 4): string
    {
        if ($length < 1) {
            throw AccountNumberException::invalidDigitLength($length);
        }
        return substr($this->value, -$length);
    }
    public function getLastFourDigits():string
    {
        return $this->getLastDigits(4);
    }
    public function toArray():array
    {
        return [
            'rawValue'=>$this->rawValue,
            'value'=>$this->value,
            'isMasked'=>$this->isMasked(),
        ];
    }
}
