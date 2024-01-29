<?php
namespace app\queue\redis;

use app\enum\Statics;
use Webman\RedisQueue\Consumer;
use support\Log;
use support\Db;
use app\model\User;
use app\Model\OrderAdminUser;
use app\Model\CoinLogUser;
use app\Model\CoinLogAdmin;
use app\model\Admin;
use app\model\Merchant;

class SendInnerUserHellBuyPrize implements Consumer
{
    // 要消费的队列名
    public $queue = 'buy-prize';
    public static $log;

    // 连接名，对应 plugin/webman/redis-queue/redis.php 里的连接`
    public $connection = 'default';

    public function __construct()
    {
        self::$log = Log::channel('buy_prize');
        $this->orderType = Statics::orderType();
    }

    // 消费
    public function consume($data)
    {

        self::$log->debug('--I am come in-----',$data);

        $user_no = $data['user_no'];

        $_order_no = $data['order_no'];
        $prize_amount = $data['prize_amount'];
        $admin_id = $data['admin_id'];

        $untradable = $data['untradable'];
        $tradable = $data['tradable'];

        $amount = $data['amount'];
        $admin_coin = $data['admin_coin'];

        $ym = $data['ym'];

//        DB::beginTransaction();
//        try {
            $order_no = makeOrderNo();
            self::$log->debug('--I am here--1---',$order_no);
            //1.写入订单记录，财务向用户转账
            //$order = new OrderAdminUser();
            $data = [
                'type' => $this->orderType['RATE_INNER_USER_PRIZE'],
                'order_no' => $order_no,
                'amount' => $prize_amount,
                'from_id' => $admin_id,
                'to_id' => $order_no,
                'pay_res' => 2,
                'remark' => $_order_no,
            ];
            $res_1 = OrderAdminUser::insert($data);

//            $order->type = $this->orderType['RATE_INNER_USER_PRIZE'];
//            $order->order_no = $order_no;
//            $order->amount = $prize_amount;
//            $order->from_id = $admin_id;//$admin->id;
//            $order->to_id = $user_no;//$order_buy->user_no;
//            $order->pay_res = 2;
//            $order->remark = $_order_no;//$this->order_no; //用买单订单号作为备注!!!!!
            //$res_1 = $order->save();
            self::$log->debug('--I am here--2---',$order_no);

            //2.记录财务流水
            $admin_log = new CoinLogAdmin();
            $admin_log->type = $this->orderType['RATE_INNER_USER_PRIZE'];
            $admin_log->order_no = $order_no;
            $admin_log->changer = $user_no;//$order_buy->user_no;
            $admin_log->from_id = $admin_id;//$admin->id;
            $admin_log->to_id = $user_no;//$order_buy->user_no;
            $admin_log->order_num = $amount;//$order_sale->amount;
            $admin_log->before_change = $admin_coin;//$admin->coin;
            $admin_log->change_num = $prize_amount;
            $admin_log->after_change = $admin_coin - $prize_amount;//$admin->coin - $prize_amount;
            $res_2 = $admin_log->save();
            self::$log->debug('--I am here--3---',$order_no);

            //3.减少财务的币
            //$res_3 = Admin::where('id', '=', $admin->id)->decrement('coin', $prize_amount);
            $res_3 = Admin::where('id', '=', $admin_id)->decrement('coin', $prize_amount);

            //4.记录用户流水
            $user_log = new CoinLogUser();
            $user_log->type = $this->orderType['RATE_INNER_USER_PRIZE'];
            $user_log->order_no = $order_no;
            $user_log->changer = $user_no;//$order_buy->user_no;
            $user_log->from_id = $admin_id;//$admin->id;
            $user_log->to_id = $user_no;//$order_buy->user_no;
            $user_log->order_num = $amount;//$order_sale->amount;
            $user_log->before_untradable = $untradable;//$buyer->untradable;
            $user_log->before_tradable = $tradable;//$buyer->tradable;
            $user_log->change_num = $prize_amount;
            $user_log->after_untradable = $untradable + $prize_amount;//$buyer->untradable + $prize_amount;
            $user_log->after_tradable = $tradable;//$buyer->tradable;
            $res_4 = $user_log->save();
            self::$log->debug('--I am here--4---',$order_no);

            //5.增加用户的币
            //$res_5 = User::where('user_no', '=', $order_buy->user_no)->increment('untradable', $prize_amount);
            $res_5 = User::where('user_no', '=', $user_no)->increment('untradable', $prize_amount);
            self::$log->debug('--I am here--5---',$order_no);

            //6.修改原来订单的奖励发放状态和时间
            $res_6 = DB::table('order_buy_' . $ym)//$this->order_no
                ->where('order_no', '=', $_order_no)//$this->order_no
                ->update(['prize_res' => 3, 'prize_tm' => date('Y-m-d H:i:s')]);
            self::$log->debug('--I am here--6---',$order_no);

            if(!$res_1 || !$res_2 || !$res_3 || !$res_4 || !$res_5 || !$res_6) {
                //DB::rollBack();
                self::$log->error('--I am here 1-----',['msg'=>'奖励发送失败，请重试','order_no'=>$order_no]);
                //return [-1,'回款失败'];
            }
            //DB::commit();
            self::$log->debug('--I am here 2-----',['msg'=>'奖励发送成功','order_no'=>$order_no]);

            //return [1,'回款成功',['order_no'=>$order_no]];
//        } catch (\Throwable $e) {
//            DB::rollBack();
//            self::$log->debug('--I am here 3-----',['msg'=>'奖励发送失败，请重试','order_no'=>$order_no]);
//            //return [-1,'回款失败'];
//        }
    }
}