<?php

return [
    'booking_details' => '編號 :reference · :customer · :vehicle · :pickup → :return · 總計 :total',
    'new_booking' => [
        'subject' => '新的租車申請 :reference',
        'intro' => '有客人送出了租車申請。系統會為其保留車輛 :expires 小時，請在期限前確認或取消。',
        'action' => '查看預約',
    ],
    'new_handover' => [
        'subject' => '有客人需要您的協助',
        'intro' => 'AI 租車助理已將一則對話轉交給團隊。',
        'reason' => '原因：:reason',
        'action' => '開啟對話',
    ],
    'customer_cancelled' => [
        'subject' => '客人已取消預約 :reference',
        'intro' => ':customer 已取消預約 :reference，車輛已恢復可租。',
    ],
    'booking_status' => [
        'greeting' => ':name 您好，',
        'subject' => [
            'pending' => '我們已收到您的申請 :reference',
            'confirmed' => '您的預約 :reference 已確認',
            'cancelled' => '您的預約 :reference 已取消',
            'expired' => '您的申請 :reference 已逾期',
        ],
        'body' => [
            'pending' => '感謝您選擇 :rental。我們已收到您的租車申請，團隊將在 :hours 小時內與您確認。',
            'confirmed' => ':rental 已確認您的預約，期待為您服務。',
            'cancelled' => '您在 :rental 的預約已取消。',
            'expired' => '我們未能及時確認您的申請，因此申請已逾期，車輛也已釋出。歡迎您重新申請。',
        ],
        'contact' => '有任何問題嗎？請聯絡我們：:phone',
    ],
];
