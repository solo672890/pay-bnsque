<?php
namespace app\queue\redis;

use app\enum\Statics;
use support\Redis;
use Webman\RedisQueue\Consumer;
use support\Log;
use support\Db;
use app\model\User;
use app\Model\OrderUserMerchant;
use app\Model\CoinLogUser;
use app\Model\CoinLogMerchant;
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
        if(!Redis::hGet($this->consume_order,"pay_back:".$_order_no)){
//            DB::beginTransaction();
//            try {
                $order_no = makeOrderNo();
                self::$log->debug('--I am here--1---',$data);

                //1.写入订单记录
                //$order = new OrderUserMerchant();
//                $order->type = $this->orderType['MERCHANT_TO_USER'];
//                $order->order_no = $order_no;
//                $order->total_amount = $amount;//$order_info->amount;
//                $order->amount = $amount;//$order_info->amount;
//                $order->rate = 0;
//                $order->fee = 0;
//                $order->bc_account = '00000000000';
//                $order->from_id = $to_id;//$order_info->to_id;
//                $order->to_id  = $from_id;//$order_info->from_id;
//                $order->notify_res = 0;
//                $order->payback_res = 0;
//                $order->source_order_no = $_order_no;//$this->order_no; //??????????????
//                $res_1 = $order->save();
                $created_at = date("Y-m-d H:i:s");

                $type = $this->orderType['RATE_INNER_USER_PRIZE'];
                $sql1 = "insert into order_user_merchant_$ym set type=$type,order_no='$order_no',total_amount = $amount,amount = $amount,
                     rate = 0,fee = 0,bc_account = '00000000000',from_id = $to_id,to_id  = $from_id,notify_res = 0,source_order_no = '$_order_no',
                     payback_res = 0,created_at='$created_at',updated_at='$created_at'";
                $data['sql'] = $sql1;
                self::$log->debug('--I am here--2---',$data);
                $res_1 = Db::insert($sql1);


                //2.写入玩家流水变化记录
//                $user_log = new CoinLogUser();
//                $user_log->type = $this->orderType['MERCHANT_TO_USER'];
//                $user_log->order_no = $order_no;
//                $user_log->changer = $user_no;//$user->user_no;
//                $user_log->from_id = $to_id;//$order_info->to_id;
//                $user_log->to_id = $from_id;//$order_info->from_id;
//                $user_log->order_num = $amount;//$order_info->amount;
//                $user_log->before_untradable = $untradable;//$user->untradable;
//                $user_log->before_tradable = $tradable;//$user->tradable;
//                $user_log->change_num = $amount;//$order_info->amount;
//                $user_log->after_untradable = $untradable;//$user->untradable;
//                $user_log->after_tradable = $tradable + $amount;//$user->tradable + $order_info->amount;
//                $res_2 = $user_log->save();

                $after_tradable = $tradable + $amount;
                $sql2 = "insert into coin_log_user_$ym set type=$type,order_no='$order_no',changer=$user_no,from_id=$to_id,to_id = $from_id,
                   order_num = $amount,before_untradable = $untradable,before_tradable = $tradable,change_num = $amount,after_untradable = $untradable,
                   after_tradable=$after_tradable,created_at='$created_at',updated_at='$created_at'";
                $data['sql'] = $sql2;
                $res_2 = Db::insert($sql2);
                self::$log->debug('--I am here--3---',$data);

                //3.修改玩家的币数量
                //$res_3 = User::where('user_no','=',$user->user_no)->increment('tradable',$order_info->amount);
                //$res_3 = User::where('user_no','=',$user_no)->increment('tradable',$amount);
                $sql3 = "update user set tradable=tradable-$amount where user_no=$user_no";
                $data['sql'] = $sql3;
                $res_3 = Db::update($sql3);

                //4.写入商户流水变化记录
                //$merchant_log = new CoinLogMerchant();
//                $merchant_log->type = $this->orderType['MERCHANT_TO_USER'];
//                $merchant_log->order_no = $order_no;
//                $merchant_log->changer = $to_id;//$order_info->to_id;
//                $merchant_log->from_id = $to_id;//$order_info->to_id;
//                $merchant_log->to_id = $from_id;//$order_info->from_id;
//                $merchant_log->order_num = $amount;//$order_info->amount;
//                $merchant_log->before_change = $coin;//$merchant->coin;
//                $merchant_log->change_num = $amount;//$order_info->amount;
//                $merchant_log->after_change = $coin - $amount;//$merchant->coin - $order_info->amount;
//                $res_4 = $merchant_log->save();

                $after_change = $coin - $amount;
                $sql4 = "insert into coin_log_merchant_$ym set type=$type,order_no='$order_no',changer=$to_id,from_id=$to_id,to_id = $from_id,
                   order_num = $amount,before_change=$coin,change_num=$amount,after_change=$after_change,created_at='$created_at',updated_at='$created_at'";
                $data['sql'] = $sql4;
                $res_4 = Db::insert($sql4);
                self::$log->debug('--I am here--4---',$data);

                //5.修改商户的币数量
                //$res_5 = Merchant::where('id','=',$to_id)->decrement('coin',$amount);
                $sql5 = "update merchant set coin=coin-$amount where id=$to_id";
                $res_5= Db::update($sql5);
                self::$log->debug('--I am here--5---',$data);

                //6.修改原订单状态
                $res_6 = DB::table("order_user_merchant_{$ym}")
                    ->where('type','=',$this->orderType['USER_TO_MERCHANT'])
                    ->where('order_no','=',$_order_no) //???????????????
                    ->update(['payback_res' => 3,'payback_tm' => date('Y-m-d H:i:s',time())]);

                if(!$res_1 || !$res_2 || !$res_3 || !$res_4 || !$res_5 || !$res_6) {
//                    DB::rollBack();
                    Redis::hSet($this->consume_order,"pay_back:".$_order_no,0);
                    self::$log->error('--I am here 1-----',['msg'=>'回款失败','order_no'=>$order_no]);
                    //return [-1,'回款失败'];
                }else{
                    Redis::hSet($this->consume_order,"pay_back:".$_order_no,1);
                    self::$log->debug('--I am here 2-----',['msg'=>'回款成功','order_no'=>$order_no]);
                }
                DB::commit();
                //return [1,'回款成功',['order_no'=>$order_no]];
//            } catch (\Throwable $e) {
//                DB::rollBack();
                Redis::hSet($this->consume_order,"pay_back:".$_order_no,0);
                self::$log->debug('--I am here 3-----',['msg'=>'回款失败','order_no'=>$order_no]);
                //return [-1,'回款失败'];
//            }
        }
    }
}