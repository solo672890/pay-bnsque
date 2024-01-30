<?php

namespace app\controller;
use support\Log;
use support\Db;
use app\model\User;
use app\model\Merchant;
use support\Request;
use Webman\RedisQueue\Redis;
use Webman\RedisQueue\Client;
use app\enum\Statics;

class InnerUserPayBackController
{
    public $queue = 'pay-back';

    public static $log;
    public $orderType;

    public function __construct(){
        self::$log = Log::channel();
        $this->orderType = Statics::orderType();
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
        $order_no = $request->post('order_no');
        $ym = substr($order_no,0,6);

        $order_info = DB::table("order_user_merchant_{$ym}")
            ->where('type','=',$this->orderType['USER_TO_MERCHANT'])
            ->where('order_no','=',$order_no)
            ->first();
        self::$log->debug("===I'm here====",[]);
        $return = [1,'投递成功'];
        if(!$order_info)
            $return = [-1,'订单没有找到'];

        if(!$order_info->payback_res)
            $return = [-1,'订单不需要回款'];

        if($order_info->payback_res == 3)
            $return = [-1,'订单回款已经处理'];

        $merchant = Merchant::find($order_info->to_id);
        if($merchant->coin < $order_info->amount)
            $return = [-1,'商户余额不够'];
        self::$log->debug("===I'm here==2==",$return);

        $user = User::where('user_no','=',$order_info->from_id)->first(['user_no','untradable','tradable']);

        if(!$user)
            $return = [-1,'用户不存在'];

        self::$log->debug("===I'm here==3==",$return);
        $data = [
            'merchant' => $merchant,
            'amount' => $order_info->amount,
            'to_id' => $order_info->to_id,
            'from_id' =>$order_info->from_id,
            'coin' => $merchant->coin,
            'order_no' => $order_no,

            'user_no' => $user->user_no,
            'untradable' => $user->untradable,
            'tradable' => $user->tradable
        ];
        $data['ym'] = $ym;
        self::$log->debug("===I'm here==4==",$data);

        //$data = ['to' => 'tom@gmail.com', 'content' => 'hello'];
        // 投递消息
        Redis::send($this->queue, $data);

        // 投递延迟消息，消息会在60秒后处理
        //Redis::send($this->queue, $data, 60);//投递成功Redis::send() 返回true，否则返回false或者抛出异常。
        return json(['code' => 0, 'msg' => $return]);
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
