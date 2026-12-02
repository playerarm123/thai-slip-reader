<?php

namespace Playerarm123\SlipReader\Slip;

use Playerarm123\SlipReader\Bank\AccountName;
use Playerarm123\SlipReader\Bank\AccountNumber;
use Playerarm123\SlipReader\Bank\BankAccountNumber;


/**
 * ผู้ทำธุรกรรมการเงิน ผู้โอน หรือ ผู้รับ
 */
final class Transactor
{
    private function __construct(
        private SlipProvider $slipProvider,
        private TransactorType $type,
        private ?AccountNumber $accountNumber,
        /** @var AccountName|null ชื่อบัญชีภาษาไทย */
        private ?AccountName $nameTh,
        /** @var AccountName|null ชื่อบัญชีภาษาอังกฤษ */
        private ?AccountName $nameEn,
        /** @var TransactorProxy|null proxy เช่น พร้อมเพย์ หรือ wallet */
        private ?TransactorProxy $proxy,
    )
    {
    }

    public static function fromBank(TransactorType $type,?BankAccountNumber $bankAccountNumber,?AccountName $nameTh,?AccountName $nameEn = null,?TransactorProxy $proxy = null):self
    {
        return new self(SlipProvider::Bank,$type,$bankAccountNumber,$nameTh,$nameEn,$proxy);
    }

    public function slipProvider():SlipProvider
    {
        return $this->slipProvider;
    }
    public function type():TransactorType
    {
        return $this->type;
    }
    /**
     * ชื่อบัญชี ใช้ภาษาไทยก่อน ถ้าไม่มีค่อยใช้ภาษาอังกฤษ
     */
    public function accountName():?AccountName
    {
        return $this->nameTh ?? $this->nameEn;
    }
    public function accountNameTh():?AccountName
    {
        return $this->nameTh;
    }
    public function accountNameEn():?AccountName
    {
        return $this->nameEn;
    }
    public function accountNumber():?AccountNumber
    {
        return $this->accountNumber;
    }
    public function proxy():?TransactorProxy
    {
        return $this->proxy;
    }

}
