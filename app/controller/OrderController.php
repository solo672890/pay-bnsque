<?php

namespace app\controller;

use app\enum\Errs;
use support\Log;
use support\Request;
use Webman\RedisQueue\Redis;
use Webman\RedisQueue\Client;
use app\enum\Statics;

class OrderController
{
    public $queueOne = 'order-callback-one';
    public $queueTwo = 'order-callback-two';
    public static $log;
    public $delayTime = 15;

    public function __construct(){
        self::$log = Log::channel();
    }

//    /*执行不成功 === 用户信息放入队列中*/
//    public function userQueue($data){
//        // 投递消息
//        Redis::send($this->queue, $data);
//        // 投递延迟消息，消息会在60秒后处理
//        Redis::send($this->queue, $data, 60);
//    }
    //同步处理
    public function synQueue(Request $request)
    {
        // 队列名
        //$queue = 'order-callback';
        // 数据，可以直接传数组，无需序列化
        $order = $request->post('order_no');
        $type = $request->post('type');
        $data = [
            'order' => $order,
            'type' => $type
        ];
        if(!$order){
            $msg = Errs::getErrorJson(Errs::VAR_ERROR);
            self::$log->error($msg,$data);
            return $msg;
        }
        //延时时间配置
        $this->delayTime = $type==19 ? Statics::PAY_DLAY_TIME : Statics::WITHDRAW_DLAY_TIME;

        //$data = ['to' => 'tom@gmail.com', 'content' => 'hello'];
        // 投递消息
        $return = Redis::send($this->queueOne, $data,$this->delayTime);

        // 投递延迟消息，消息会在60秒后处理
        Client::send($this->queueTwo, $data, $this->delayTime);//没有返回值，它属于异步推送，它不保证消息%100送达redis。
        if(!$return){
            $msg = Errs::getErrorJson(Errs::VAR_ERROR);
            self::$log->error($msg,$data);
            return $msg;
        }
        // 投递延迟消息，消息会在60秒后处理
        //Redis::send($this->queue, $data, 60);//投递成功Redis::send() 返回true，否则返回false或者抛出异常。
        return json(['code' => 0, 'msg' => '数据投递成功']);
    }

    //异步处理
    public function asynQueue(Request $request)
    {
        // 队列名
        //$queue = 'order-callback';
        // 数据，可以直接传数组，无需序列化
        $data = ['to' => 'tom@gmail.com', 'content' => 'hello'];
        // 投递消息
        Client::send($this->queue, $data);//没有返回值，它属于异步推送，它不保证消息%100送达redis。
        // 投递延迟消息，消息会在60秒后处理
        Client::send($this->queue, $data, 60);//没有返回值，它属于异步推送，它不保证消息%100送达redis。

        //return response('redis queue test');
    }
}
