<?php

namespace Playerarm123\SlipReader\Tests\Feature\Drivers\EasySlip;

use Illuminate\Support\Facades\Http;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipClient;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipConfig;
use Playerarm123\SlipReader\Exceptions\SlipReaderConfigException;
use Playerarm123\SlipReader\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class EasySlipConfigTest extends TestCase
{
    private const URL = 'https://easyslip.test/api/';
    private const TOKEN = 'tenant-secret-token';

    public function test_reads_all_options(): void
    {
        $config = EasySlipConfig::fromArray([
            'url' => ' ' . self::URL . ' ',
            'access_token' => ' ' . self::TOKEN . ' ',
            'timeout' => '30',
            'check_duplicate' => true,
        ]);

        $this->assertSame(self::URL, $config->url);
        $this->assertSame(self::TOKEN, $config->accessToken());
        $this->assertSame(30, $config->timeout);
        $this->assertTrue($config->checkDuplicate);
        $this->assertTrue($config->isConfigured());
    }

    public function test_defaults(): void
    {
        $config = EasySlipConfig::fromArray(['url' => self::URL, 'access_token' => self::TOKEN]);

        $this->assertSame(15, $config->timeout);
        $this->assertFalse($config->checkDuplicate);
    }

    /**
     * @dataProvider tokensNotConfigured
     */
    #[DataProvider('tokensNotConfigured')]
    public function test_missing_token_is_not_configured(array $config): void
    {
        $config = EasySlipConfig::fromArray(['url' => self::URL, ...$config]);

        $this->assertFalse($config->isConfigured());
        $this->assertNull($config->accessToken());
    }

    public static function tokensNotConfigured(): array
    {
        return [
            'no key' => [[]],
            'null' => [['access_token' => null]],
            'empty' => [['access_token' => '']],
            'blank' => [['access_token' => '   ']],
            'not a string' => [['access_token' => 12345]],
        ];
    }

    /**
     * @dataProvider invalidConfigs
     */
    #[DataProvider('invalidConfigs')]
    public function test_invalid_config_throws_without_leaking_token(array $config): void
    {
        try {
            EasySlipConfig::fromArray(['access_token' => self::TOKEN, ...$config]);
            $this->fail('ต้องโยน exception');
        } catch (SlipReaderConfigException $e) {
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public static function invalidConfigs(): array
    {
        return [
            'no url' => [[]],
            'empty url' => [['url' => '']],
            'url not a string' => [['url' => ['x']]],
            'zero timeout' => [['url' => self::URL, 'timeout' => 0]],
            'timeout not numeric' => [['url' => self::URL, 'timeout' => 'abc']],
        ];
    }

    public function test_dumping_config_or_client_does_not_reveal_token(): void
    {
        $config = EasySlipConfig::fromArray(['url' => self::URL, 'access_token' => self::TOKEN]);
        $client = new EasySlipClient($config);

        ob_start();
        var_dump($config, $client);
        $dumped = ob_get_clean() . print_r($config, true) . print_r($client, true);

        $this->assertStringNotContainsString(self::TOKEN, $dumped);
        $this->assertStringContainsString('********', $dumped);
    }

    public function test_check_duplicate_option_is_sent(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => []])]);

        (new EasySlipClient(EasySlipConfig::fromArray([
            'url' => self::URL,
            'access_token' => self::TOKEN,
            'check_duplicate' => true,
        ])))->verifyBank('qr');

        Http::assertSent(fn ($request) => $request['checkDuplicate'] === true);
    }
}
