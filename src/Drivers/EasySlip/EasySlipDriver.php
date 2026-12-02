<?php

namespace Playerarm123\SlipReader\Drivers\EasySlip;

use Illuminate\Support\Facades\Log;
use Playerarm123\SlipReader\Bank\AccountName;
use Playerarm123\SlipReader\Bank\BankAccountNumber;
use Playerarm123\SlipReader\Bank\BankCode;
use Playerarm123\SlipReader\Bank\Money;
use Playerarm123\SlipReader\Contracts\SlipDriver;
use Playerarm123\SlipReader\Exceptions\AccountNameException;
use Playerarm123\SlipReader\Exceptions\AccountNumberException;
use Playerarm123\SlipReader\Slip\ProxyType;
use Playerarm123\SlipReader\Slip\SlipReadingResult;
use Playerarm123\SlipReader\Slip\Transactor;
use Playerarm123\SlipReader\Slip\TransactorProxy;
use Playerarm123\SlipReader\Slip\TransactorType;
use Playerarm123\SlipReader\Slip\TransferSlip;

final class EasySlipDriver implements SlipDriver
{
    public const NAME = 'easy_slip';

    private const INVALID_RESPONSE_CODE = 'INVALID_RESPONSE';

    public function __construct(
        private EasySlipClient $client,
        private string $locale = 'th',
    ) {
    }

    public function readBankQr(string $qrString): SlipReadingResult
    {
        $easySlipResult = $this->client->verifyBank($qrString);
        if (!$easySlipResult->success) {
            return SlipReadingResult::failed($easySlipResult->message, $easySlipResult->errorCode, $easySlipResult->errorMessage);
        }

        $slip = $this->toBankTransferSlip($qrString, $easySlipResult);
        if ($slip === null) {
            return SlipReadingResult::failed(
                (string) __('slip-reader::messages.invalid_response', [], $this->locale),
                self::INVALID_RESPONSE_CODE,
                'Missing required fields in rawSlip',
            );
        }

        return SlipReadingResult::success($slip);
    }

    /**
     * แปลง data.rawSlip ของ EasySlip v2 (/v2/verify/bank) เป็น TransferSlip
     *
     * คืน null ถ้าข้อมูลที่จำเป็น (transRef, date, amount, sender, receiver) ไม่ครบ
     */
    private function toBankTransferSlip(string $qrString, EasySlipResult $easySlipResult): ?TransferSlip
    {
        $rawSlip = data_get($easySlipResult->data, 'data.rawSlip');

        $ref = data_get($rawSlip, 'transRef');
        $date = data_get($rawSlip, 'date');
        $amount = data_get($rawSlip, 'amount.amount');
        $sender = data_get($rawSlip, 'sender');
        $receiver = data_get($rawSlip, 'receiver');

        if (
            !is_string($ref) || $ref === ''
            || !is_string($date) || $date === ''
            || !is_numeric($amount) || $amount < 0
            || !is_array($sender)
            || !is_array($receiver)
        ) {
            // ไม่ log ทั้ง rawSlip เพราะมีชื่อและเลขบัญชีของลูกค้า
            Log::warning('Easy slip returned an incomplete rawSlip', [
                'hasTransRef' => is_string($ref) && $ref !== '',
                'hasDate' => is_string($date) && $date !== '',
                'amount' => $amount,
                'hasSender' => is_array($sender),
                'hasReceiver' => is_array($receiver),
            ]);
            return null;
        }

        return TransferSlip::fromBank(
            $qrString,
            $ref,
            Money::fromMajorUnit($amount),
            $date,
            $this->toBankTransactor(TransactorType::Sender, $sender),
            $this->toBankTransactor(TransactorType::Receiver, $receiver),
            $this->toFee(data_get($rawSlip, 'fee')),
            $rawSlip,
        );
    }

    /**
     * fee ของ v2 อยู่ที่ data.rawSlip.fee (v1 อยู่ที่ data.fee) หน่วยเป็นบาทเหมือน amount.amount
     *
     * ไม่ส่งมา ไม่ใช่ตัวเลข หรือติดลบ ถือว่าไม่มีค่าธรรมเนียม
     */
    private function toFee(mixed $fee): Money
    {
        if (!is_numeric($fee) || $fee < 0) {
            return Money::zero();
        }
        return Money::fromMajorUnit($fee);
    }

    /**
     * แปลงข้อมูลผู้โอน/ผู้รับของ EasySlip เป็น Transactor
     *
     * - เลขบัญชีใช้ account.bank.account เท่านั้น (proxy เช่น เบอร์พร้อมเพย์ ไม่ใช่เลขบัญชีธนาคาร)
     *   และจะเป็น null ถ้าไม่รู้จักรหัสธนาคาร หรือเลขบัญชีถูก mask จนไม่มีตัวเลข
     * - เก็บชื่อทั้งภาษาไทยและอังกฤษ ภาษาที่ไม่มีมา (หรือไม่มีชื่อจริง) จะเป็น null
     * - proxy มาจาก account.proxy เก็บแยกจากเลขบัญชี (เช่นโอนเข้า wallet ที่ไม่มีเลขบัญชีธนาคาร)
     */
    private function toBankTransactor(TransactorType $type, array $party): Transactor
    {
        return Transactor::fromBank(
            $type,
            $this->toBankAccountNumber(data_get($party, 'bank.id'), data_get($party, 'account.bank.account')),
            $this->toAccountName(data_get($party, 'account.name.th')),
            $this->toAccountName(data_get($party, 'account.name.en')),
            $this->toProxy(data_get($party, 'account.proxy')),
        );
    }

    /**
     * คืน null ถ้าไม่มี proxy หรือไม่มีเลข proxy ส่วน type ที่ว่างหรือไม่รู้จักจะเป็น ProxyType::Unknown
     */
    private function toProxy(mixed $proxy): ?TransactorProxy
    {
        $account = data_get($proxy, 'account');
        if (!is_array($proxy) || !is_string($account) || trim($account) === '') {
            return null;
        }
        return TransactorProxy::from($this->toProxyType(data_get($proxy, 'type')), $account);
    }

    /**
     * EasySlip ส่ง type ตามรหัสของ PromptPay (NATID, MSISDN, ...) บางครั้งเป็นตัวเล็กหรือค่าว่าง
     */
    private function toProxyType(mixed $type): ProxyType
    {
        if (!is_string($type)) {
            return ProxyType::Unknown;
        }
        return ProxyType::tryFrom(strtoupper(trim($type))) ?? ProxyType::Unknown;
    }

    private function toBankAccountNumber(mixed $bankId, mixed $accountNumber): ?BankAccountNumber
    {
        if (!is_string($bankId) || !is_string($accountNumber)) {
            return null;
        }
        $bankCode = BankCode::tryFrom($bankId);
        if ($bankCode === null) {
            return null;
        }
        try {
            return BankAccountNumber::fromBank($bankCode, $accountNumber);
        } catch (AccountNumberException) {
            return null;
        }
    }

    private function toAccountName(mixed $name): ?AccountName
    {
        if (!is_string($name) || trim($name) === '') {
            return null;
        }
        try {
            return AccountName::from($name);
        } catch (AccountNameException) {
            return null;
        }
    }
}
