<?php

namespace Playerarm123\SlipReader\Tests\Unit\Slip;

use PHPUnit\Framework\TestCase;
use Playerarm123\SlipReader\Bank\Money;
use Playerarm123\SlipReader\Slip\Transactor;
use Playerarm123\SlipReader\Slip\TransactorType;
use Playerarm123\SlipReader\Slip\TransferSlip;

class TransferSlipTest extends TestCase
{
    public function test_from_bank_without_fee_and_raw_data_still_works(): void
    {
        // รูปแบบการเรียกก่อน v0.2.0
        $slip = TransferSlip::fromBank(
            'qr',
            'ref',
            Money::from(10000),
            '2024-01-15T14:30:00+07:00',
            Transactor::fromBank(TransactorType::Sender, null, null),
            Transactor::fromBank(TransactorType::Receiver, null, null),
        );

        $this->assertTrue($slip->fee()->isZero());
        $this->assertNull($slip->rawData());
        $this->assertSame(10000, $slip->amount()->amount);
    }

    public function test_from_bank_keeps_fee_and_raw_data(): void
    {
        $raw = ['transRef' => 'ref', 'fee' => 5];

        $slip = TransferSlip::fromBank(
            'qr',
            'ref',
            Money::from(10000),
            '2024-01-15T14:30:00+07:00',
            Transactor::fromBank(TransactorType::Sender, null, null),
            Transactor::fromBank(TransactorType::Receiver, null, null),
            fee: Money::from(500),
            rawData: $raw,
        );

        $this->assertSame(500, $slip->fee()->amount);
        $this->assertSame($raw, $slip->rawData());

        $restored = unserialize(serialize($slip));
        $this->assertEquals($slip, $restored);
        $this->assertSame($raw, $restored->rawData());
    }

    public function test_slip_serialized_before_fee_and_raw_data_existed_can_be_read(): void
    {
        $serialized = serialize(TransferSlip::fromBank(
            'qr',
            'ref',
            Money::from(10000),
            '2024-01-15T14:30:00+07:00',
            Transactor::fromBank(TransactorType::Sender, null, null),
            Transactor::fromBank(TransactorType::Receiver, null, null),
        ));
        // จำลอง payload ที่ cache ไว้จาก v0.1.0 ซึ่งยังไม่มี property fee และ rawData
        $old = preg_replace('/s:\d+:"\0[^"]*\0fee";.*$/s', '}', $serialized);
        $old = preg_replace('/^(O:\d+:"[^"]+":)9:/', '${1}7:', $old);
        $this->assertStringNotContainsString('rawData', $old);

        $slip = unserialize($old);

        $this->assertInstanceOf(TransferSlip::class, $slip);
        $this->assertSame('ref', $slip->ref());
        $this->assertTrue($slip->fee()->isZero());
        $this->assertNull($slip->rawData());
    }
}
