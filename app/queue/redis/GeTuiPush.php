<?php

namespace app\queue\redis;

use Throwable;
use Webman\RedisQueue\Consumer;
use Webman\RedisQueue\Redis;

class GeTuiPush implements Consumer {
    // 要消费的队列名
    public $queue = 'getui-push';
    public $connection = 'default';
    private $appkey = '25JWsslScE9BWKrMGUf6A5';
    private $domainUrl = 'https://restapi.getui.com/v2/';
    private $masterSecret = 'bcLZoMzvze5xlrhCiw8O18';
    private $appId = 'Kwo30eUsGX8Z5MGOnW9rb5';

    private $tryCount = 3;
    private string $authToken = '';
    // 连接名，对应 plugin/webman/redis-queue/redis.php 里的连接`
    private $redisKey = 'getuiToken';


    // 消费
    public function consume($data) {

        $this->auth();
        if (is_array($data['cids'])) { //批量推
            $params = $this->setSingleBatchCidParams($data['cids'], $data['title'], $data['body']);
            $this->httpRequest('/push/single/batch/cid', $params);
        }

        if (is_string($data['cids'])) { //单推
            $params = $this->setSingleCidParams($data['devices'], $data['cids'], $data['title'], $data['body']);
            $this->httpRequest('/push/single/cid', $params);
        }

    }

    private function auth() {

        if (!$token = Redis::get($this->redisKey)) {
            $timeStamp = $this->getMicroTime();
            $sign = hash("sha256", $this->appkey . $timeStamp . $this->masterSecret);

            $param = [];
            $param['appkey'] = $this->appkey;
            $param['sign'] = $sign;
            $param['timestamp'] = $timeStamp;

            $rep = $this->httpRequest('/auth', $param);
            if ($rep === false && config('app')['debug']) {
                var_dump('个推auth请求失败！');
                return false;
            }

            $rep = json_decode($rep, true);
            if (isset($rep["data"]["token"])) {
                $this->authToken = $rep["data"]["token"];
                $ttl = 3600 * 23.5;
                Redis::setEx($this->redisKey, $ttl, $this->authToken);
                return $this->authToken;
            }
            return false;
        }
        return $this->authToken = $token;
    }

    private function getMicroTime() {
        list($usec, $sec) = explode(" ", microtime());
        $time = ($sec . substr($usec, 2, 3));
        return $time;
    }

    private function httpRequest($api, $params) {
        $domainUrl = ''; //清空变量内存
        $domainUrl = $this->domainUrl . $this->appId . $api;

        $rep = $this->request($params, $this->buildHead(), $domainUrl);

        return $rep;
    }

    private function request($data, $headers, $domainUrl) {
        $data = json_encode($data);
        $curl = curl_init($domainUrl);

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_BINARYTRANSFER, 1);
        curl_setopt($curl, CURLOPT_FORBID_REUSE, 0);
        curl_setopt($curl, CURLOPT_FRESH_CONNECT, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        if ($headers != null) {
            array_push($headers, "Content-Type:application/json;charset=UTF-8", "Connection: Keep-Alive");
            $header = $headers;
        } else {
            $header = array("Content-Type:application/json;charset=UTF-8", "Connection: Keep-Alive");
        }
//        if ($gzip) {
//            $data = gzencode($data, 9);
//            array_push($header,'Accept-Encoding:gzip');
//            array_push($header,'Content-Encoding:gzip');
//            curl_setopt($curl, CURLOPT_ENCODING, "gzip");
//        }
        curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);

        $curl_version = curl_version();
        if ($curl_version['version_number'] >= 462850) {
            curl_setopt($curl, CURLOPT_CONNECTTIMEOUT_MS, 30000);
            curl_setopt($curl, CURLOPT_NOSIGNAL, 1);
        }

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1); // return don't print
        curl_setopt($curl, CURLOPT_TIMEOUT, 5); //设置超时时间
        curl_setopt($curl, CURLOPT_USERAGENT, 'Mozilla/4.0 (compatible; MSIE 5.01; Windows NT 5.0)');
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1); // 302 redirect
        curl_setopt($curl, CURLOPT_MAXREDIRS, 7); //HTTp定向级别
        $result = curl_exec($curl);
        $info = curl_getinfo($curl);
        $code = $info["http_code"];
        if (config('app')['debug']) {
            var_dump($result);
        }
        if (curl_errno($curl) == 0 && $code == 200) {
            return $result;
        }
        return false;
    }

    private function buildHead() {
        $headers = array();
        if ($this->authToken != null) {
            array_push($headers, "token:" . $this->authToken);
        }
        return $headers;
    }

    private function setSingleBatchCidParams(array $cids, string $title, string $body) {
        //参数参考 https://docs.getui.com/getui/server/rest_v2/common_args/?id=doc-title-6
        $data = [];

        $data['is_async'] = true;

        foreach ($cids as $cid) {
            $data['msg_list'][] = [
                'request_id' => $this->makeOrderNo(),
                'settings' => [
                    'ttl' => 300000,//单位ms
                    'filter_notify_off' => true //过滤通知栏关闭
                ],
                'audience' => ['cid' => [$cid]],
                'push_message' => [
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'click_type' => 'startapp',
                        'category' => 'CATEGORY_MESSAGE',//CATEGORY_REMINDER
                        'channel_id' => 'Push',
                        'channel_name' => 'Push',
                        'badge_add_num' => 1,
                        'channel_level' => 4,
                    ]
                ]
            ];
        }


        return $data;

    }

    private function makeOrderNo() {

        $orderSn = intval(date('Y')) .
            strtoupper(dechex(date('m'))) . date('d') . substr(time(), -5) .
            substr(microtime(), 2, 5) . sprintf('%02d', rand(0, 99));
        return $orderSn;
    }

    private function setSingleCidParams(string $devicesModel, string $cid, string $title, string $body) {
        //参数参考 https://docs.getui.com/getui/server/rest_v2/common_args/?id=doc-title-6
        $androidContent = ['notification' => [
            'title' => $title,
            'body' => $body,
            'click_type' => 'startapp',
            'category' => 'CATEGORY_MESSAGE',//CATEGORY_REMINDER
            'channel_id' => 'Push',
            'channel_name' => 'Push',
            'badge_add_num' => 1,
            'channel_level' => 4,
        ]];
        $iosContent = ["transmission" => $body];

        $data = [
            'request_id' => $this->makeOrderNo(),
            'settings' => [
                'ttl' => 300000,//单位ms
                'filter_notify_off' => true, //过滤通知栏关闭
                "strategy"=>[
                    "default"=>1,
                    "ios"=>4,
                ]


            ],
            'audience' => ['cid' => [$cid]],
            'push_message' => [],
            'push_channel' => [
                'android' => [
                    'ups' => [
                        'notification' => [
                            "title" => $title,
                            "body" => $body,
                            "click_type" => "startapp",
                        ],
                    ],
                ],
                'ios' => [
                    'type' => 'notify',
                    'payload' => 'Ipay提醒-您有新的交易动态',
                    'aps' => [
                        'alert' => [
                            "title" => $title,
                            "body" => $body
                        ],
                        'content-available'=>0,
                    ],
//                    "auto_badge"=>"1"
                ],
            ],
        ];


        if ($devicesModel === 'ios') {
            $data['push_message'] = $iosContent;
        } else {
            $data['push_message'] = $androidContent;
        }
        return $data;
    }

    public function onConsumeFailure(Throwable $e, $package) {

    }


}