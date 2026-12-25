<?php

return [

    'components' => [
        'backup_destination_list' => [
            'table' => [
                'actions' => [
                    'download' => 'ডাউনলোড করুন',
                    'delete' => 'মুছে ফেলুন',
                ],

                'fields' => [
                    'path' => 'পাথ',
                    'disk' => 'ডিস্ক',
                    'date' => 'তারিখ',
                    'size' => 'আকার',
                ],

                'filters' => [
                    'disk' => 'ডিস্ক',
                    'type' => 'ব্যাকআপের ধরন',
                ],
            ],
        ],

        'backup_destination_status_list' => [
            'table' => [
                'fields' => [
                    'name' => 'নাম',
                    'disk' => 'ডিস্ক',
                    'healthy' => 'সুস্থ',
                    'amount' => 'পরিমাণ',
                    'newest' => 'সবচেয়ে নতুন',
                    'used_storage' => 'ব্যবহৃত স্টোরেজ',
                    'no_backups_present' => 'কোনো ব্যাকআপ নেই',
                ],
            ],
        ],
    ],

    'pages' => [
        'backups' => [
            'actions' => [
                'create_backup' => 'ব্যাকআপ তৈরি করুন',
            ],

            'heading' => 'ব্যাকআপসমূহ',

            'messages' => [
                'backup_success' => 'পটভূমিতে নতুন ব্যাকআপ তৈরি করা হচ্ছে।',
                'backup_delete_success' => 'ব্যাকআপ সফলভাবে মুছে ফেলা হয়েছে।',
            ],

            'modal' => [
                'buttons' => [
                    'only_db' => 'শুধু ডাটাবেস',
                    'only_files' => 'শুধু ফাইল',
                    'db_and_files' => 'ডাটাবেস ও ফাইল',
                ],

                'label' => 'অনুগ্রহ করে একটি অপশন বেছে নিন',
            ],

            'navigation' => [
                'group' => 'সেটিংস',
                'label' => 'ব্যাকআপসমূহ',
            ],
        ],
    ],

];
