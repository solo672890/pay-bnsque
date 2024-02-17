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

    private $defintionKey='sdjksdsskdnsdhmkl';
    private $defintionVal='sdjksdsskdnsdjhqw';

    public function __construct(){
        self::$log = Log::channel();
        $this->orderType = Statics::orderType();
    }

    //同步处理
    public function synQueue(Request $request)
    {
        if($request->post($this->defintionKey,'') !== $this->defintionVal){
            return json(['code' => 0, 'msg' => '请求的随机key不对']);
        }

        $order_no = $request->post('order_no');
        $ym = substr($order_no,0,6);

        if(envs('env','')==='test'){
            $ym='202402';
        }

        $order_info = DB::table("order_user_merchant_{$ym}")
            ->where('type','=',$this->orderType['USER_TO_MERCHANT'])
            ->where('order_no','=',$order_no)
            ->first();

        self::$log->debug("===I'm here====",[]);

        if(!$order_info){
            return json(['code' => -1, 'msg' => '订单没有找到']);
        }

        if(!$order_info->payback_res){
            return json(['code' => -1, 'msg' => '订单不需要回款']);
        }

        if($order_info->payback_res == 3){
            return json(['code' => -1, 'msg' => '订单回款已经处理']);
        }

        DB::beginTransaction();
        try {
            $merchant = Merchant::find($order_info->to_id);
            if($merchant->coin < $order_info->amount){
                return json(['code' => -1, 'msg' => '商户余额不够']);
            } else {
                $res_1 = Merchant::where('id','=',$order_info->to_id)->decrement('coin',$order_info->amount);
            }

            $user = User::where('user_no','=',$order_info->from_id)->first(['user_no','untradable','tradable']);
            if(!$user){
                return json(['code' => -1, 'msg' => '用户不存在']);
            } else {
                $res_2 = User::where('user_no','=',$order_info->from_id)->increment('tradable',$order_info->amount);
            }

            if(!$res_1 || !$res_2) {
                DB::rollBack();
                return json([-1,'用户或者商户修改币的数量失败']);
            }else{
                DB::commit();

                $data = [
                    'merchant' => $merchant,
                    'amount' => $order_info->amount,
                    'to_id' => $order_info->to_id,
                    'from_id' =>$order_info->from_id,
                    'coin' => $merchant->coin,
                    'order_no' => $order_no,
                    'user_no' => $order_info->from_id,
                    'untradable' => $user->untradable,
                    'tradable' => $user->tradable
                ];
                $data['ym'] = $ym;
                Redis::send($this->queue, $data);
                return json(['code' => 0, 'msg' => '投递成功']);
            }
        }catch (\Exception $exception){
            DB::rollBack();
            var_dump($exception->getMessage());
        }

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
