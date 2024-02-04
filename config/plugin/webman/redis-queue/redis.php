<?php
$envConfig=envs('redis');

return [
    'default' => [
        'host' => $envConfig['queue_con'],
        'options' => [
            'auth' => $envConfig['password'],      //密码，字符串类型，可选参数
            'db' => 6,
            'prefix' => '',       // key 前缀
            'max_attempts'  => 5, // 消费失败后，重试次数
            'retry_seconds' => 8, // 重试间隔，单位秒
        ]
    ],

];
