<?php

namespace Playerarm123\SlipReader\Slip;

use Playerarm123\SlipReader\Bank\Money;

final class TransferSlip
{
    private function __construct(
        /**
         * @var string qr string ที่ได้จากการอ่าน QR Code บนสลิปการโอน
         */
        private string $qrString,
        /**
         * @var string รหัสอ้างอิงการทำธุรกรรมบนสลิป
         */
        private string $ref,
        /** @var Money จำนวนที่โอน */
        private Money $amount,
        /** @var string วันเวลาที่ทำธุรกรรม (ISO 8601 เช่น 2024-01-15T14:30:00+07:00) */
        private string $transactionDate,
        private SlipProvider $provider,
        private Transactor $sender,
        private Transactor $receiver,
        /** @var Money ค่าธรรมเนียมการโอน เป็น 0 ถ้าผู้ให้บริการไม่ส่งมา */
        private Money $fee,
        /**
         * @var array|null ข้อมูลสลิปดิบจากผู้ให้บริการ (EasySlip คือ data.rawSlip)
         *
         * มีชื่อและเลขบัญชีของลูกค้า ห้ามใส่ใน log หรือ exception message
         */
        private ?array $rawData,
    )
    {
    }

    /**
     * สลิปโอนเงินผ่านธนาคาร
     */
    public static function fromBank(
        string $qrString,
        string $ref,
        Money $amount,
        string $transactionDate,
        Transactor $sender,
        Transactor $receiver,
        ?Money $fee = null,
        ?array $rawData = null,
    ): self {
        return new self(
            $qrString,
            $ref,
            $amount,
            $transactionDate,
            SlipProvider::Bank,
            $sender,
            $receiver,
            $fee ?? Money::zero(),
            $rawData,
        );
    }

    public function qrString(): string
    {
        return $this->qrString;
    }
    public function ref(): string
    {
        return $this->ref;
    }
    public function amount(): Money
    {
        return $this->amount;
    }
    public function transactionDate(): string
    {
        return $this->transactionDate;
    }
    public function provider(): SlipProvider
    {
        return $this->provider;
    }
    public function sender(): Transactor
    {
        return $this->sender;
    }
    public function receiver(): Transactor
    {
        return $this->receiver;
    }
    /**
     * ค่าธรรมเนียมการโอน เป็น Money::zero() ถ้าผู้ให้บริการไม่ส่งมา
     */
    public function fee(): Money
    {
        // ?? รองรับ object ที่ serialize ไว้ตั้งแต่ v0.1.0 (ยังไม่มี property นี้ จึง uninitialized หลัง unserialize)
        return $this->fee ?? Money::zero();
    }
    /**
     * ข้อมูลสลิปดิบจากผู้ให้บริการ ไว้เก็บลงฐานข้อมูลเพื่อตรวจย้อนหลัง null ถ้าไม่มี
     *
     * มีชื่อและเลขบัญชีของลูกค้า ห้ามใส่ใน log หรือ exception message
     */
    public function rawData(): ?array
    {
        return $this->rawData ?? null;
    }
}
