<?php

namespace app\controller;
//use support\Log;
use support\Db;
use app\model\User;
use app\model\Admin;
use app\model\Merchant;
use support\Request;
use Webman\RedisQueue\Redis;
use Webman\RedisQueue\Client;
use app\enum\Statics;

class SendInnerUserHellBuyPrizeController
{
    public $queue = 'buy-prize';

    public static $log;
    public $orderType;

    private $defintionKey='sjsnsdhwldisdsddd';
    private $defintionVal='sjsnsdhwldisdsjsw';

    public function __construct(){
        //self::$log = Log::channel();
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
        if($request->post($this->defintionKey,'') !== $this->defintionVal){
            return json(['code' => 0, 'msg' => '请求的随机key不对']);
        }

        $order_no = $request->post('order_no');
        $ym = substr($order_no,0,6);

        $order_info = DB::table("order_buy_{$ym}")
            ->where('order_no','=',$order_no)
            ->first(['user_no','order_no_sale','prize_rate','prize_res']);
        $return = [1,'投递成功'];
        if(!$order_info)
            return [-1,'订单没有找到'];

        if(!$order_info->prize_res)
            return [-1,'订单不需要发送奖励'];

        if($order_info->prize_res == 3)
            return [-1,'订单奖励已发送'];

        if($order_info->prize_res == 1 || $order_info->prize_res == 2) {
            $order_sale = DB::table('order_sale_' . substr($order_info->order_no_sale, 0, 6))
                ->where('order_no_buy','=',$order_no)
                ->first(['amount']);
            $prize_amount = sprintf("%.2f",$order_sale->amount * $order_info->prize_rate);

            $admin = Admin::where('role_id', '=', 3)->first(['id', 'coin']);
            if ($admin->coin < $prize_amount)
                return  [-1, '财务余额不够，不能发放奖励'];

            $buyer = User::where('user_no', '=', $order_info->user_no)->first(['untradable', 'tradable']);

            $data = [
                'prize_amount' => $prize_amount,
                'admin_id' => $admin->id,
                'admin_coin' => $admin->coin,
                'user_no' => $order_info->user_no,
                'order_no' => $order_no,
                'amount' => $order_sale->amount,
                'untradable' => $buyer->untradable,
                'tradable' => $buyer->tradable,
            ];
            $data['ym'] = $ym;
            Redis::send($this->queue, $data);
        }
        //$data = ['to' => 'tom@gmail.com', 'content' => 'hello'];
        // 投递消息

        // 投递延迟消息，消息会在60秒后处理
        //Redis::send($this->queue, $data, 60);//投递成功Redis::send() 返回true，否则返回false或者抛出异常。
        return json(['code' => 0, 'msg' => $return]);
    }


    public function test(){
        $data = [
            'prize_amount' => 2.10,
            'admin_id' => 3,
            'admin_coin' => 480258.12,
            'user_no' => '1000002',
            'order_no' => '20240130034004975592',
            'amount' => 210,
            'untradable' => 3756,
            'tradable' => 98500,
        ];
        $data['ym'] = "202401";
        Redis::send($this->queue, $data);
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
