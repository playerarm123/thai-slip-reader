<?php

namespace Playerarm123\SlipReader\Contracts;

use Playerarm123\SlipReader\Slip\SlipReadingResult;

/**
 * ผู้ให้บริการอ่านสลิป ทุกเจ้าต้องคืนผลในรูปแบบเดียวกัน
 */
interface SlipDriver
{
    /**
     * อ่านสลิปโอนเงินธนาคารจาก string ที่ได้จาก QR Code บนสลิป
     */
    public function readBankQr(string $qrString): SlipReadingResult;
}
