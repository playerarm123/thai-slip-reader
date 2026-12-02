<?php

namespace Playerarm123\SlipReader\Tests\Unit\Bank;

use Playerarm123\SlipReader\Exceptions\AccountNameException;
use Playerarm123\SlipReader\Bank\AccountName;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AccountNameTest extends TestCase
{
    /**
     * @dataProvider names
     */
    #[DataProvider('names')]
    public function test_parses_name(
        string $raw,
        ?string $prefix,
        string $firstName,
        string $lastName,
        array $parts
    ): void {
        $name = AccountName::from($raw);

        $this->assertSame($prefix, $name->prefix());
        $this->assertSame($prefix !== null, $name->hasPrefix());
        $this->assertSame($firstName, $name->firstName());
        $this->assertSame($lastName, $name->lastName());
        $this->assertSame($parts, $name->parts());
    }

    public static function names(): array
    {
        return [
            // ภาษาไทย
            'thai prefix with space' => ['นาย ทดสอบ ระบบ', 'นาย', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai prefix attached' => ['นายทดสอบ ระบบ', 'นาย', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai without prefix' => ['ทดสอบ ระบบ', null, 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai nang sao is not nang' => ['นางสาวทดสอบ ระบบ', 'นางสาว', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai nang' => ['นาง ทดสอบ ระบบ', 'นาง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai abbreviated prefix' => ['น.ส.ทดสอบ ระบบ', 'น.ส.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai abbreviated prefix with space' => ['ด.ช. ทดสอบ ระบบ', 'ด.ช.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai child prefix' => ['เด็กหญิงทดสอบ ระบบ', 'เด็กหญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'thai name starting with leading vowel' => ['นายเอก ระบบ', 'นาย', 'เอก', 'ระบบ', ['เอก', 'ระบบ']],
            'thai multi word last name' => ['นาย ทดสอบ ณ อยุธยา', 'นาย', 'ทดสอบ', 'ณ อยุธยา', ['ทดสอบ', 'ณ', 'อยุธยา']],
            'thai first name only' => ['นาย ทดสอบ', 'นาย', 'ทดสอบ', '', ['ทดสอบ']],
            // ตัวถัดจาก "นาย" เป็นวรรณยุกต์ แปลว่า "นาย" เป็นส่วนหนึ่งของชื่อ ไม่ใช่คำนำหน้า
            'thai prefix followed by combining mark' => ['นาย่า ระบบ', null, 'นาย่า', 'ระบบ', ['นาย่า', 'ระบบ']],
            // คำนำหน้าบุคคลทั่วไปใช้ได้ครั้งเดียว ชื่อที่ขึ้นต้นด้วยคำนำหน้าจึงไม่ถูกตัดซ้ำ
            'thai title is not stacked' => ['นาย นางนวล ระบบ', 'นาย', 'นางนวล', 'ระบบ', ['นางนวล', 'ระบบ']],
            'thai khun ying' => ['คุณหญิง ทดสอบ ระบบ', 'คุณหญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],

            // ยศทหาร / ตำรวจ
            'army rank full' => ['ร้อยตรี ทดสอบ ระบบ', 'ร้อยตรี', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'army rank full attached' => ['พันเอกทดสอบ ระบบ', 'พันเอก', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'army rank abbreviated' => ['พ.ต. ทดสอบ ระบบ', 'พ.ต.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'army nco abbreviated attached' => ['จ.ส.อ.ทดสอบ ระบบ', 'จ.ส.อ.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'army private' => ['พลฯ ทดสอบ ระบบ', 'พลฯ', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'navy rank' => ['นาวาเอก ทดสอบ ระบบ', 'นาวาเอก', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'navy admiral abbreviated' => ['พล.ร.อ. ทดสอบ ระบบ', 'พล.ร.อ.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'air force rank is not navy rank' => ['นาวาอากาศเอก ทดสอบ ระบบ', 'นาวาอากาศเอก', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'air force abbreviated is not army' => ['พล.อ.อ. ทดสอบ ระบบ', 'พล.อ.อ.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'police rank abbreviated is not army' => ['พ.ต.อ. ทดสอบ ระบบ', 'พ.ต.อ.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'police rank full attached' => ['พลตำรวจเอกทดสอบ ระบบ', 'พลตำรวจเอก', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'police sergeant' => ['ด.ต. ทดสอบ ระบบ', 'ด.ต.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'female rank attached' => ['ร.ต.อ.หญิง ทดสอบ ระบบ', 'ร.ต.อ.หญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'female rank with space' => ['พ.ต.ท. หญิง ทดสอบ ระบบ', 'พ.ต.ท. หญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'female rank full word' => ['ร้อยตำรวจโทหญิงทดสอบ ระบบ', 'ร้อยตำรวจโทหญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'acting rank full' => ['ว่าที่ร้อยตรี ทดสอบ ระบบ', 'ว่าที่ร้อยตรี', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'acting rank abbreviated with space' => ['ว่าที่ ร.ต. ทดสอบ ระบบ', 'ว่าที่ ร.ต.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'acting female rank attached' => ['ว่าที่ร.ต.หญิงทดสอบ ระบบ', 'ว่าที่ร.ต.หญิง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            // "ว่าที่" และ "หญิง" ที่ไม่ได้อยู่คู่กับยศ ถือเป็นส่วนหนึ่งของชื่อ
            'acting without rank is part of name' => ['ว่าที่ทดสอบ ระบบ', null, 'ว่าที่ทดสอบ', 'ระบบ', ['ว่าที่ทดสอบ', 'ระบบ']],
            'ying without rank is a first name' => ['หญิง ระบบ', null, 'หญิง', 'ระบบ', ['หญิง', 'ระบบ']],
            'title then ying is a first name' => ['นางสาว หญิง ระบบ', 'นางสาว', 'หญิง', 'ระบบ', ['หญิง', 'ระบบ']],

            // วิชาการ / วิชาชีพ / ราชสกุล
            'doctor' => ['ดร.ทดสอบ ระบบ', 'ดร.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'medical doctor' => ['นพ. ทดสอบ ระบบ', 'นพ.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'stacked academic' => ['ผศ.ดร.ทดสอบ ระบบ', 'ผศ.ดร.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'stacked academic full word' => ['รองศาสตราจารย์ ดร. ทดสอบ ระบบ', 'รองศาสตราจารย์ ดร.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'rank then academic' => ['พ.ต.อ. ดร. ทดสอบ ระบบ', 'พ.ต.อ. ดร.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'royal abbreviated' => ['ม.ร.ว. ทดสอบ ระบบ', 'ม.ร.ว.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'royal full attached' => ['หม่อมหลวงทดสอบ ระบบ', 'หม่อมหลวง', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],
            'rank then royal' => ['พล.อ. ม.ล. ทดสอบ ระบบ', 'พล.อ. ม.ล.', 'ทดสอบ', 'ระบบ', ['ทดสอบ', 'ระบบ']],

            // ภาษาอังกฤษ
            'english prefix with space' => ['MR TEST SYSTEM', 'MR', 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english prefix with dot' => ['MR. TEST SYSTEM', 'MR.', 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english prefix with dot attached' => ['MR.TEST SYSTEM', 'MR.', 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english without prefix' => ['TEST SYSTEM', null, 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english mixed case' => ['Mr Test System', 'Mr', 'Test', 'System', ['Test', 'System']],
            'english mrs is not mr' => ['MRS TEST SYSTEM', 'MRS', 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english miss' => ['MISS TEST SYSTEM', 'MISS', 'TEST', 'SYSTEM', ['TEST', 'SYSTEM']],
            'english ms' => ['Ms. Test System', 'Ms.', 'Test', 'System', ['Test', 'System']],
            'english prefix attached is part of name' => ['MRSMITH SYSTEM', null, 'MRSMITH', 'SYSTEM', ['MRSMITH', 'SYSTEM']],
            'english name starting with miss' => ['MISSY SYSTEM', null, 'MISSY', 'SYSTEM', ['MISSY', 'SYSTEM']],
            'english middle name goes to last name' => ['MR TEST MIDDLE SYSTEM', 'MR', 'TEST', 'MIDDLE SYSTEM', ['TEST', 'MIDDLE', 'SYSTEM']],
        ];
    }

    /**
     * @dataProvider nameCandidates
     */
    #[DataProvider('nameCandidates')]
    public function test_name_candidates(string $raw, array $firstNames, array $lastNames): void
    {
        $name = AccountName::from($raw);

        $this->assertSame($firstNames, $name->firstNameCandidates());
        $this->assertSame($lastNames, $name->lastNameCandidates());
        $this->assertSame($name->firstName(), $name->firstNameCandidates()[0]);
        if ($name->lastName() !== '') {
            $this->assertSame($name->lastName(), $name->lastNameCandidates()[0]);
        }
    }

    public static function nameCandidates(): array
    {
        return [
            // คำนำหน้าติดชื่อ: กำกวม
            'attached nang is ambiguous' => ['นางนวล ระบบ', ['นวล', 'นางนวล'], ['ระบบ']],
            'attached nai is ambiguous' => ['นายทดสอบ ระบบ', ['ทดสอบ', 'นายทดสอบ'], ['ระบบ']],
            'attached rank full word' => ['พันเอกทดสอบ ระบบ', ['ทดสอบ', 'พันเอกทดสอบ'], ['ระบบ']],
            'only last attached token is added' => ['ว่าที่ร้อยตรีทดสอบ ระบบ', ['ทดสอบ', 'ร้อยตรีทดสอบ'], ['ระบบ']],
            'attached female suffix' => ['ร.ต.อ.หญิงทดสอบ ระบบ', ['ทดสอบ', 'หญิงทดสอบ'], ['ระบบ']],

            // ไม่กำกวม
            'spaced prefix' => ['นาย ทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'no prefix' => ['ทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'attached abbreviation with dot' => ['น.ส.ทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'stacked abbreviations' => ['ผศ.ดร.ทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'army private abbreviation' => ['พลฯทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'spaced female suffix' => ['พ.ต.ท. หญิง ทดสอบ ระบบ', ['ทดสอบ'], ['ระบบ']],
            'title then name starting with title' => ['นาย นางนวล ระบบ', ['นางนวล'], ['ระบบ']],
            'english prefix with dot attached' => ['MR.TEST SYSTEM', ['TEST'], ['SYSTEM']],
            'english prefix with space' => ['MR TEST SYSTEM', ['TEST'], ['SYSTEM']],

            // นามสกุลหลายคำ / ชื่อกลาง
            'thai multi word last name' => ['นาย ทดสอบ ณ อยุธยา', ['ทดสอบ'], ['ณ อยุธยา', 'อยุธยา']],
            'english middle name' => ['MR TEST MIDDLE SYSTEM', ['TEST'], ['MIDDLE SYSTEM', 'SYSTEM']],
            'english two middle names' => ['TEST A B SYSTEM', ['TEST'], ['A B SYSTEM', 'B SYSTEM', 'SYSTEM']],
            'both ambiguities' => ['นางนวล ณ อยุธยา', ['นวล', 'นางนวล'], ['ณ อยุธยา', 'อยุธยา']],

            // ไม่มีนามสกุล
            'first name only' => ['นาย ทดสอบ', ['ทดสอบ'], []],
            'attached first name only' => ['นางนวล', ['นวล', 'นางนวล'], []],
        ];
    }

    public function test_value_collapses_whitespace(): void
    {
        $name = AccountName::from("  นาย  ทดสอบ \t ระบบ\u{00A0} ");

        $this->assertSame('นาย ทดสอบ ระบบ', $name->value());
        $this->assertSame('นาย', $name->prefix());
        $this->assertSame(['ทดสอบ', 'ระบบ'], $name->parts());
    }

    public function test_value_keeps_attached_prefix_as_written(): void
    {
        $this->assertSame('นายทดสอบ ระบบ', AccountName::from('นายทดสอบ ระบบ')->value());
    }

    /**
     * @dataProvider namesWithoutName
     */
    #[DataProvider('namesWithoutName')]
    public function test_name_without_words_throws(string $raw): void
    {
        $this->expectException(AccountNameException::class);

        AccountName::from($raw);
    }

    public static function namesWithoutName(): array
    {
        return [
            'empty' => [''],
            'spaces' => ['   '],
            'thai prefix only' => ['นาย'],
            'thai prefix only with space' => ['นางสาว '],
            'english prefix only with dot' => ['MR.'],
            'rank only' => ['พ.ต.อ.'],
            'female rank only' => ['ร.ต.อ.หญิง'],
            'acting rank only' => ['ว่าที่ ร.ต.'],
            'stacked academic only' => ['ผศ.ดร.'],
        ];
    }

    public function test_thai_prefixes_have_no_duplicates(): void
    {
        $source = file_get_contents((new \ReflectionClass(AccountName::class))->getFileName());
        preg_match('/THAI_PREFIXES = \[(.*?)\n    \];/s', $source, $block);
        preg_match_all("/'([^']+)' => self::KIND_/u", $block[1], $keys);

        $duplicates = array_keys(array_filter(array_count_values($keys[1]), fn ($count) => $count > 1));

        $this->assertSame([], $duplicates, 'คีย์ซ้ำใน THAI_PREFIXES จะถูกเขียนทับเงียบๆ');
    }

    public function test_exception_is_an_invalid_argument_exception(): void
    {
        try {
            AccountName::from('นาย');
            $this->fail('ต้องโยน exception');
        } catch (InvalidArgumentException $e) {
            $this->assertInstanceOf(AccountNameException::class, $e);
            $this->assertStringNotContainsString('นาย', $e->getMessage());
        }
    }

    public function test_to_array(): void
    {
        $this->assertSame([
            'value' => 'นาย ทดสอบ ระบบ',
            'prefix' => 'นาย',
            'firstName' => 'ทดสอบ',
            'lastName' => 'ระบบ',
            'parts' => ['ทดสอบ', 'ระบบ'],
            'firstNameCandidates' => ['ทดสอบ'],
            'lastNameCandidates' => ['ระบบ'],
        ], AccountName::from('นาย ทดสอบ ระบบ')->toArray());
    }

    public function test_to_array_with_ambiguous_name(): void
    {
        $this->assertSame([
            'value' => 'นางนวล ณ อยุธยา',
            'prefix' => 'นาง',
            'firstName' => 'นวล',
            'lastName' => 'ณ อยุธยา',
            'parts' => ['นวล', 'ณ', 'อยุธยา'],
            'firstNameCandidates' => ['นวล', 'นางนวล'],
            'lastNameCandidates' => ['ณ อยุธยา', 'อยุธยา'],
        ], AccountName::from('นางนวล ณ อยุธยา')->toArray());
    }

    public function test_to_array_without_prefix(): void
    {
        $this->assertSame([
            'value' => 'TEST SYSTEM',
            'prefix' => null,
            'firstName' => 'TEST',
            'lastName' => 'SYSTEM',
            'parts' => ['TEST', 'SYSTEM'],
            'firstNameCandidates' => ['TEST'],
            'lastNameCandidates' => ['SYSTEM'],
        ], AccountName::from('TEST SYSTEM')->toArray());
    }
}
