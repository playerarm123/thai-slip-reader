<?php

namespace Playerarm123\SlipReader\Slip;

use Playerarm123\SlipReader\Exceptions\AccountNumberException;
use Playerarm123\SlipReader\Bank\AccountNumber;

/**
 * proxy ของผู้ทำธุรกรรม เช่น เบอร์พร้อมเพย์ หรือ wallet ID
 */
final class TransactorProxy
{
    private function __construct(
        private ProxyType $type,
        /** @var string เลข proxy ตามที่ได้มา อาจถูก mask เช่น "XXXXX1234XXX" */
        private string $account,
    )
    {
    }

    public static function from(ProxyType $type, string $account): self
    {
        return new self($type, $account);
    }

    public function type(): ProxyType
    {
        return $this->type;
    }
    public function account(): string
    {
        return $this->account;
    }
    /**
     * เลข proxy ในรูป AccountNumber เพื่อใช้ isMasked() / matches() เทียบเลขที่ถูก mask
     *
     * คืน null ถ้าเป็น email หรือไม่มีตัวเลขเลย
     */
    public function accountNumber(): ?AccountNumber
    {
        if ($this->type === ProxyType::Email) {
            return null;
        }
        try {
            return AccountNumber::from($this->account);
        } catch (AccountNumberException) {
            return null;
        }
    }
}
