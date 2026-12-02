<?php

namespace Playerarm123\SlipReader\Contracts;

/**
 * บอกว่าตอนนี้ควรใช้ driver ไหน และ config อะไร
 *
 * ถูก resolve จาก container ทุกครั้งที่อ่านสลิป จึงอ่าน tenant ปัจจุบันได้
 * แอปแบบ SaaS bind class ของตัวเองแทน ConfigRepositoryResolver
 */
interface SlipConfigResolver
{
    /**
     * ชื่อ driver ที่ใช้ เช่น "easy_slip"
     */
    public function driverName(): string;

    /**
     * config ของ driver ที่จะทับ slip-reader.drivers.{driver} เช่น ['access_token' => '...']
     *
     * คืน [] หรือ token เป็น null ถ้ายังไม่ได้ตั้งค่า (driver จะตอบ NOT_CONFIGURED)
     *
     * @return array<string, mixed>
     */
    public function configFor(string $driver): array;
}
