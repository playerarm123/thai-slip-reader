<?php

namespace Playerarm123\SlipReader\Slip;

/**
 * ประเภทของ proxy (พร้อมเพย์ / wallet) ที่ใช้แทนเลขบัญชีธนาคาร
 */
enum ProxyType: string
{
    /** เลขบัตรประชาชน */
    case NationalId = 'NATID';
    /** เบอร์โทรศัพท์ */
    case PhoneNumber = 'MSISDN';
    /** e-Wallet ID */
    case EWalletId = 'EWALLETID';
    case Email = 'EMAIL';
    /** Biller ID (ร้านค้า/ผู้ให้บริการรับชำระ) */
    case BillerId = 'BILLERID';
    /** type ว่างหรือไม่รู้จัก */
    case Unknown = 'UNKNOWN';
}
