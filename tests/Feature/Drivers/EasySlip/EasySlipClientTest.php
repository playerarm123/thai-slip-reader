<?php

namespace Playerarm123\SlipReader\Tests\Feature\Drivers\EasySlip;

use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipClient;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipConfig;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Playerarm123\SlipReader\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class EasySlipClientTest extends TestCase
{
    private const BASE = 'https://easyslip.test/api/';
    private const TOKEN = 'easy-slip-token';
    private const INFO_URL = 'https://easyslip.test/api/v2/info';
    private const VERIFY_BANK_URL = 'https://easyslip.test/api/v2/verify/bank';
    private const QR = '0041000600000101030040220014242082547BPM049885102TH9104F3D1';
    private const UNKNOWN_MESSAGE = 'ไม่สามารถระบุข้อผิดพลาดจากผู้ให้บริการตรวจสอบสลิปได้';

    private function client(): EasySlipClient
    {
        return new EasySlipClient(EasySlipConfig::fromArray(['url' => self::BASE, 'access_token' => self::TOKEN]));
    }

    public function test_get_info_sends_bearer_token_and_returns_success(): void
    {
        Log::spy();
        $body = ['success' => true, 'data' => ['application' => 'my-app', 'quota' => ['remaining' => 100]]];
        Http::fake([self::INFO_URL => Http::response($body, 200)]);

        $result = $this->client()->getInfo();

        $this->assertTrue($result->success);
        $this->assertSame(200, $result->status);
        $this->assertSame($body, $result->data);
        $this->assertNull($result->errorMessage);
        $this->assertNull($result->errorCode);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && $request->url() === self::INFO_URL
                && $request->hasHeader('Authorization', 'Bearer ' . self::TOKEN)
                && $request->hasHeader('Accept', 'application/json');
        });
        Log::shouldNotHaveReceived('warning');
    }

    public function test_http_200_with_success_false_is_a_failure_with_provider_error(): void
    {
        $body = ['success' => false, 'error' => ['code' => 'invalid_payload', 'message' => 'Invalid payload']];
        Http::fake([self::INFO_URL => Http::response($body, 200)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(200, $result->status);
        $this->assertSame($body, $result->data);
        $this->assertSame('Invalid payload', $result->errorMessage);
        $this->assertSame('invalid_payload', $result->errorCode);
        $this->assertSame('ไม่สามารถระบุข้อผิดพลาดจากผู้ให้บริการตรวจสอบสลิปได้', $result->message);
    }

    public function test_http_200_without_success_key_is_a_failure(): void
    {
        Http::fake([self::INFO_URL => Http::response(['data' => []], 200)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(200, $result->status);
    }

    public function test_401_is_translated_to_authentication_message(): void
    {
        Http::fake([self::INFO_URL => Http::response([
            'success' => false,
            'error' => ['code' => 'unauthorized', 'message' => 'Unauthorized'],
        ], 401)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(401, $result->status);
        $this->assertSame('unauthorized', $result->errorCode);
        $this->assertSame(
            'ไม่สามารถยืนยันตัวตนในการเข้าใช้งานระบบตรวจสอบสลิปได้ กรุณาแจ้งแอดมินเพื่อตรวจสอบ',
            $result->message
        );
    }

    public function test_403_is_translated_to_unavailable_message(): void
    {
        Http::fake([self::INFO_URL => Http::response([
            'success' => false,
            'error' => ['code' => 'access_denied', 'message' => 'Access denied'],
        ], 403)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(403, $result->status);
        $this->assertSame('ระบบตรวจสอบสลิปไม่พร้อมใช้งาน กรุณาแจ้งแอดมินเพื่อตรวจสอบ', $result->message);
    }

    public function test_server_error_uses_default_message_and_keeps_status(): void
    {
        Http::fake([self::INFO_URL => Http::response([
            'success' => false,
            'error' => ['code' => 'server_error', 'message' => 'Internal error'],
        ], 500)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(500, $result->status);
        $this->assertSame('Internal error', $result->errorMessage);
        $this->assertSame('ไม่สามารถระบุข้อผิดพลาดจากผู้ให้บริการตรวจสอบสลิปได้', $result->message);
    }

    public function test_non_json_body_returns_failure_instead_of_throwing(): void
    {
        Http::fake([self::INFO_URL => Http::response('<html><body>502 Bad Gateway</body></html>', 502)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(502, $result->status);
        $this->assertSame([], $result->data);
        $this->assertNull($result->errorMessage);
        $this->assertNull($result->errorCode);
    }

    public function test_empty_body_returns_failure_instead_of_throwing(): void
    {
        Http::fake([self::INFO_URL => Http::response('', 200)]);

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(200, $result->status);
        $this->assertSame([], $result->data);
    }

    public function test_connection_failure_returns_unavailable_result(): void
    {
        Http::fake(fn() => throw new ConnectException('timed out', new PsrRequest('GET', self::INFO_URL)));

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(500, $result->status);
        $this->assertSame([], $result->data);
        $this->assertSame('ไม่สามารถเชื่อมต่อผู้ให้บริการตรวจสอบสลิปได้ กรุณาลองใหม่อีกครั้ง', $result->message);
    }

    public function test_unexpected_exception_returns_generic_result(): void
    {
        Http::fake(fn() => throw new \RuntimeException('boom'));

        $result = $this->client()->getInfo();

        $this->assertFalse($result->success);
        $this->assertSame(999, $result->status);
        $this->assertSame('เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง', $result->message);
    }

    public function test_failure_is_logged_with_endpoint_and_status(): void
    {
        Log::spy();
        Http::fake([self::INFO_URL => Http::response(['success' => false], 401)]);

        $this->client()->getInfo();

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context) {
                return str_contains($message, '/v2/info')
                    && $context['status'] === 401
                    && $context['data'] === ['success' => false];
            });
    }

    // ---------------------------------------------------------------
    // verifyBank
    // ---------------------------------------------------------------

    private function failVerifyBank(int $status, ?string $code, string $message = 'error'): void
    {
        Http::fake([self::VERIFY_BANK_URL => Http::response([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status)]);
    }

    public function test_verify_bank_posts_payload_without_duplicate_check_and_returns_success(): void
    {
        Log::spy();
        $body = ['success' => true, 'data' => ['transRef' => '014242082547BPM04988', 'amount' => ['amount' => 1000]]];
        Http::fake([self::VERIFY_BANK_URL => Http::response($body, 200)]);

        $result = $this->client()->verifyBank(self::QR);

        $this->assertTrue($result->success);
        $this->assertSame(200, $result->status);
        $this->assertSame($body, $result->data);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === self::VERIFY_BANK_URL
                && $request->hasHeader('Authorization', 'Bearer ' . self::TOKEN)
                && $request->hasHeader('Accept', 'application/json')
                && $request->isJson()
                && $request->data() === ['payload' => self::QR, 'checkDuplicate' => false];
        });
        Log::shouldNotHaveReceived('warning');
    }

    /**
     * @dataProvider verifyBankErrorCodes
     */
    #[DataProvider('verifyBankErrorCodes')]
    public function test_verify_bank_translates_known_error_codes(string $code, string $expected): void
    {
        $this->failVerifyBank(400, $code);

        $result = $this->client()->verifyBank(self::QR);

        $this->assertFalse($result->success);
        $this->assertSame(400, $result->status);
        $this->assertSame($code, $result->errorCode);
        $this->assertSame($expected, $result->message);
    }

    public static function verifyBankErrorCodes(): array
    {
        return [
            'validation error' => ['VALIDATION_ERROR', 'ข้อมูลที่ได้จาก QR Code ไม่สมบูรณ์ กรุณาลองใหม่อีกครั้ง'],
            'slip not found' => ['SLIP_NOT_FOUND', 'ไม่พบรายการโอนเงินจากสลิป'],
            'slip pending' => ['SLIP_PENDING', 'สลิปโอนเงินธนาคารกรุงเทพ กรุณารอ 3-5 นาที แล้วทำรายการใหม่อีกครั้ง'],
            'slip expired' => ['SLIP_EXPIRED', 'สลิปโอนเงินหมดอายุแล้ว กรุณาแจ้งแอดมินเพื่อตรวจสอบ'],
            // toUpperCode(): code ตัวเล็กต้องแปลได้เหมือนกัน
            'lowercase code' => ['slip_not_found', 'ไม่พบรายการโอนเงินจากสลิป'],
        ];
    }

    public function test_verify_bank_unknown_error_code_falls_back_to_unknown_message(): void
    {
        $this->failVerifyBank(400, 'SOMETHING_NEW', 'Something new');

        $result = $this->client()->verifyBank(self::QR);

        $this->assertFalse($result->success);
        $this->assertSame('SOMETHING_NEW', $result->errorCode);
        $this->assertSame('Something new', $result->errorMessage);
        $this->assertSame(self::UNKNOWN_MESSAGE, $result->message);
    }

    public function test_verify_bank_without_error_code_falls_back_to_unknown_message(): void
    {
        Http::fake([self::VERIFY_BANK_URL => Http::response(['success' => false], 400)]);

        $result = $this->client()->verifyBank(self::QR);

        $this->assertFalse($result->success);
        $this->assertNull($result->errorCode);
        $this->assertSame(self::UNKNOWN_MESSAGE, $result->message);
    }

    // พฤติกรรมปัจจุบัน: EasySlip ล่ม (HTML 5xx) ได้ error กลาง
    // ถ้าเพิ่มข้อความสำหรับ $status >= 500 ให้แก้เทสนี้ตาม
    public function test_verify_bank_non_json_body_returns_unknown_message_instead_of_throwing(): void
    {
        Http::fake([self::VERIFY_BANK_URL => Http::response('<html><body>504 Gateway Timeout</body></html>', 504)]);

        $result = $this->client()->verifyBank(self::QR);

        $this->assertFalse($result->success);
        $this->assertSame(504, $result->status);
        $this->assertSame([], $result->data);
        $this->assertNull($result->errorCode);
        $this->assertSame(self::UNKNOWN_MESSAGE, $result->message);
    }

    public function test_verify_bank_401_uses_authentication_message(): void
    {
        $this->failVerifyBank(401, 'UNAUTHORIZED');

        $result = $this->client()->verifyBank(self::QR);

        $this->assertSame(401, $result->status);
        $this->assertSame(
            'ไม่สามารถยืนยันตัวตนในการเข้าใช้งานระบบตรวจสอบสลิปได้ กรุณาแจ้งแอดมินเพื่อตรวจสอบ',
            $result->message
        );
    }

    // พฤติกรรมปัจจุบัน: 401/403 ถูกเช็คก่อน path จึงไม่ไปถึง translateVerifyBank()
    // ถึง error code จะเป็นตัวที่ map ไว้ก็ตาม
    public function test_verify_bank_403_takes_precedence_over_error_code(): void
    {
        $this->failVerifyBank(403, 'SLIP_NOT_FOUND');

        $result = $this->client()->verifyBank(self::QR);

        $this->assertSame(403, $result->status);
        $this->assertSame('ระบบตรวจสอบสลิปไม่พร้อมใช้งาน กรุณาแจ้งแอดมินเพื่อตรวจสอบ', $result->message);
    }

    public function test_verify_bank_connection_failure_returns_unavailable_result(): void
    {
        Http::fake(fn() => throw new ConnectException('timed out', new PsrRequest('POST', self::VERIFY_BANK_URL)));

        $result = $this->client()->verifyBank(self::QR);

        $this->assertFalse($result->success);
        $this->assertSame('ไม่สามารถเชื่อมต่อผู้ให้บริการตรวจสอบสลิปได้ กรุณาลองใหม่อีกครั้ง', $result->message);
    }

    public function test_verify_bank_failure_is_logged_with_verify_endpoint(): void
    {
        Log::spy();
        $this->failVerifyBank(400, 'SLIP_NOT_FOUND');

        $this->client()->verifyBank(self::QR);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context) {
                return str_contains($message, '/v2/verify/bank')
                    && $context['status'] === 400
                    && $context['message'] === 'ไม่พบรายการโอนเงินจากสลิป';
            });
    }

    // ---------------------------------------------------------------
    // not configured
    // ---------------------------------------------------------------

    public function test_without_token_returns_not_configured_without_calling_api(): void
    {
        Http::fake();
        $client = new EasySlipClient(EasySlipConfig::fromArray(['url' => self::BASE, 'access_token' => null]));

        foreach ([$client->getInfo(), $client->verifyBank(self::QR)] as $result) {
            $this->assertFalse($result->success);
            $this->assertSame(0, $result->status);
            $this->assertSame('NOT_CONFIGURED', $result->errorCode);
            $this->assertSame('ยังไม่ได้ตั้งค่าระบบตรวจสอบสลิป กรุณาแจ้งแอดมินเพื่อตรวจสอบ', $result->message);
        }
        $this->assertFalse($client->isConfigured());
        Http::assertNothingSent();
    }
}
