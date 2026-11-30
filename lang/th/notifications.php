<?php

return [
    'booking_details' => 'หมายเลขอ้างอิง :reference · :customer · :vehicle · :pickup → :return · ยอดรวม :total',
    'new_booking' => [
        'subject' => 'คำขอจองรถใหม่ :reference',
        'intro' => 'ลูกค้าส่งคำขอจองรถเข้ามา รถจะถูกกันไว้ให้เป็นเวลา :expires ชั่วโมง โปรดยืนยันหรือยกเลิกก่อนครบกำหนด',
        'action' => 'ตรวจสอบการจอง',
    ],
    'new_handover' => [
        'subject' => 'ลูกค้าต้องการความช่วยเหลือจากคุณ',
        'intro' => 'ผู้ช่วย AI ให้เช่ารถส่งต่อการสนทนาให้ทีมงานแล้ว',
        'reason' => 'เหตุผล: :reason',
        'action' => 'เปิดการสนทนา',
    ],
    'customer_cancelled' => [
        'subject' => 'ลูกค้ายกเลิกการจอง :reference',
        'intro' => ':customer ยกเลิกการจอง :reference แล้ว รถกลับมาว่างอีกครั้ง',
    ],
    'booking_status' => [
        'greeting' => 'เรียน คุณ :name',
        'subject' => [
            'pending' => 'เราได้รับคำขอ :reference ของคุณแล้ว',
            'confirmed' => 'การจอง :reference ของคุณได้รับการยืนยันแล้ว',
            'cancelled' => 'การจอง :reference ของคุณถูกยกเลิกแล้ว',
            'expired' => 'คำขอ :reference ของคุณหมดอายุแล้ว',
        ],
        'body' => [
            'pending' => 'ขอบคุณที่เลือก :rental เราได้รับคำขอจองรถของคุณแล้ว และทีมงานจะยืนยันภายใน :hours ชั่วโมง',
            'confirmed' => ':rental ยืนยันการจองของคุณแล้ว เรารอต้อนรับคุณ',
            'cancelled' => 'การจองของคุณกับ :rental ถูกยกเลิกแล้ว',
            'expired' => 'เราไม่สามารถยืนยันคำขอของคุณได้ทันเวลา คำขอจึงหมดอายุและรถถูกปล่อยคืนเข้าระบบ ยินดีให้คุณส่งคำขอใหม่อีกครั้ง',
        ],
        'contact' => 'มีข้อสงสัย? ติดต่อเรา: :phone',
    ],
];
