<?php
namespace app\queue\redis;

use app\enum\Statics;
use Webman\RedisQueue\Consumer;
use support\Log;
use support\Db;
use support\Redis;
use App\model\OrderAdminUser;
use app\model\CoinLogUser;
use app\model\CoinLogAdmin;
use app\model\Admin;
use app\model\User;

class SendInnerUserHellBuyPrize implements Consumer
{
    // 要消费的队列名
    public $queue = 'buy-prize';
    public static $log;

    // 连接名，对应 plugin/webman/redis-queue/redis.php 里的连接
    public $connection = 'default';

    public $orderType;
    public $consume_order = "ORDER_SUCCES";

    protected $redis_exp_time = 1296000;//15天

    public function __construct()
    {
        self::$log = Log::channel('buy_prize');
        $this->orderType = Statics::orderType();
    }

    // 消费
    public function consume($data)
    {

        $user_no = $data['user_no'];
        $_order_no = $data['order_no'];
        $prize_amount = $data['prize_amount'];
        $admin_id = $data['admin_id'];
        $untradable = $data['untradable'];
        $tradable = $data['tradable'];
        $amount = $data['amount'];
        $admin_coin = $data['admin_coin'];

        $ym = $data['ym'];
        //if(!Redis::hGet($this->consume_order,"buy_prize:".$_order_no)){
            DB::beginTransaction();
            try {
                $order_no = makeOrderNo();

                //1.写入订单记录，财务向用户转账
                /*
                $created_at = date("Y-m-d H:i:s");
                $type = $this->orderType['RATE_INNER_USER_PRIZE'];
                $sql1 = "insert into order_admin_user_$ym set type=$type,order_no='$order_no',amount=$prize_amount,from_id=$admin_id,
                   to_id=$user_no,pay_res=2,remark='$_order_no',created_at='$created_at',updated_at='$created_at'";
                $res_1 = Db::insert($sql1);
                self::$log->debug('--I am here--2---',[]);
                */
                $order = new OrderAdminUser();
                $order->type = $this->orderType['RATE_INNER_USER_PRIZE'];
                $order->order_no = $order_no;
                $order->amount = $prize_amount;
                $order->from_id = $admin_id;
                $order->to_id = $user_no;
                $order->pay_res = 2;
                $order->remark = $_order_no; //用买单订单号作为备注!!!!!
                $res_1 = $order->save();


                //2.记录财务流水
                /*
                $after_change = $admin_coin - $prize_amount;
                $sql2 = "insert into coin_log_admin_$ym set type=$type,order_no='$order_no',changer=$user_no,from_id=$admin_id,to_id = $user_no,
                   order_num = $amount,before_change = $admin_coin,change_num = $prize_amount,after_change=$after_change,created_at='$created_at',updated_at='$created_at'";
                $res_2 = Db::insert($sql2);
                self::$log->debug('--I am here--3---',[]);
                */
                $admin_log = new CoinLogAdmin();
                $admin_log->type = $this->orderType['RATE_INNER_USER_PRIZE'];
                $admin_log->order_no = $order_no;
                $admin_log->changer = $user_no;
                $admin_log->from_id = $admin_id;
                $admin_log->to_id = $user_no;
                $admin_log->order_num = $amount;
                $admin_log->before_change = $admin_coin;
                $admin_log->change_num = $prize_amount;
                $admin_log->after_change = $admin_coin - $prize_amount;
                $res_2 = $admin_log->save();


                //3.减少财务的币
                /*
                $sql3 = "update admin set coin=coin-$prize_amount where id=$admin_id";
                $res_3 = Db::update($sql3);
                */
                $res_3 = Admin::where('id', '=', $admin_id)->decrement('coin', $prize_amount);

                //4.记录用户流水
                /*
                $after_untradable = $untradable + $prize_amount;
                $sql4 = "insert into coin_log_user_$ym set type=$type,order_no='$order_no',changer=$user_no,from_id=$admin_id,to_id = $user_no,
                   order_num = $amount,before_untradable=$untradable,before_tradable=$tradable,change_num=$prize_amount,after_untradable=$after_untradable,
                    after_tradable = $tradable,created_at='$created_at',updated_at='$created_at'";
                $res_4 = Db::insert($sql4);
                self::$log->debug('--I am here--4---',[]);
                */
                $user_log = new CoinLogUser();
                $user_log->type = $this->orderType['RATE_INNER_USER_PRIZE'];
                $user_log->order_no = $order_no;
                $user_log->changer = $user_no;
                $user_log->from_id = $admin_id;
                $user_log->to_id = $user_no;
                $user_log->order_num = $amount;
                $user_log->before_untradable = $untradable;
                $user_log->before_tradable = $tradable;
                $user_log->change_num = $prize_amount;
                $user_log->after_untradable = $untradable + $prize_amount;
                $user_log->after_tradable = $tradable;
                $res_4 = $user_log->save();

                //5.增加用户的币
                /*
                $sql5 = "update user set untradable=untradable-$prize_amount where user_no=$user_no";
                $res_5= Db::update($sql5);
                self::$log->debug('--I am here--5---',[]);
                */
                $res_5 = User::where('user_no', '=', $user_no)->increment('untradable', $prize_amount);

                //6.修改原来订单的奖励发放状态和时间
                $res_6 = DB::table('order_buy_' . $ym)//$this->order_no
                ->where('order_no', '=', $_order_no)//$this->order_no
                ->update(['prize_res' => 3, 'prize_tm' => date('Y-m-d H:i:s')]);

                if(!$res_1 || !$res_2 || !$res_3 || !$res_4 || !$res_5 || !$res_6) {
                    DB::rollBack();

                    //Redis::hSet($this->consume_order,"buy_prize:".$_order_no,0);
                    //Redis::expire('buy_prize:'.$_order_no,$this->redis_exp_time);//设置过期时间
                    self::$log->error('--I am here 1-----',['msg'=>'奖励发送失败，请重试',[
                        'res_1'=>$res_1,'res_2'=>$res_2,'res_3'=>$res_3,'res_4'=>$res_4,'res_5'=>$res_5,'res_6'=>$res_6
                    ]]);
                    //return [-1,'回款失败'];
                }else{
                    DB::commit();
                    //return [1,'回款成功',['order_no'=>$order_no]];

                    //Redis::hSet($this->consume_order,$_order_no,1);
                    //Redis::hSet($this->consume_order,'buy_prize:'.$_order_no,1);
                    //Redis::expire('buy_prize:'.$_order_no,$this->redis_exp_time);//设置过期时间
                    self::$log->debug('--I am here 2-----',['msg'=>'奖励发送成功','order_no'=>$order_no]);
                }

            } catch (\Throwable $e) {
                DB::rollBack();
                self::$log->debug('--I am here 3-----',['msg'=>'奖励发送失败，请重试',[
                    'order_no'=>$order_no,
                    'error_message'=>$e->getMessage(),
                    'error_line'=>$e->getLine()
                ]]);
                throw new \Exception('奖励发送失败');

                //Redis::hSet($this->consume_order,"buy_prize:".$_order_no,0);
                //Redis::expire('buy_prize:'.$_order_no,$this->redis_exp_time);//设置过期时间
                //self::$log->debug('--I am here 3-----',['msg'=>'奖励发送失败，请重试','order_no'=>$order_no]); //?????????????????????
                //return [-1,'回款失败'];
            }
        }
    //}

}