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
    ): self {
        return new self($qrString, $ref, $amount, $transactionDate, SlipProvider::Bank, $sender, $receiver);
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
}
