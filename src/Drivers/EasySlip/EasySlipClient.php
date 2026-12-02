<?php

namespace Playerarm123\SlipReader\Drivers\EasySlip;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class EasySlipClient
{
    public const NOT_CONFIGURED_CODE = 'NOT_CONFIGURED';

    private const ENDPOINTS = [
        'verifyBank' => '/v2/verify/bank',
        'info' => '/v2/info',
    ];

    public function __construct(
        private EasySlipConfig $config,
        private string $locale = 'th',
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->config->isConfigured();
    }

    public function getInfo(): EasySlipResult
    {
        return $this->get(self::ENDPOINTS['info']);
    }

    public function verifyBank(string $qrString): EasySlipResult
    {
        return $this->post(self::ENDPOINTS['verifyBank'], [
            'payload' => $qrString,
            'checkDuplicate' => $this->config->checkDuplicate,
        ]);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->config->url)
            ->withToken((string) $this->config->accessToken())
            ->acceptJson()
            ->timeout($this->config->timeout);
    }

    private function get(string $path, array $query = []): EasySlipResult
    {
        return $this->send(fn () => $this->http()->get($path, $query), $path);
    }

    private function post(string $path, array $params = []): EasySlipResult
    {
        return $this->send(fn () => $this->http()->post($path, $params), $path);
    }

    /**
     * @param callable(): Response $request
     */
    private function send(callable $request, string $path): EasySlipResult
    {
        // tenant ที่ยังไม่ตั้ง token ไม่ต้องเรียก API ให้ได้ 401 กลับมา
        if (!$this->config->isConfigured()) {
            return EasySlipResult::fail([], $this->message('not_configured'), 0, null, self::NOT_CONFIGURED_CODE);
        }

        try {
            $res = $request();
        } catch (ConnectionException $e) {
            report($e);
            return EasySlipResult::fail([], $this->message('unavailable'), 500);
        } catch (\Throwable $th) {
            report($th);
            return EasySlipResult::fail([], $this->message('unexpected_error'), 999);
        }

        return $this->toResult($path, $res);
    }

    private function toResult(string $path, Response $res): EasySlipResult
    {
        $status = $res->status();
        $isSuccess = $res->json('success', false);
        $errorMessage = $res->json('error.message');
        $errorCode = $res->json('error.code');
        $data = $res->json();
        $data = is_array($data) ? $data : [];

        if ($res->failed() || !$isSuccess) {
            $message = $this->translate($path, $status, $errorCode);
            Log::warning("Easy slip API rejected a request [endpoint : {$path}]", [
                'status' => $status,
                'data' => $data,
                'message' => $message,
            ]);
            return EasySlipResult::fail($data, $message, $status, $errorMessage, $errorCode);
        }

        return EasySlipResult::success($data, 'Successfully', $status);
    }

    /**
     * แปลข้อผิดพลาดเป็นข้อความที่ผู้ใช้เข้าใจได้
     */
    private function translate(string $path, int $status, ?string $errorCode): string
    {
        return match (true) {
            $status === 401 => $this->message('unauthorized'),
            $status === 403 => $this->message('forbidden'),
            $path === self::ENDPOINTS['verifyBank'] => $this->translateVerifyBank($errorCode),
            default => $this->message('unknown_error'),
        };
    }

    private function translateVerifyBank(?string $errorCode): string
    {
        return match ($errorCode ? strtoupper($errorCode) : null) {
            'VALIDATION_ERROR' => $this->message('validation_error'),
            'SLIP_NOT_FOUND' => $this->message('slip_not_found'),
            'SLIP_PENDING' => $this->message('slip_pending'),
            'SLIP_EXPIRED' => $this->message('slip_expired'),
            default => $this->message('unknown_error'),
        };
    }

    private function message(string $key): string
    {
        return (string) __("slip-reader::messages.{$key}", [], $this->locale);
    }
}
