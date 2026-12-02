<?php

namespace Playerarm123\SlipReader\Bank;

use Playerarm123\SlipReader\Exceptions\AccountNameException;

final class AccountName
{
    private const KIND_TITLE = 'title';
    private const KIND_RANK = 'rank';
    private const KIND_HONORIFIC = 'honorific';
    private const KIND_ACTING = 'acting';

    /**
     * คำนำหน้าภาษาไทย => ประเภท
     *
     * - title: คำนำหน้าบุคคลทั่วไป ใช้ได้ครั้งเดียว และจบการตัดคำนำหน้า
     *   (กันกรณี "นาย นางนวล ระบบ" ไม่ให้ตัด "นาง" ซ้ำ)
     * - rank: ยศทหาร/ตำรวจ ตามด้วย "หญิง" ได้ เช่น "ร.ต.อ.หญิง"
     * - honorific: คำนำหน้าทางวิชาการ/วิชาชีพ/ราชสกุล ซ้อนกันได้ เช่น "ผศ.ดร."
     * - acting: "ว่าที่" นับเป็นคำนำหน้าเฉพาะเมื่อตามด้วยยศ
     *
     * คำนำหน้าอาจติดกับชื่อได้ เช่น "นายทดสอบ ระบบ" ระบบจะเทียบคำที่ยาวกว่าก่อนเสมอ
     * (ดู sortedThaiPrefixes()) จึงไม่ต้องเรียงลำดับในนี้เอง
     * อักษรย่อที่ซ้ำกันระหว่างเหล่าทัพ (เช่น ร.อ. = ร้อยเอก/เรือเอก/เรืออากาศเอก) ใส่ครั้งเดียว
     */
    private const THAI_PREFIXES = [
        // บุคคลทั่วไป
        'นาย' => self::KIND_TITLE,
        'นาง' => self::KIND_TITLE,
        'นางสาว' => self::KIND_TITLE,
        'น.ส.' => self::KIND_TITLE,
        'เด็กชาย' => self::KIND_TITLE,
        'เด็กหญิง' => self::KIND_TITLE,
        'ด.ช.' => self::KIND_TITLE,
        'ด.ญ.' => self::KIND_TITLE,
        'คุณหญิง' => self::KIND_TITLE,
        'ท่านผู้หญิง' => self::KIND_TITLE,

        'ว่าที่' => self::KIND_ACTING,

        // ทหารบก
        'พลเอก' => self::KIND_RANK, 'พล.อ.' => self::KIND_RANK,
        'พลโท' => self::KIND_RANK, 'พล.ท.' => self::KIND_RANK,
        'พลตรี' => self::KIND_RANK, 'พล.ต.' => self::KIND_RANK,
        'พันเอก' => self::KIND_RANK, 'พ.อ.' => self::KIND_RANK,
        'พันโท' => self::KIND_RANK, 'พ.ท.' => self::KIND_RANK,
        'พันตรี' => self::KIND_RANK, 'พ.ต.' => self::KIND_RANK,
        'ร้อยเอก' => self::KIND_RANK, 'ร.อ.' => self::KIND_RANK,
        'ร้อยโท' => self::KIND_RANK, 'ร.ท.' => self::KIND_RANK,
        'ร้อยตรี' => self::KIND_RANK, 'ร.ต.' => self::KIND_RANK,
        'จ่าสิบเอก' => self::KIND_RANK, 'จ.ส.อ.' => self::KIND_RANK,
        'จ่าสิบโท' => self::KIND_RANK, 'จ.ส.ท.' => self::KIND_RANK,
        'จ่าสิบตรี' => self::KIND_RANK, 'จ.ส.ต.' => self::KIND_RANK,
        'สิบเอก' => self::KIND_RANK, 'ส.อ.' => self::KIND_RANK,
        'สิบโท' => self::KIND_RANK, 'ส.ท.' => self::KIND_RANK,
        'สิบตรี' => self::KIND_RANK, 'ส.ต.' => self::KIND_RANK,
        'พลทหาร' => self::KIND_RANK, 'พลฯ' => self::KIND_RANK,

        // ทหารเรือ
        'พลเรือเอก' => self::KIND_RANK, 'พล.ร.อ.' => self::KIND_RANK,
        'พลเรือโท' => self::KIND_RANK, 'พล.ร.ท.' => self::KIND_RANK,
        'พลเรือตรี' => self::KIND_RANK, 'พล.ร.ต.' => self::KIND_RANK,
        'นาวาเอก' => self::KIND_RANK, 'น.อ.' => self::KIND_RANK,
        'นาวาโท' => self::KIND_RANK, 'น.ท.' => self::KIND_RANK,
        'นาวาตรี' => self::KIND_RANK, 'น.ต.' => self::KIND_RANK,
        'เรือเอก' => self::KIND_RANK,
        'เรือโท' => self::KIND_RANK,
        'เรือตรี' => self::KIND_RANK,
        'พันจ่าเอก' => self::KIND_RANK, 'พ.จ.อ.' => self::KIND_RANK,
        'พันจ่าโท' => self::KIND_RANK, 'พ.จ.ท.' => self::KIND_RANK,
        'พันจ่าตรี' => self::KIND_RANK, 'พ.จ.ต.' => self::KIND_RANK,
        'จ่าเอก' => self::KIND_RANK, 'จ.อ.' => self::KIND_RANK,
        'จ่าโท' => self::KIND_RANK, 'จ.ท.' => self::KIND_RANK,
        'จ่าตรี' => self::KIND_RANK, 'จ.ต.' => self::KIND_RANK,

        // ทหารอากาศ
        'พลอากาศเอก' => self::KIND_RANK, 'พล.อ.อ.' => self::KIND_RANK,
        'พลอากาศโท' => self::KIND_RANK, 'พล.อ.ท.' => self::KIND_RANK,
        'พลอากาศตรี' => self::KIND_RANK, 'พล.อ.ต.' => self::KIND_RANK,
        'นาวาอากาศเอก' => self::KIND_RANK,
        'นาวาอากาศโท' => self::KIND_RANK,
        'นาวาอากาศตรี' => self::KIND_RANK,
        'เรืออากาศเอก' => self::KIND_RANK,
        'เรืออากาศโท' => self::KIND_RANK,
        'เรืออากาศตรี' => self::KIND_RANK,
        'พันจ่าอากาศเอก' => self::KIND_RANK, 'พ.อ.อ.' => self::KIND_RANK,
        'พันจ่าอากาศโท' => self::KIND_RANK, 'พ.อ.ท.' => self::KIND_RANK,
        'พันจ่าอากาศตรี' => self::KIND_RANK, 'พ.อ.ต.' => self::KIND_RANK,
        'จ่าอากาศเอก' => self::KIND_RANK,
        'จ่าอากาศโท' => self::KIND_RANK,
        'จ่าอากาศตรี' => self::KIND_RANK,

        // ตำรวจ
        'พลตำรวจเอก' => self::KIND_RANK, 'พล.ต.อ.' => self::KIND_RANK,
        'พลตำรวจโท' => self::KIND_RANK, 'พล.ต.ท.' => self::KIND_RANK,
        'พลตำรวจตรี' => self::KIND_RANK, 'พล.ต.ต.' => self::KIND_RANK,
        'พันตำรวจเอก' => self::KIND_RANK, 'พ.ต.อ.' => self::KIND_RANK,
        'พันตำรวจโท' => self::KIND_RANK, 'พ.ต.ท.' => self::KIND_RANK,
        'พันตำรวจตรี' => self::KIND_RANK, 'พ.ต.ต.' => self::KIND_RANK,
        'ร้อยตำรวจเอก' => self::KIND_RANK, 'ร.ต.อ.' => self::KIND_RANK,
        'ร้อยตำรวจโท' => self::KIND_RANK, 'ร.ต.ท.' => self::KIND_RANK,
        'ร้อยตำรวจตรี' => self::KIND_RANK, 'ร.ต.ต.' => self::KIND_RANK,
        'ดาบตำรวจ' => self::KIND_RANK, 'ด.ต.' => self::KIND_RANK,
        'จ่าสิบตำรวจ' => self::KIND_RANK,
        'สิบตำรวจเอก' => self::KIND_RANK, 'ส.ต.อ.' => self::KIND_RANK,
        'สิบตำรวจโท' => self::KIND_RANK, 'ส.ต.ท.' => self::KIND_RANK,
        'สิบตำรวจตรี' => self::KIND_RANK, 'ส.ต.ต.' => self::KIND_RANK,
        'พลตำรวจ' => self::KIND_RANK,

        // วิชาการ / วิชาชีพ
        'ศาสตราจารย์' => self::KIND_HONORIFIC, 'ศ.' => self::KIND_HONORIFIC,
        'รองศาสตราจารย์' => self::KIND_HONORIFIC, 'รศ.' => self::KIND_HONORIFIC,
        'ผู้ช่วยศาสตราจารย์' => self::KIND_HONORIFIC, 'ผศ.' => self::KIND_HONORIFIC,
        'ดร.' => self::KIND_HONORIFIC,
        'นพ.' => self::KIND_HONORIFIC,
        'พญ.' => self::KIND_HONORIFIC,
        'ทพ.' => self::KIND_HONORIFIC,
        'ทพญ.' => self::KIND_HONORIFIC,
        'ภก.' => self::KIND_HONORIFIC,
        'ภญ.' => self::KIND_HONORIFIC,

        // ราชสกุล
        'หม่อมเจ้า' => self::KIND_HONORIFIC, 'ม.จ.' => self::KIND_HONORIFIC,
        'หม่อมราชวงศ์' => self::KIND_HONORIFIC, 'ม.ร.ว.' => self::KIND_HONORIFIC,
        'หม่อมหลวง' => self::KIND_HONORIFIC, 'ม.ล.' => self::KIND_HONORIFIC,
    ];

    /**
     * ต่อท้ายยศสำหรับผู้หญิง เช่น "ร.ต.อ.หญิง", "พ.ต.ท. หญิง"
     */
    private const FEMALE_RANK_SUFFIX = 'หญิง';

    /** @var array<string, string>|null THAI_PREFIXES ที่เรียงจากยาวไปสั้นแล้ว */
    private static ?array $sortedThaiPrefixes = null;

    /**
     * คำนำหน้าภาษาอังกฤษ (ไม่สนตัวพิมพ์เล็ก/ใหญ่) ต้องตามด้วยจุดหรือช่องว่างเท่านั้น
     * เพื่อไม่ให้ตัดชื่ออย่าง "MRSMITH" หรือ "MISSY" ผิด
     */
    private const ENGLISH_PREFIXES = [
        'MISS',
        'MRS',
        'MR',
        'MS',
    ];

    /**
     * สระบน/ล่างและวรรณยุกต์ที่ต้องเกาะกับพยัญชนะตัวก่อนหน้า
     * ถ้าตัวถัดจากคำนำหน้าเป็นตัวเหล่านี้ แปลว่าคำนำหน้านั้นเป็นส่วนหนึ่งของชื่อ
     */
    private const THAI_COMBINING_MARKS = '/^[\x{0E31}\x{0E34}-\x{0E3A}\x{0E47}-\x{0E4E}]/u';

    private string $value;
    private ?string $prefix;
    private string $firstName;
    private string $lastName;
    private array $parts;
    private array $firstNameCandidates;
    private array $lastNameCandidates;

    private function __construct(string $value)
    {
        $normalized = $this->normalize($value);
        [$prefix, $name, $attachedPrefix] = $this->splitPrefix($normalized);

        if ($name === '') {
            throw AccountNameException::withoutName();
        }

        $parts = explode(' ', $name);

        $this->value = $normalized;
        $this->prefix = $prefix;
        $this->parts = $parts;
        $this->firstName = $parts[0];
        $this->lastName = implode(' ', array_slice($parts, 1));

        $this->firstNameCandidates = [$this->firstName];
        if ($attachedPrefix !== null) {
            $this->firstNameCandidates[] = $attachedPrefix . $this->firstName;
        }

        $this->lastNameCandidates = [];
        for ($i = 1; $i < count($parts); $i++) {
            $this->lastNameCandidates[] = implode(' ', array_slice($parts, $i));
        }
    }

    public static function from(string $value):self
    {
        return new self($value);
    }

    /**
     * ตัดช่องว่างหัวท้าย และยุบช่องว่างที่ติดกันหลายตัว (รวมถึง NBSP) ให้เหลือตัวเดียว
     */
    private function normalize(string $value):string
    {
        return trim(preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', $value));
    }

    /**
     * ตัดคำนำหน้า (ซ้อนกันได้หลายคำ) ออกจากต้นชื่อ
     * คำนำหน้าที่ได้คือข้อความช่วงต้นตามที่เขียนมา เช่น "ว่าที่ ร.ต.", "ผศ.ดร."
     *
     * คืนคำนำหน้าคำสุดท้ายด้วย ถ้ามันเขียนติดกับชื่อและไม่มีจุด เพราะอาจเป็นส่วนหนึ่งของชื่อก็ได้
     * เช่น "นางนวล ระบบ" อาจเป็น นาง + นวล หรือชื่อ "นางนวล" ส่วน "น.ส.ทดสอบ" ไม่กำกวม
     *
     * @return array{0: ?string, 1: string, 2: ?string} [คำนำหน้า, ชื่อที่เหลือ, คำนำหน้าที่อาจเป็นส่วนของชื่อ]
     */
    private function splitPrefix(string $value):array
    {
        $rest = $value;
        $lastTokenStart = null;

        while (true) {
            $match = $this->matchThaiPrefix($rest);

            if ($match === null) {
                $english = $this->stripEnglishPrefix($rest);
                if ($english !== null) {
                    $lastTokenStart = strlen($value) - strlen($rest);
                    $rest = $english;
                }
                break;
            }

            [$kind, $after] = $match;

            if ($kind === self::KIND_ACTING) {
                $next = $this->matchThaiPrefix(ltrim($after));
                if ($next === null || $next[0] !== self::KIND_RANK) {
                    break;
                }
                // ยศที่ตามมาจะถูกตัดในรอบถัดไป
                $rest = ltrim($after);
                continue;
            }

            $lastTokenStart = strlen($value) - strlen($rest);
            $rest = $after;

            if ($kind === self::KIND_TITLE) {
                break;
            }

            if ($kind === self::KIND_RANK) {
                $trimmed = ltrim($rest);
                $female = $this->stripThaiWord($trimmed, self::FEMALE_RANK_SUFFIX);
                if ($female !== null) {
                    $lastTokenStart = strlen($value) - strlen($trimmed);
                    $rest = $female;
                }
            }

            $rest = ltrim($rest);
        }

        $name = ltrim($rest);
        $nameStart = strlen($value) - strlen($name);
        $prefix = rtrim(substr($value, 0, $nameStart));

        $attachedPrefix = null;
        if ($lastTokenStart !== null) {
            $lastToken = substr($value, $lastTokenStart, $nameStart - $lastTokenStart);
            if (!preg_match('/[\s.ฯ]/u', $lastToken)) {
                $attachedPrefix = $lastToken;
            }
        }

        return [$prefix === '' ? null : $prefix, $name, $attachedPrefix];
    }

    /**
     * @return array{0: string, 1: string}|null [ประเภท, ข้อความที่เหลือหลังคำนำหน้า]
     */
    private function matchThaiPrefix(string $value):?array
    {
        foreach (self::sortedThaiPrefixes() as $prefix => $kind) {
            $rest = $this->stripThaiWord($value, $prefix);
            if ($rest !== null) {
                return [$kind, $rest];
            }
        }

        return null;
    }

    /**
     * ตัด $word ออกจากต้นข้อความ ถ้าตัวถัดไปไม่ใช่สระบน/ล่างหรือวรรณยุกต์
     * (ถ้าเป็น แปลว่า $word เป็นส่วนหนึ่งของคำอื่น เช่น "นาย่า")
     */
    private function stripThaiWord(string $value, string $word):?string
    {
        if (!str_starts_with($value, $word)) {
            return null;
        }
        $rest = substr($value, strlen($word));
        if (preg_match(self::THAI_COMBINING_MARKS, $rest)) {
            return null;
        }
        return $rest;
    }

    private function stripEnglishPrefix(string $value):?string
    {
        foreach (self::ENGLISH_PREFIXES as $prefix) {
            // "MR." ตามด้วยอะไรก็ได้ หรือ "MR" ที่ตามด้วยช่องว่าง
            $pattern = '/^(?:' . $prefix . '\.|' . $prefix . '(?= ))(.*)$/iu';
            if (preg_match($pattern, $value, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * เรียงคำนำหน้าจากยาวไปสั้น เพื่อให้ "นางสาว" ถูกจับก่อน "นาง" และ "พ.ต.อ." ก่อน "พ.ต."
     *
     * @return array<string, string>
     */
    private static function sortedThaiPrefixes():array
    {
        if (self::$sortedThaiPrefixes === null) {
            $prefixes = self::THAI_PREFIXES;
            uksort($prefixes, fn (string $a, string $b) => strlen($b) <=> strlen($a));
            self::$sortedThaiPrefixes = $prefixes;
        }

        return self::$sortedThaiPrefixes;
    }

    public function prefix():?string
    {
        return $this->prefix;
    }
    public function firstName():string
    {
        return $this->firstName;
    }
    public function lastName():string
    {
        return $this->lastName;
    }
    /**
     * ชื่อจริงที่เป็นไปได้ ตัวแรกคือ firstName() เสมอ
     *
     * ถ้าคำนำหน้าเขียนติดกับชื่อ จะมีแบบที่นับคำนำหน้านั้นเป็นส่วนของชื่อเพิ่มมา
     * เช่น "นางนวล ระบบ" => ['นวล', 'นางนวล']
     *
     * @return string[]
     */
    public function firstNameCandidates():array
    {
        return $this->firstNameCandidates;
    }
    /**
     * นามสกุลที่เป็นไปได้ ตัวแรกคือ lastName() เสมอ ถ้าไม่มีนามสกุลจะได้ array ว่าง
     *
     * ถ้าหลังชื่อจริงมีหลายคำ จะไล่ตัดคำหน้าออกทีละคำ เผื่อคำแรกๆ เป็นชื่อกลาง
     * เช่น "MR TEST MIDDLE SYSTEM" => ['MIDDLE SYSTEM', 'SYSTEM']
     *
     * @return string[]
     */
    public function lastNameCandidates():array
    {
        return $this->lastNameCandidates;
    }
    public function hasPrefix():bool
    {
        return isset($this->prefix);
    }
    public function value():string
    {
        return $this->value;
    }
    public function parts():array
    {
        return $this->parts;
    }
    public function toArray():array
    {
        return [
            'value'=>$this->value,
            'prefix'=>$this->prefix,
            'firstName'=>$this->firstName,
            'lastName'=>$this->lastName,
            'parts'=>$this->parts,
            'firstNameCandidates'=>$this->firstNameCandidates,
            'lastNameCandidates'=>$this->lastNameCandidates,
        ];
    }
}
