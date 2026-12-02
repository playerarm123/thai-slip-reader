<?php

namespace Playerarm123\SlipReader\Bank;

use InvalidArgumentException;
use Stringable;

/**
 * จำนวนเงินสกุลบาท เก็บเป็นสตางค์ (integer) เพื่อเลี่ยงความคลาดเคลื่อนของ float
 *
 * ระบบรองรับสกุลเดียวโดยตั้งใจ — ถ้าวันหน้าต้องรองรับหลายสกุล
 * ต้องเพิ่มคอลัมน์เก็บสกุลเงินและกฎการแปลงค่าไปพร้อมกัน ไม่ใช่แค่เพิ่ม enum
 */
final readonly class Money implements Stringable
{
    private const MINOR_UNIT_DECIMALS = 2;

    private const CURRENCY_CODE = 'THB';

    private function __construct(
        public int $amount,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException('Money amount cannot be negative.');
        }
    }

    public static function from(int $amount): self
    {
        return new self($amount);
    }


    public static function fromMajorUnit(float|string|self $amount): self
    {
        if ($amount instanceof self) {
            return $amount;
        }
        return new self((int) round(((float) $amount) * (10 ** self::MINOR_UNIT_DECIMALS)));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function subtract(self $other): self
    {
        return new self($this->amount - $other->amount);
    }

    public function multiply(int|float $multiplier): self
    {
        if ($multiplier < 0) {
            throw new InvalidArgumentException('Multiplier cannot be negative.');
        }

        return new self((int) round($this->amount * $multiplier));
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount;
    }

    public function greaterThan(self $other): bool
    {
        return $this->amount > $other->amount;
    }

    public function greaterThanOrEqual(self $other): bool
    {
        return $this->amount >= $other->amount;
    }

    public function lessThan(self $other): bool
    {
        return $this->amount < $other->amount;
    }

    public function lessThanOrEqual(self $other): bool
    {
        return $this->amount <= $other->amount;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    /**
     * คืน **string** ไม่ใช่ float — ค่านี้มีปลายทางเดียวคือ JSON ที่ส่งออกไปให้ client
     * ซึ่ง float ทำให้ 0.1 + 0.2 กลายเป็น 0.30000000000000004 ที่ฝั่งไหนก็ได้ระหว่างทาง
     *
     * ผลพลอยได้ที่ต้องการคือ **ค่าที่ส่งออกเอาไปคำนวณต่อไม่ได้** — ใครเผลอบวกลบกับ
     * ผลลัพธ์ของ method นี้จะโดน phpstan ตีกลับ แล้วต้องย้ายไปคำนวณด้วย `add()` /
     * `subtract()` บน Money ตามที่ควรเป็น (ห้ามแก้ด้วยการ cast ทับ)
     *
     * ทศนิยมถูกตรึงไว้ 2 ตำแหน่งเสมอ — 500 บาทออกเป็น `"500.00"` ไม่ใช่ `"500"`
     * เพื่อให้ client ไม่ต้องเดารูปแบบ และไม่มี separator หลักพันเพราะเป็นค่าที่
     * เครื่องอ่าน ไม่ใช่ค่าที่คนอ่าน (ตัวที่คนอ่านคือ `format()`)
     */
    public function toMajorUnit(): string
    {
        return number_format($this->majorUnit(), self::MINOR_UNIT_DECIMALS, '.', '');
    }

    public function format(): string
    {
        return number_format($this->majorUnit(), self::MINOR_UNIT_DECIMALS) . ' ' . self::CURRENCY_CODE;
    }

    /**
     * float ตัวเดียวของทั้ง class อยู่ที่นี่และเป็น private — มันมีอายุแค่ในบรรทัดที่
     * `number_format()` แปลงเป็น string ทันที จึงไม่มีทางถูกเอาไปบวกลบสะสมความคลาดเคลื่อน
     */
    private function majorUnit(): float
    {
        return $this->amount / (10 ** self::MINOR_UNIT_DECIMALS);
    }

    public function __toString(): string
    {
        return $this->toMajorUnit();
    }
}
