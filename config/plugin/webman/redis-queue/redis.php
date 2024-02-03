<?php
return [
//    'default' => [
//        'host' => 'redis://172.31.37.151:6379',
//        'options' => [
//            'auth' => '52redis',       // 密码，字符串类型，可选参数
//            'db' => 6,            // 数据库
//            'prefix' => '',       // key 前缀
//            'max_attempts'  => 3, // 消费失败后，重试次数
//            'retry_seconds' => 5, // 重试间隔，单位秒
//        ]
//    ]

    'default' => [
        'host' => 'redis://47.128.15.179:6379', //测试服
        'options' => [
            'auth' => '52redis',       // 密码，字符串类型，可选参数
            'prefix' => '',       // key 前缀
            'max_attempts'  => 5, // 消费失败后，重试次数
            'retry_seconds' => 8, // 重试间隔，单位秒
        ]
    ],

];
