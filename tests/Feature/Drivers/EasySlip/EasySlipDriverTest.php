<?php

namespace Playerarm123\SlipReader\Tests\Feature\Drivers\EasySlip;

use Playerarm123\SlipReader\Bank\BankCode;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipClient;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipConfig;
use Playerarm123\SlipReader\Slip\ProxyType;
use Playerarm123\SlipReader\Slip\SlipProvider;
use Playerarm123\SlipReader\Slip\SlipReadingResult;
use Playerarm123\SlipReader\Slip\TransactorType;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipDriver;
use Playerarm123\SlipReader\Bank\BankAccountNumber;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Playerarm123\SlipReader\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class EasySlipDriverTest extends TestCase
{
    private const VERIFY_BANK_URL = 'https://easyslip.test/api/v2/verify/bank';
    private const QR = '00000000000000000000000000000000000000000000000';

    /**
     * response ตัวอย่างจาก EasySlip v2 /verify/bank
     */
    private const SUCCESS_RESPONSE = <<<'JSON'
    {
      "success": true,
      "data": {
        "isDuplicate": false,
        "rawSlip": {
          "payload": "00000000000000000000000000000000000000000000000",
          "transRef": "68370160657749I376388B35",
          "date": "2024-01-15T14:30:00+07:00",
          "countryCode": "TH",
          "amount": {
            "amount": 1500.00,
            "local": {
              "amount": 1500.00,
              "currency": "THB"
            }
          },
          "fee": 0,
          "sender": {
            "bank": {
              "id": "004",
              "name": "กสิกรไทย",
              "short": "KBANK"
            },
            "account": {
              "name": {
                "th": "นาย ผู้โอน ทดสอบ",
                "en": "MR. SENDER TEST"
              },
              "bank": {
                "type": "BANKAC",
                "account": "123-4-xxxxx-5"
              }
            }
          },
          "receiver": {
            "bank": {
              "id": "014",
              "name": "ไทยพาณิชย์",
              "short": "SCB"
            },
            "account": {
              "name": {
                "th": "นาย รับเงิน ทดสอบ"
              },
              "bank": {
                "type": "BANKAC",
                "account": "xxx-x-x5678-x"
              }
            }
          }
        }
      },
      "message": "Bank slip verified successfully"
    }
    JSON;

    /**
     * rawSlip จากสลิปจริง โอนจาก BBL ไป TrueMoney Wallet
     * ห่อด้วย envelope ของ v2 และเปลี่ยนชื่อ เลขบัญชี เบอร์โทร และเลขอ้างอิงเป็นค่าสมมติ โดยคงรูปแบบเดิมไว้
     *
     * จุดที่ต่างจาก SUCCESS_RESPONSE:
     * - เลขบัญชีผู้โอน BBL ถูก mask ตรงกลาง (รูปแบบ ddd-d-xxxddd)
     * - ช่อง en ของชื่อผู้โอนเป็นภาษาไทย
     * - ผู้รับเป็น wallet: bank.id = "000" ไม่มี account.bank มีแต่ proxy ที่ type ว่าง
     * - countryCode, local.currency ว่าง และ amount เป็นจำนวนเต็ม
     */
    private const BBL_TO_TRUE_WALLET_QR = '004600060000010103002022520260101000000240000000005102TH91040000';

    private const BBL_TO_TRUE_WALLET_RESPONSE = <<<'JSON'
    {
      "success": true,
      "data": {
        "isDuplicate": false,
        "rawSlip": {
          "payload": "004600060000010103002022520260101000000240000000005102TH91040000",
          "transRef": "2026010100000024000000000",
          "date": "2026-01-30T06:11:57+07:00",
          "countryCode": "",
          "amount": {
            "amount": 100,
            "local": {
              "amount": 0,
              "currency": ""
            }
          },
          "fee": 0,
          "ref1": "0800000000",
          "ref2": "260101000000000000",
          "ref3": "",
          "sender": {
            "bank": {
              "id": "002",
              "name": "ธนาคารกรุงเทพ",
              "short": "BBL"
            },
            "account": {
              "name": {
                "th": "นาย ทดสอบ ร",
                "en": "นาย ทดสอบ ร"
              },
              "bank": {
                "type": "BANKAC",
                "account": "123-4-xxx567"
              }
            }
          },
          "receiver": {
            "bank": {
              "id": "000"
            },
            "account": {
              "name": {
                "th": "TRUE M",
                "en": "TRUE M"
              },
              "proxy": {
                "type": "",
                "account": "XXXXX1234XXX"
              }
            }
          }
        }
      },
      "message": "Bank slip verified successfully"
    }
    JSON;

    private function reader(): EasySlipDriver
    {
        return new EasySlipDriver(new EasySlipClient(EasySlipConfig::fromArray([
            'url' => 'https://easyslip.test/api/',
            'access_token' => 'easy-slip-token',
        ])));
    }

    private function successBody(): array
    {
        return json_decode(self::SUCCESS_RESPONSE, true, flags: JSON_THROW_ON_ERROR);
    }

    private function fakeVerifyBank(array $body, int $status = 200): void
    {
        Http::fake([self::VERIFY_BANK_URL => Http::response($body, $status)]);
    }

    public function test_reads_slip_details_from_easy_slip_response(): void
    {
        $this->fakeVerifyBank($this->successBody());

        $result = $this->reader()->readBankQr(self::QR);

        $this->assertTrue($result->isRead);
        $this->assertNull($result->errorCode);
        $this->assertNull($result->errorMessage);

        $slip = $result->data;
        $this->assertNotNull($slip);
        $this->assertSame(self::QR, $slip->qrString());
        $this->assertSame('68370160657749I376388B35', $slip->ref());
        $this->assertSame(150000, $slip->amount()->amount);
        $this->assertSame('2024-01-15T14:30:00+07:00', $slip->transactionDate());
        $this->assertSame(SlipProvider::Bank, $slip->provider());

        Http::assertSent(fn (Request $request) => $request->url() === self::VERIFY_BANK_URL
            && $request['payload'] === self::QR);
    }

    public function test_sender_keeps_both_thai_and_english_names(): void
    {
        $this->fakeVerifyBank($this->successBody());

        $sender = $this->reader()->readBankQr(self::QR)->data->sender();

        $this->assertSame(TransactorType::Sender, $sender->type());
        $this->assertSame(SlipProvider::Bank, $sender->slipProvider());

        $accountNumber = $sender->accountNumber();
        $this->assertInstanceOf(BankAccountNumber::class, $accountNumber);
        $this->assertSame(BankCode::KBANK, $accountNumber->bankCode());
        $this->assertSame('123-4-xxxxx-5', $accountNumber->rawValue());
        $this->assertSame('1234xxxxx5', $accountNumber->value());
        $this->assertTrue($accountNumber->isMasked());
        $this->assertTrue($accountNumber->matches('123-4-56789-5'));
        $this->assertFalse($accountNumber->matches('123-4-56789-0'));

        $nameTh = $sender->accountNameTh();
        $this->assertNotNull($nameTh);
        $this->assertSame('นาย ผู้โอน ทดสอบ', $nameTh->value());
        $this->assertSame('นาย', $nameTh->prefix());
        $this->assertSame('ผู้โอน', $nameTh->firstName());
        $this->assertSame('ทดสอบ', $nameTh->lastName());

        $nameEn = $sender->accountNameEn();
        $this->assertNotNull($nameEn);
        $this->assertSame('MR. SENDER TEST', $nameEn->value());
        $this->assertSame('MR.', $nameEn->prefix());
        $this->assertSame('SENDER', $nameEn->firstName());
        $this->assertSame('TEST', $nameEn->lastName());

        $this->assertSame($nameTh, $sender->accountName());
    }

    public function test_receiver_without_english_name_has_null_english_name(): void
    {
        $this->fakeVerifyBank($this->successBody());

        $receiver = $this->reader()->readBankQr(self::QR)->data->receiver();

        $this->assertSame(TransactorType::Receiver, $receiver->type());

        $accountNumber = $receiver->accountNumber();
        $this->assertInstanceOf(BankAccountNumber::class, $accountNumber);
        $this->assertSame(BankCode::SCB, $accountNumber->bankCode());
        $this->assertSame('xxx-x-x5678-x', $accountNumber->rawValue());
        $this->assertSame('xxxxx5678x', $accountNumber->value());
        $this->assertTrue($accountNumber->matches('0123456789'));

        $this->assertSame('นาย รับเงิน ทดสอบ', $receiver->accountNameTh()?->value());
        $this->assertSame('รับเงิน', $receiver->accountNameTh()?->firstName());
        $this->assertNull($receiver->accountNameEn());
        $this->assertSame($receiver->accountNameTh(), $receiver->accountName());
    }

    public function test_account_name_falls_back_to_english_when_thai_is_missing(): void
    {
        $body = $this->successBody();
        unset($body['data']['rawSlip']['sender']['account']['name']['th']);
        $this->fakeVerifyBank($body);

        $sender = $this->reader()->readBankQr(self::QR)->data->sender();

        $this->assertNull($sender->accountNameTh());
        $this->assertSame('MR. SENDER TEST', $sender->accountName()?->value());
    }

    public function test_unknown_bank_code_gives_null_account_number(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['sender']['bank']['id'] = '999';
        $this->fakeVerifyBank($body);

        $sender = $this->reader()->readBankQr(self::QR)->data->sender();

        $this->assertNull($sender->accountNumber());
        $this->assertSame('นาย ผู้โอน ทดสอบ', $sender->accountName()?->value());
    }

    private function readBblToTrueWalletSlip(): SlipReadingResult
    {
        $this->fakeVerifyBank(json_decode(self::BBL_TO_TRUE_WALLET_RESPONSE, true, flags: JSON_THROW_ON_ERROR));

        return $this->reader()->readBankQr(self::BBL_TO_TRUE_WALLET_QR);
    }

    public function test_bbl_to_true_wallet_slip_reads_transaction_details(): void
    {
        $result = $this->readBblToTrueWalletSlip();

        $this->assertTrue($result->isRead);

        $slip = $result->data;
        $this->assertSame(self::BBL_TO_TRUE_WALLET_QR, $slip->qrString());
        $this->assertSame('2026010100000024000000000', $slip->ref());
        $this->assertSame(10000, $slip->amount()->amount);
        $this->assertSame('2026-01-30T06:11:57+07:00', $slip->transactionDate());
        $this->assertSame(SlipProvider::Bank, $slip->provider());
    }

    public function test_bbl_to_true_wallet_slip_sender_has_middle_masked_account(): void
    {
        $sender = $this->readBblToTrueWalletSlip()->data->sender();

        $this->assertSame(TransactorType::Sender, $sender->type());

        $accountNumber = $sender->accountNumber();
        $this->assertInstanceOf(BankAccountNumber::class, $accountNumber);
        $this->assertSame(BankCode::BBL, $accountNumber->bankCode());
        $this->assertSame('123-4-xxx567', $accountNumber->rawValue());
        $this->assertSame('1234xxx567', $accountNumber->value());
        $this->assertTrue($accountNumber->isMasked());
        $this->assertFalse($accountNumber->isFullNumber());
        $this->assertTrue($accountNumber->matches('1234890567'));
        $this->assertFalse($accountNumber->matches('1234890568'));
        $this->assertFalse($accountNumber->matches('9234890567'));

        $this->assertSame('นาย ทดสอบ ร', $sender->accountNameTh()?->value());
        $this->assertSame('ทดสอบ', $sender->accountNameTh()?->firstName());
        $this->assertSame('ร', $sender->accountNameTh()?->lastName());
        // EasySlip ส่งชื่อภาษาไทยมาในช่อง en ก็เก็บตามที่ได้มา
        $this->assertSame('นาย ทดสอบ ร', $sender->accountNameEn()?->value());
    }

    public function test_bbl_to_true_wallet_slip_receiver_wallet_has_no_bank_account(): void
    {
        $receiver = $this->readBblToTrueWalletSlip()->data->receiver();

        $this->assertSame(TransactorType::Receiver, $receiver->type());
        // bank.id = "000" ไม่ใช่ธนาคาร และไม่มี account.bank มีแต่ proxy
        $this->assertNull($receiver->accountNumber());

        $this->assertSame('TRUE M', $receiver->accountNameTh()?->value());
        $this->assertSame('TRUE', $receiver->accountNameTh()?->firstName());
        $this->assertSame('M', $receiver->accountNameTh()?->lastName());
        $this->assertSame('TRUE M', $receiver->accountNameEn()?->value());
    }

    public function test_bbl_to_true_wallet_slip_receiver_keeps_proxy(): void
    {
        $slip = $this->readBblToTrueWalletSlip()->data;

        $proxy = $slip->receiver()->proxy();
        $this->assertNotNull($proxy);
        // proxy.type ใน raw_data เป็นค่าว่าง
        $this->assertSame(ProxyType::Unknown, $proxy->type());
        $this->assertSame('XXXXX1234XXX', $proxy->account());

        $proxyNumber = $proxy->accountNumber();
        $this->assertNotNull($proxyNumber);
        $this->assertSame('xxxxx1234xxx', $proxyNumber->value());
        $this->assertTrue($proxyNumber->isMasked());
        $this->assertTrue($proxyNumber->matches('000001234000'));
        $this->assertFalse($proxyNumber->matches('000001235000'));

        $this->assertNull($slip->sender()->proxy());
    }

    public function test_bank_account_slip_has_no_proxy(): void
    {
        $this->fakeVerifyBank($this->successBody());

        $slip = $this->reader()->readBankQr(self::QR)->data;

        $this->assertNull($slip->sender()->proxy());
        $this->assertNull($slip->receiver()->proxy());
    }

    public function test_proxy_is_kept_for_both_sender_and_receiver(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['sender']['account']['proxy'] = ['type' => 'NATID', 'account' => 'x-xxxx-xxxxx-12-3'];
        $body['data']['rawSlip']['receiver']['account']['proxy'] = ['type' => 'MSISDN', 'account' => 'xxx-xxx-1234'];
        $this->fakeVerifyBank($body);

        $slip = $this->reader()->readBankQr(self::QR)->data;

        $this->assertSame(ProxyType::NationalId, $slip->sender()->proxy()?->type());
        $this->assertSame('x-xxxx-xxxxx-12-3', $slip->sender()->proxy()?->account());
        $this->assertSame(ProxyType::PhoneNumber, $slip->receiver()->proxy()?->type());
        $this->assertSame('xxxxxx1234', $slip->receiver()->proxy()?->accountNumber()?->value());
        // เลขบัญชีธนาคารยังอยู่ ไม่ถูกแทนด้วย proxy
        $this->assertSame('xxxxx5678x', $slip->receiver()->accountNumber()?->value());
    }

    /**
     * @dataProvider proxyTypes
     */
    #[DataProvider('proxyTypes')]
    public function test_proxy_type_is_mapped(mixed $type, ProxyType $expected): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['receiver']['account']['proxy'] = ['type' => $type, 'account' => 'xxx-xxx-1234'];
        $this->fakeVerifyBank($body);

        $proxy = $this->reader()->readBankQr(self::QR)->data->receiver()->proxy();

        $this->assertSame($expected, $proxy?->type());
    }

    public static function proxyTypes(): array
    {
        return [
            'national id' => ['NATID', ProxyType::NationalId],
            'phone number' => ['MSISDN', ProxyType::PhoneNumber],
            'e-wallet id' => ['EWALLETID', ProxyType::EWalletId],
            'email' => ['EMAIL', ProxyType::Email],
            'biller id' => ['BILLERID', ProxyType::BillerId],
            'lowercase' => ['msisdn', ProxyType::PhoneNumber],
            'empty' => ['', ProxyType::Unknown],
            'unknown' => ['FOO', ProxyType::Unknown],
            'missing' => [null, ProxyType::Unknown],
        ];
    }

    public function test_email_proxy_has_no_account_number(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['receiver']['account']['proxy'] = ['type' => 'EMAIL', 'account' => 'te**@example.com'];
        $this->fakeVerifyBank($body);

        $proxy = $this->reader()->readBankQr(self::QR)->data->receiver()->proxy();

        $this->assertSame(ProxyType::Email, $proxy?->type());
        $this->assertSame('te**@example.com', $proxy?->account());
        $this->assertNull($proxy?->accountNumber());
    }

    /**
     * @dataProvider proxiesWithoutAccount
     */
    #[DataProvider('proxiesWithoutAccount')]
    public function test_proxy_without_account_is_null(mixed $proxy): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['receiver']['account']['proxy'] = $proxy;
        $this->fakeVerifyBank($body);

        $this->assertNull($this->reader()->readBankQr(self::QR)->data->receiver()->proxy());
    }

    public static function proxiesWithoutAccount(): array
    {
        return [
            'no account key' => [['type' => 'MSISDN']],
            'empty account' => [['type' => 'MSISDN', 'account' => '']],
            'blank account' => [['type' => 'MSISDN', 'account' => '   ']],
            'proxy is null' => [null],
            'proxy is a string' => ['MSISDN'],
        ];
    }

    public function test_fee_is_read_from_raw_slip(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['fee'] = 15.5;
        $this->fakeVerifyBank($body);

        $slip = $this->reader()->readBankQr(self::QR)->data;

        $this->assertSame(1550, $slip->fee()->amount);
        // fee แยกจากยอดโอน
        $this->assertSame(150000, $slip->amount()->amount);
    }

    public function test_zero_fee_is_zero(): void
    {
        $this->fakeVerifyBank($this->successBody());

        $this->assertTrue($this->reader()->readBankQr(self::QR)->data->fee()->isZero());
    }

    /**
     * @dataProvider missingOrInvalidFees
     */
    #[DataProvider('missingOrInvalidFees')]
    public function test_missing_or_invalid_fee_is_zero(bool $present, mixed $fee): void
    {
        $body = $this->successBody();
        if ($present) {
            $body['data']['rawSlip']['fee'] = $fee;
        } else {
            unset($body['data']['rawSlip']['fee']);
        }
        $this->fakeVerifyBank($body);

        $result = $this->reader()->readBankQr(self::QR);

        $this->assertTrue($result->isRead);
        $this->assertTrue($result->data->fee()->isZero());
    }

    public static function missingOrInvalidFees(): array
    {
        return [
            'missing' => [false, null],
            'null' => [true, null],
            'empty string' => [true, ''],
            'not numeric' => [true, 'abc'],
            'negative' => [true, -5],
            'array' => [true, ['amount' => 5]],
        ];
    }

    public function test_numeric_string_fee_is_read(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['fee'] = '2.25';
        $this->fakeVerifyBank($body);

        $this->assertSame(225, $this->reader()->readBankQr(self::QR)->data->fee()->amount);
    }

    public function test_raw_data_is_the_raw_slip(): void
    {
        $body = $this->successBody();
        $this->fakeVerifyBank($body);

        $slip = $this->reader()->readBankQr(self::QR)->data;

        $this->assertEquals($body['data']['rawSlip'], $slip->rawData());
    }

    public function test_bbl_to_true_wallet_slip_keeps_fee_and_raw_data(): void
    {
        $slip = $this->readBblToTrueWalletSlip()->data;

        $this->assertTrue($slip->fee()->isZero());
        $this->assertSame('0800000000', $slip->rawData()['ref1'] ?? null);
        $this->assertSame('XXXXX1234XXX', $slip->rawData()['receiver']['account']['proxy']['account'] ?? null);
    }

    public function test_slip_survives_serialize_round_trip(): void
    {
        $body = $this->successBody();
        $body['data']['rawSlip']['fee'] = 10;
        $this->fakeVerifyBank($body);

        $slip = $this->reader()->readBankQr(self::QR)->data;
        $restored = unserialize(serialize($slip));

        $this->assertEquals($slip, $restored);
        $this->assertSame(1000, $restored->fee()->amount);
        $this->assertEquals($body['data']['rawSlip'], $restored->rawData());
        $this->assertSame('68370160657749I376388B35', $restored->ref());
        $this->assertTrue($restored->receiver()->accountNumber()?->matches('0123456789'));
    }

    public function test_incomplete_raw_slip_is_a_failure(): void
    {
        $body = $this->successBody();
        unset($body['data']['rawSlip']['transRef']);
        $this->fakeVerifyBank($body);

        $result = $this->reader()->readBankQr(self::QR);

        $this->assertFalse($result->isRead);
        $this->assertNull($result->data);
        $this->assertSame('INVALID_RESPONSE', $result->errorCode);
    }

    public function test_easy_slip_error_is_passed_through(): void
    {
        $this->fakeVerifyBank([
            'success' => false,
            'error' => ['code' => 'SLIP_NOT_FOUND', 'message' => 'Slip not found'],
        ], 404);

        $result = $this->reader()->readBankQr(self::QR);

        $this->assertFalse($result->isRead);
        $this->assertNull($result->data);
        $this->assertSame('SLIP_NOT_FOUND', $result->errorCode);
        $this->assertSame('Slip not found', $result->errorMessage);
        $this->assertSame('ไม่พบรายการโอนเงินจากสลิป', $result->message);
    }

    public function test_connection_failure_without_error_code_is_a_failure(): void
    {
        Http::fake(fn () => throw new ConnectException('timed out', new PsrRequest('POST', self::VERIFY_BANK_URL)));

        $result = $this->reader()->readBankQr(self::QR);

        $this->assertFalse($result->isRead);
        $this->assertNull($result->errorCode);
        $this->assertNull($result->errorMessage);
    }
}
