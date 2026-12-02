# playerarm123/thai-slip-reader

อ่านสลิปโอนเงินธนาคารไทยจาก QR Code ผ่านผู้ให้บริการตรวจสอบสลิป (ตอนนี้รองรับ EasySlip v2)
ผลลัพธ์เป็น object กลาง (`TransferSlip`, `Transactor`, `BankAccountNumber`, `AccountName`, `Money`) ที่ไม่ผูกกับผู้ให้บริการ

- PHP 8.2+, Laravel 8 – 13
- ใช้ได้ทั้งแอปแบบ single-tenant (token เดียวจาก `.env`) และ SaaS (token แยกตาม tenant)

## ติดตั้ง

```bash
composer require playerarm123/thai-slip-reader
php artisan vendor:publish --tag=slip-reader-config   # ถ้าต้องการแก้ config
php artisan vendor:publish --tag=slip-reader-lang     # ถ้าต้องการแก้ข้อความ
```

service provider และ facade `SlipReader` ลงทะเบียนอัตโนมัติ (package auto-discovery)

## ใช้งาน

```php
use Playerarm123\SlipReader\Contracts\SlipDriver;
use Playerarm123\SlipReader\Facades\SlipReader;

$result = SlipReader::readBankQr($qrString);
// หรือ inject: public function store(Request $request, SlipDriver $slipReader)

if (!$result->isRead) {
    return back()->withErrors($result->message); // ข้อความพร้อมแสดงผู้ใช้
}

$slip = $result->data;
$slip->ref();                                  // เลขอ้างอิงธุรกรรม
$slip->amount()->amount;                       // สตางค์ (int)
$slip->fee();                                  // Money ค่าธรรมเนียม เป็น 0 ถ้าผู้ให้บริการไม่ส่งมา
$slip->rawData();                              // ?array ข้อมูลดิบของผู้ให้บริการ (EasySlip: data.rawSlip) ไว้เก็บตรวจย้อนหลัง
$slip->receiver()->accountNumber()?->matches('1234567890'); // เทียบเลขบัญชีที่ถูก mask
$slip->sender()->accountName()?->firstNameCandidates();
```

`$result->errorCode` ที่ควรรู้

| code | ความหมาย |
|---|---|
| `NOT_CONFIGURED` | ไม่มี access token ไม่ได้เรียก API |
| `INVALID_RESPONSE` | ผู้ให้บริการตอบข้อมูลสลิปไม่ครบ |
| อื่นๆ | code จากผู้ให้บริการ เช่น `SLIP_NOT_FOUND`, `SLIP_PENDING` |

> `rawData()` มีชื่อและเลขบัญชีของลูกค้า เก็บลงฐานข้อมูลได้ แต่อย่าใส่ใน log หรือ exception message
> `TransferSlip` serialize/unserialize ได้ (เช่น cache ไว้ระหว่างขั้น preview กับขั้นบันทึก)

## แอปแบบ single-tenant

ตั้งค่าใน `.env` เท่านั้น

```dotenv
EASY_SLIP_ACCESS_TOKEN=...
EASY_SLIP_API_URL=https://developer.easyslip.com/api/   # ไม่บังคับ
SLIP_READER_LOCALE=th                                   # ภาษาของข้อความ แยกจาก app.locale
```

## แอปแบบ SaaS (token แยกตาม tenant)

### 1. bind resolver ของตัวเอง

resolver ถูก resolve จาก container **ทุกครั้งที่อ่านสลิป** จึงอ่าน tenant ปัจจุบันได้เสมอ

```php
use Playerarm123\SlipReader\Contracts\SlipConfigResolver;

final class TenantSlipConfigResolver implements SlipConfigResolver
{
    public function driverName(): string
    {
        return tenant()?->slip_driver ?? 'easy_slip';
    }

    public function configFor(string $driver): array
    {
        return ['access_token' => tenant()?->easy_slip_token];
    }
}

// AppServiceProvider::register()
$this->app->bind(SlipConfigResolver::class, TenantSlipConfigResolver::class);
```

`configFor()` คืน key ใดก็ได้ของ driver เพื่อทับค่าใน `slip-reader.drivers.{driver}` เช่น `url`, `timeout`

### 2. ระบุ config ตรงๆ (เช่นใน queue job)

```php
SlipReader::using('easy_slip', ['access_token' => $shop->easy_slip_token])->readBankQr($qr);
```

### สิ่งที่ package รับประกัน

- **ไม่ fallback ไปใช้ token ของแพลตฟอร์ม**: `slip-reader.credentials` ถูกอ่านโดย `ConfigRepositoryResolver` ตัวเดียว
  tenant ที่ resolver คืน token ว่าง/null จะได้ `NOT_CONFIGURED` โดยไม่เรียก API
- **ไม่ cache driver ข้าม tenant**: สร้าง driver ใหม่ทุกครั้ง ใช้กับ queue worker และ Octane ได้
- **token ไม่หลุดใน log/dump**: `EasySlipConfig` mask token ใน `var_dump`/`print_r`/`dd()` และ exception ไม่ใส่ค่า config

### ข้อแนะนำฝั่งแอป

- เก็บ token ใน DB ด้วย `encrypted` cast
- queue job ต้องมี tenant context ก่อนเรียก `SlipReader::readBankQr()` หรือใช้ `using()` แทน
- อย่าใส่ access token ใน `slip-reader.drivers.*` เพราะค่านั้นใช้ร่วมกันทุก tenant

## เพิ่มผู้ให้บริการเอง

```php
SlipReader::extend('my_provider', function (array $config, string $locale) {
    return new MyProviderDriver($config['api_key'] ?? null, $locale); // implements SlipDriver
});
```

## ทดสอบ

```bash
composer install
vendor/bin/phpunit
```

## License

MIT ดูไฟล์ [LICENSE](LICENSE)
