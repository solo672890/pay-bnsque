<?php
namespace app\queue\redis;

use app\enum\Errs;
use Webman\RedisQueue\Consumer;
use support\Log;
use support\Db;
use app\Model\UserBlack;
use support\Redis;

class SuccessOne implements Consumer
{
    // 要消费的队列名
    public $queue = 'black-intercept';
    public static $log;

    // 连接名，对应 plugin/webman/redis-queue/redis.php 里的连接`
    public $connection = 'default';

    public function __construct()
    {
        self::$log = Log::channel('black_intercept');
    }

    // 消费
    public function consume($data)
    {

        self::$log->debug('--I am come in--玩家取消购买成功，开始做黑名单处理---',$data);

        $user_no = $data['user_no'];
        $rule_times_1 = $data['rule_times_1'];
        $ban_time_1 = $data['ban_time_1'];
        $ban_time_2 = $data['ban_time_2'];

        $key_unpay_times = 'unpay_times_' . date('Ymd',time()) . '_' . $user_no;
        $key_punish_times = 'punish_times_' . date('Ymd',time()) . '_' . $user_no;
        if(!Redis::exists($key_unpay_times) && !Redis::exists($key_punish_times)) {
            Redis::setex($key_unpay_times,86400,1);
            Redis::setex($key_punish_times,86400,0);
            return;
        }

        if(Redis::get($key_unpay_times)) {
            $unpay_times = Redis::get($key_unpay_times);
            Redis::set($key_unpay_times, $unpay_times + 1);
        }

        //第一次被封禁
        if(Redis::get($key_unpay_times) == $rule_times_1) {
            Redis::setex($key_punish_times,$ban_time_1,1);
        }

        if(Redis::exists($key_unpay_times) || !Redis::exists($key_punish_times)) {
            //第一次被封禁后，解锁封禁了再进来
            if(Redis::get($key_unpay_times) == 4) {
                Redis::setex($key_punish_times,$ban_time_2,2);
            }

            //第二次被封禁后，解锁封禁了再进来
            if(Redis::get($key_unpay_times) == 5) {
                Db::table("user_black_list")->insert([
                    'user_no' => $user_no,
                    'reason_type' => 1,
                ]);

                Redis::expire($key_unpay_times,1);
                //Redis::expire($key_punish_times,1);
            }
        }
    }
}