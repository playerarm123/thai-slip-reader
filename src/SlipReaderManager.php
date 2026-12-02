<?php

namespace Playerarm123\SlipReader;

use Closure;
use Illuminate\Contracts\Container\Container;
use Playerarm123\SlipReader\Contracts\SlipConfigResolver;
use Playerarm123\SlipReader\Contracts\SlipDriver;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipClient;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipConfig;
use Playerarm123\SlipReader\Drivers\EasySlip\EasySlipDriver;
use Playerarm123\SlipReader\Exceptions\SlipReaderConfigException;
use Playerarm123\SlipReader\Slip\SlipReadingResult;

/**
 * สร้าง driver ตาม config ของ tenant ปัจจุบัน
 *
 * ไม่ใช้ Illuminate\Support\Manager เพราะมัน cache driver ตามชื่อ
 * ใน queue worker หรือ Octane token ของ tenant ก่อนหน้าจะถูกใช้ต่อกับ tenant ถัดไป
 * ที่นี่จึงถาม SlipConfigResolver และสร้าง driver ใหม่ทุกครั้ง (สร้างแค่ object ไม่มี I/O)
 */
final class SlipReaderManager implements SlipDriver
{
    /** @var array<string, Closure(array<string, mixed>, string): SlipDriver> */
    private array $customCreators = [];

    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * driver ตาม SlipConfigResolver ที่ bind ไว้ (tenant ปัจจุบัน)
     *
     * @param string|null $name ไม่ระบุจะใช้ driver ที่ resolver เลือก
     */
    public function driver(?string $name = null): SlipDriver
    {
        $resolver = $this->container->make(SlipConfigResolver::class);
        $name ??= $resolver->driverName();

        return $this->build($name, $resolver->configFor($name));
    }

    /**
     * driver จาก config ที่ระบุเอง ไม่ผ่าน resolver
     * เช่นใน queue job ที่โหลด tenant เองแล้วส่ง token มาตรงๆ
     *
     * @param array<string, mixed> $config ทับ slip-reader.drivers.{name}
     */
    public function using(string $name, #[\SensitiveParameter] array $config): SlipDriver
    {
        return $this->build($name, $config);
    }

    /**
     * เพิ่ม driver ของตัวเอง หรือแทน driver ที่มีอยู่
     *
     * @param Closure(array<string, mixed>, string): SlipDriver $factory รับ config ที่รวมแล้ว และ locale
     */
    public function extend(string $name, Closure $factory): self
    {
        $this->customCreators[$name] = $factory;

        return $this;
    }

    public function readBankQr(string $qrString): SlipReadingResult
    {
        return $this->driver()->readBankQr($qrString);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function build(string $name, #[\SensitiveParameter] array $config): SlipDriver
    {
        $config = array_replace($this->driverOptions($name), $config);
        $locale = $this->locale();

        if (isset($this->customCreators[$name])) {
            return ($this->customCreators[$name])($config, $locale);
        }

        return match ($name) {
            EasySlipDriver::NAME => $this->createEasySlipDriver($config, $locale),
            default => throw SlipReaderConfigException::unknownDriver($name),
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createEasySlipDriver(#[\SensitiveParameter] array $config, string $locale): EasySlipDriver
    {
        return new EasySlipDriver(new EasySlipClient(EasySlipConfig::fromArray($config), $locale), $locale);
    }

    /**
     * @return array<string, mixed>
     */
    private function driverOptions(string $name): array
    {
        $options = $this->container->make('config')->get("slip-reader.drivers.{$name}", []);

        return is_array($options) ? $options : [];
    }

    private function locale(): string
    {
        return (string) $this->container->make('config')->get('slip-reader.locale', 'th');
    }
}
