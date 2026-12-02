<?php

namespace Playerarm123\SlipReader\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Playerarm123\SlipReader\Config\ConfigRepositoryResolver;
use Playerarm123\SlipReader\Contracts\SlipConfigResolver;
use Playerarm123\SlipReader\Contracts\SlipDriver;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipDriver;
use Playerarm123\SlipReader\Exceptions\SlipReaderConfigException;
use Playerarm123\SlipReader\Facades\SlipReader;
use Playerarm123\SlipReader\Slip\SlipReadingResult;
use Playerarm123\SlipReader\SlipReaderManager;
use Playerarm123\SlipReader\Tests\TestCase;

class SlipReaderManagerTest extends TestCase
{
    private const URL = 'https://easyslip.test/api/';
    private const VERIFY_BANK_URL = 'https://easyslip.test/api/v2/verify/bank';
    private const QR = '0041000600000101030040220014242082547BPM049885102TH9104F3D1';
    private const PLATFORM_TOKEN = 'platform-token';
    private const NOT_CONFIGURED_TH = 'ยังไม่ได้ตั้งค่าระบบตรวจสอบสลิป กรุณาแจ้งแอดมินเพื่อตรวจสอบ';

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('slip-reader.drivers.easy_slip.url', self::URL);
        $app['config']->set('slip-reader.credentials.easy_slip.access_token', self::PLATFORM_TOKEN);
    }

    private function manager(): SlipReaderManager
    {
        return $this->app->make(SlipReaderManager::class);
    }

    /**
     * EasySlip ตอบ error เสมอ พอให้รู้ว่า request ถูกส่งไปด้วย token อะไร โดยไม่ต้องสร้าง rawSlip
     */
    private function fakeEasySlip(): void
    {
        Http::fake([self::VERIFY_BANK_URL => Http::response([
            'success' => false,
            'error' => ['code' => 'SLIP_NOT_FOUND', 'message' => 'Slip not found'],
        ], 404)]);
    }

    private function useTenantResolver(TenantResolverFake $resolver): void
    {
        $this->app->instance(SlipConfigResolver::class, $resolver);
    }

    /**
     * @return string[] Bearer token ของ request ที่ถูกส่ง เรียงตามลำดับ
     */
    private function sentTokens(): array
    {
        return Http::recorded()
            ->map(fn (array $pair) => $pair[0])
            ->map(fn (Request $request) => $request->header('Authorization')[0] ?? null)
            ->values()
            ->all();
    }

    private function assertNotConfigured(SlipReadingResult $result): void
    {
        $this->assertFalse($result->isRead);
        $this->assertSame('NOT_CONFIGURED', $result->errorCode);
        $this->assertSame(self::NOT_CONFIGURED_TH, $result->message);
    }

    // ---------------------------------------------------------------
    // single-tenant (ConfigRepositoryResolver)
    // ---------------------------------------------------------------

    public function test_container_bindings(): void
    {
        $this->assertInstanceOf(ConfigRepositoryResolver::class, $this->app->make(SlipConfigResolver::class));
        $this->assertSame($this->manager(), $this->app->make(SlipDriver::class));
        $this->assertSame($this->manager(), SlipReader::getFacadeRoot());
    }

    public function test_default_resolver_uses_token_from_config(): void
    {
        $this->fakeEasySlip();

        $result = SlipReader::readBankQr(self::QR);

        $this->assertSame('SLIP_NOT_FOUND', $result->errorCode);
        $this->assertSame(['Bearer ' . self::PLATFORM_TOKEN], $this->sentTokens());
    }

    public function test_default_resolver_without_token_is_not_configured_and_sends_nothing(): void
    {
        Http::fake();
        config()->set('slip-reader.credentials.easy_slip.access_token', null);

        $this->assertNotConfigured($this->manager()->readBankQr(self::QR));
        Http::assertNothingSent();
    }

    public function test_messages_follow_slip_reader_locale_not_app_locale(): void
    {
        Http::fake();
        config()->set('slip-reader.credentials.easy_slip.access_token', null);
        $this->app->setLocale('en');

        $this->assertSame(self::NOT_CONFIGURED_TH, $this->manager()->readBankQr(self::QR)->message);

        config()->set('slip-reader.locale', 'en');
        $this->assertSame(
            'Slip verification is not configured. Please contact an administrator.',
            $this->manager()->readBankQr(self::QR)->message,
        );
    }

    // ---------------------------------------------------------------
    // multi-tenant (SlipConfigResolver ของแอป)
    // ---------------------------------------------------------------

    public function test_each_read_uses_the_current_tenant_token(): void
    {
        $this->fakeEasySlip();
        $tenant = new TenantResolverFake('tenant-a-token');
        $this->useTenantResolver($tenant);

        SlipReader::readBankQr(self::QR);
        $tenant->token = 'tenant-b-token';
        SlipReader::readBankQr(self::QR);
        $tenant->token = 'tenant-a-token';
        $this->app->make(SlipDriver::class)->readBankQr(self::QR);

        // manager เป็น singleton แต่ไม่ cache driver ข้าม tenant
        $this->assertSame([
            'Bearer tenant-a-token',
            'Bearer tenant-b-token',
            'Bearer tenant-a-token',
        ], $this->sentTokens());
    }

    public function test_tenant_without_token_does_not_fall_back_to_platform_token(): void
    {
        Http::fake();
        $this->useTenantResolver(new TenantResolverFake(null));

        $this->assertNotConfigured(SlipReader::readBankQr(self::QR));
        Http::assertNothingSent();
    }

    public function test_tenant_config_overrides_shared_driver_options(): void
    {
        Http::fake(['https://tenant-proxy.test/*' => Http::response(['success' => false], 400)]);
        $this->useTenantResolver(new TenantResolverFake('tenant-token', ['url' => 'https://tenant-proxy.test/']));

        SlipReader::readBankQr(self::QR);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://tenant-proxy.test/v2/verify/bank');
    }

    public function test_tenant_can_choose_driver(): void
    {
        $this->useTenantResolver(new TenantResolverFake('tenant-token', [], 'custom'));
        $this->manager()->extend('custom', fn () => new StaticDriverFake());

        $this->assertSame('custom-driver', SlipReader::readBankQr(self::QR)->message);
    }

    // ---------------------------------------------------------------
    // using() / extend() / driver()
    // ---------------------------------------------------------------

    public function test_using_ignores_resolver_and_merges_shared_options(): void
    {
        $this->fakeEasySlip();
        $this->useTenantResolver(new TenantResolverFake('tenant-token'));

        $driver = SlipReader::using('easy_slip', ['access_token' => 'job-token']);
        $driver->readBankQr(self::QR);

        $this->assertInstanceOf(EasySlipDriver::class, $driver);
        $this->assertSame(['Bearer job-token'], $this->sentTokens());
        Http::assertSent(fn (Request $request) => $request->url() === self::VERIFY_BANK_URL);
    }

    public function test_using_without_token_is_not_configured(): void
    {
        Http::fake();

        $this->assertNotConfigured(SlipReader::using('easy_slip', [])->readBankQr(self::QR));
        Http::assertNothingSent();
    }

    public function test_extend_receives_merged_config_and_locale(): void
    {
        config()->set('slip-reader.drivers.custom', ['url' => 'https://custom.test', 'timeout' => 5]);
        $received = null;
        $this->manager()->extend('custom', function (array $config, string $locale) use (&$received) {
            $received = [$config, $locale];
            return new StaticDriverFake();
        });

        SlipReader::using('custom', ['token' => 'abc', 'timeout' => 10]);

        $this->assertSame([['url' => 'https://custom.test', 'timeout' => 10, 'token' => 'abc'], 'th'], $received);
    }

    public function test_extend_can_replace_built_in_driver(): void
    {
        Http::fake();
        $this->manager()->extend('easy_slip', fn () => new StaticDriverFake());

        $this->assertSame('custom-driver', SlipReader::readBankQr(self::QR)->message);
        Http::assertNothingSent();
    }

    public function test_driver_with_explicit_name_still_uses_resolver_config(): void
    {
        $this->fakeEasySlip();
        $this->useTenantResolver(new TenantResolverFake('tenant-token', [], 'something-else'));

        SlipReader::driver('easy_slip')->readBankQr(self::QR);

        $this->assertSame(['Bearer tenant-token'], $this->sentTokens());
    }

    public function test_unknown_driver_throws(): void
    {
        $this->expectException(SlipReaderConfigException::class);

        SlipReader::using('unknown', []);
    }

    public function test_missing_url_throws(): void
    {
        config()->set('slip-reader.drivers.easy_slip.url', null);

        $this->expectException(SlipReaderConfigException::class);

        SlipReader::readBankQr(self::QR);
    }
}

final class TenantResolverFake implements SlipConfigResolver
{
    public function __construct(
        public ?string $token,
        public array $extraConfig = [],
        public string $driver = 'easy_slip',
    ) {
    }

    public function driverName(): string
    {
        return $this->driver;
    }

    public function configFor(string $driver): array
    {
        return ['access_token' => $this->token, ...$this->extraConfig];
    }
}

final class StaticDriverFake implements SlipDriver
{
    public function readBankQr(string $qrString): SlipReadingResult
    {
        return SlipReadingResult::failed('custom-driver', null, null);
    }
}
