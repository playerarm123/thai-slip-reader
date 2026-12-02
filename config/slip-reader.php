<?php

return [
    /*
     * driver ที่ใช้เมื่อไม่ได้ระบุ (อ่านโดย ConfigRepositoryResolver)
     * แอปแบบ SaaS ที่ bind SlipConfigResolver เอง จะเลือก driver ตาม tenant แทน
     */
    'default' => env('SLIP_READER_DRIVER', 'easy_slip'),

    /*
     * ภาษาของข้อความที่แสดงให้ผู้ใช้ แยกจาก app.locale
     * เพราะแอปอาจตั้ง locale เป็น en แต่ยังต้องการข้อความภาษาไทย
     */
    'locale' => env('SLIP_READER_LOCALE', 'th'),

    /*
     * ตัวเลือกของแต่ละ driver ที่ไม่ใช่ความลับ ใช้ร่วมกันทุก tenant
     * ห้ามใส่ access token ที่นี่ เพราะจะถูกใช้เป็นค่าตั้งต้นของทุก tenant
     */
    'drivers' => [
        'easy_slip' => [
            'url' => env('EASY_SLIP_API_URL', 'https://developer.easyslip.com/api/'),
            'timeout' => 15,
            'check_duplicate' => false,
        ],
    ],

    /*
     * credential สำหรับแอปแบบ single-tenant เท่านั้น
     * อ่านโดย ConfigRepositoryResolver ตัวเดียว resolver ของ tenant จะไม่ใช้ค่านี้
     * tenant ที่ไม่มี token จึงได้ผล NOT_CONFIGURED แทนการใช้ token ของแพลตฟอร์ม
     */
    'credentials' => [
        'easy_slip' => [
            'access_token' => env('EASY_SLIP_ACCESS_TOKEN'),
        ],
    ],
];
