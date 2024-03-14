<?php


namespace app\controller;


use app\enum\Statics;
use support\Log;
use support\Request;
use Webman\RedisQueue\Redis;

class GeTuiPushController {
    public static $log;
    public $queue = 'getui-push';
    public $orderType;

    private $defintionKey = 'kdfgoo2akb0jt2ld1';
    private $defintionVal = 'kdfgoo2akb0jtusyw';

    public function __construct() {

    }

    //批量推
    public function pushBatchCids(Request $request) {
        if ($request->post($this->defintionKey, '') !== $this->defintionVal) {
            return json(['code' => 0, 'msg' => '请求的随机key不对']);
        }
        $cidsArr=json_decode($request->post('cids',[]),true);
        if(empty($cidsArr)){
            return false;
        }
        $data=[
            'cids'=>$cidsArr,
            'title'=>$request->post('title'),
            'body'=>$request->post('body'),
            'devices'=>$request->post('devices')
        ];

        Redis::send($this->queue, $data);

    }


    //单推
    public function pushCid(Request $request) {

        if ($request->post($this->defintionKey, '') !== $this->defintionVal) {
            return json(['code' => 0, 'msg' => '请求的随机key不对']);
        }

        $cid=$request->post('cids','');
        if(empty($cid)){
            return false;
        }
        $data=[
            'cids'=>$cid,
            'title'=>$request->post('title'),
            'body'=>$request->post('body'),
            'devices'=>$request->post('devices')
        ];

        Redis::send($this->queue, $data);

    }


}