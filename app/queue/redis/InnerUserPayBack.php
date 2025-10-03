<?php
namespace app\queue\redis;

use app\enum\Statics;
use support\Redis;
use Webman\RedisQueue\Consumer;
use support\Log;
use support\Db;
use app\model\User;
use app\model\OrderUserMerchant;
use app\model\CoinLogUser;
use app\model\CoinLogMerchant;
use app\model\Merchant;

class InnerUserPayBack implements Consumer
{
    // 要消费的队列名
    public $queue = 'pay-back';
    public static $log;

    // 连接名，对应 plugin/webman/redis-queue/redis.php 里的连接`
    public $connection = 'default';
    public $consume_order = "ORDER_SUCCES";
    public $orderType;

    protected $redis_exp_time = 1296000;//15天

    public function __construct()
    {
        self::$log = Log::channel('pay_back');
        $this->orderType = Statics::orderType();
    }

    // 消费
    public function consume($data)
    {
        self::$log->debug('--I am come in-----',$data);

        $amount = $data['amount'];
        $to_id = $data['to_id'];
        $from_id = $data['from_id'];
        $_order_no = $data['order_no'];
        $user_no = $data['user_no'];
        $untradable = $data['untradable'];
        $tradable = $data['tradable'];
        $coin = $data['coin'];

        $ym = $data['ym'];
        //if(!Redis::hGet($this->consume_order,"pay_back:".$_order_no)){
            DB::beginTransaction();
            try {
                $order_no = makeOrderNo();


                $order = new OrderUserMerchant();
                $order->type = $this->orderType['MERCHANT_TO_USER'];
                $order->order_no = $order_no;
                $order->total_amount = $amount;
                $order->amount = $amount;
                $order->rate = 0;
                $order->fee = 0;
                $order->bc_account = '00000000000';
                $order->from_id = $to_id;
                $order->to_id = $from_id;
                $order->notify_res = 0;
                $order->payback_res = 0;
                $order->source_order_no = $_order_no;
                $res_1 = $order->save();



                $user_log = new CoinLogUser();
                $user_log->type = $this->orderType['MERCHANT_TO_USER'];
                $user_log->order_no = $order_no;
                $user_log->changer = $user_no;
                $user_log->from_id = $to_id;
                $user_log->to_id = $from_id;
                $user_log->order_num = $amount;
                $user_log->before_untradable = $untradable;
                $user_log->before_tradable = $tradable;
                $user_log->change_num = $amount;
                $user_log->after_untradable = $untradable;
                $user_log->after_tradable = $tradable + $amount;
                $res_2 = $user_log->save();


                $merchant_log = new CoinLogMerchant();
                $merchant_log->type = $this->orderType['MERCHANT_TO_USER'];
                $merchant_log->order_no = $order_no;
                $merchant_log->changer = $to_id;
                $merchant_log->from_id = $to_id;
                $merchant_log->to_id = $from_id;
                $merchant_log->order_num = $amount;
                $merchant_log->before_change = $coin;
                $merchant_log->change_num = $amount;
                $merchant_log->after_change = $coin - $amount;
                $res_4 = $merchant_log->save();




                //6.修改原订单状态
                $res_6 = DB::table("order_user_merchant_{$ym}")
                    ->where('type','=',$this->orderType['USER_TO_MERCHANT'])
                    ->where('order_no','=',$_order_no) //???????????????
                    ->update(['payback_res' => 3,'payback_tm' => date('Y-m-d H:i:s',time())]);

                //if(!$res_1 || !$res_2 || !$res_3 || !$res_4 || !$res_5 || !$res_6) {
                if(!$res_1 || !$res_2 || !$res_4 || !$res_6) {
                    DB::rollBack();
                    //Redis::hSet($this->consume_order,"pay_back:".$_order_no,0);
                    //Redis::expire('pay_back:'.$_order_no,$this->redis_exp_time);//设置过期时间
                    self::$log->error('--I am here 1-----',['msg'=>'回款失败','order_no'=>$order_no]);


                    //return [-1,'回款失败'];
                }else{
                    DB::commit();
                    //return [1,'回款成功',['order_no'=>$order_no]];

                    //Redis::hSet($this->consume_order,"pay_back:".$_order_no,1);
                    //Redis::expire('pay_back:'.$_order_no,$this->redis_exp_time);//设置过期时间

                    self::$log->debug('--I am here 2-----',['msg'=>'回款成功','order_no'=>$order_no]);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                self::$log->debug('--I am here 3-----',['msg'=>'回款失败','order_no'=>$order_no,'error_message'=>$e->getMessage()]);
                throw new \Exception('回款失败');
                //Redis::hSet($this->consume_order,"pay_back:".$_order_no,0);
                //Redis::expire('pay_back:'.$_order_no,$this->redis_exp_time);//设置过期时间
                //self::$log->debug('--I am here 3-----',['msg'=>'回款失败','order_no'=>$order_no]);
                //return [-1,'回款失败'];
            }
        }
//    }

}