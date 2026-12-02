<?php

namespace Playerarm123\SlipReader\Bank;


final class BankAccountNumber extends AccountNumber
{
    private BankCode $bankCode;

    protected function __construct(
        string $value,
        BankCode $bankCode,
    ) {
        parent::__construct($value);
        $this->bankCode = $bankCode;
    }

    public static function fromBank(BankCode $bankCode,string $accountNumber):self
    {
        return new self($accountNumber,$bankCode);
    }

    public function bankCode(): BankCode
    {
        return $this->bankCode;
    }
    /**
     * เป็นเลขบัญชีเต็ม ไม่ถูก mask และความยาวตรงตามที่ธนาคารกำหนด
     */
    public function isFullNumber(): bool
    {
        return !$this->isMasked() && $this->bankCode->isValidAccountNumber($this->value());
    }
    public function toArray():array
    {
        return [
            ...parent::toArray(),
            'bankCode'=>$this->bankCode,
        ];
    }
}
