<?php
namespace app\enum;

class Statics
{
    #系统错误 对一些不知道的错误没有来得及定义 全部使用SYS_ERROR 然后传入msg
    const VAR_ERROR = -1000;
    const PAY_DLAY_TIME = 15;//这是充值延时
    const WITHDRAW_DLAY_TIME = 15;//提现延时
    # 没有找到token

    public static function getErrorMessage($errorCode)
    {
        switch ($errorCode) {
            case self::VAR_ERROR:
                return "必传参数不能为空";
//            case self::PAGE_SIZE_EMPTY:
//                return "page_size不能够为空";

            // 添加更多错误消息...
            default:
                return "未知错误";
        }
    }
    
    public static function getErrorJson($errorCode){
        return json(['code' => $errorCode, 'msg' => self::getErrorMessage($errorCode), 'data' => []]);
    }

    public static function curlPost($url,$data,$headers=[]) {
        $ch = curl_init();
        curl_setopt($ch,CURLOPT_URL,$url);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        if(!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_HEADER, true);
        }
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response=curl_exec($ch);
        curl_close($ch);
        return $response;
    }

    public static function makeMD5Sign($sign_str,$key) {
        return md5($sign_str . "&key=" . $key);
    }

    public static function makeSignPar($params)
    {
        $signPars = "";
        ksort($params);
        foreach ($params as $k => $v) {
            if ("sign" != $k && $v != '') {
                $signPars .= $k . "=" . $v . "&";
            }

            return substr($signPars, 0, -1);
        }
    }

    public static function orderType()
    {
        return [
            'MARKET_HELL_BUY' => 1,      //交易大厅买
            'MARKET_HELL_SALE' => 2,     //交易大厅卖
            'ADMIN_TO_MERCHANT' => 3,    //财务给商户转账
            'QUICK_BUY'  => 4,           //快速交易买 ->用户向财务买 ->财务给普通玩家/内部账号转账(由用户主动发起申请)
            //'QUICK_SALE' => 5,         //快速快速卖
            'USER_TO_MERCHANT' => 5,     //用户给商户转账
            'MERCHANT_TO_USER' => 6,     //商户给用户转账
            'ADMIN_TO_USER' => 7,        //财务给玩家转账(只能是内部账号)
            //'SUPPLY_SALE' => 8,          //后台运营卖单
            //'SUPPLY_BUY' => 9,           //后台运营买单
            'CANCEL' => 10,              //取消交易 - 交易大厅卖单！！！！
            'ADMIN_APPLY' => 11,         //财务向老板申请加币

            'MERCHANT_TO_ADMIN' => 12,          //商户向财务转账
            'RATE_USER_TO_MERCHANT' => 13,      //手续费-用户向商户转账
            'RATE_MERCHANT_TO_USER' => 14,      //手obama
            //续费-商户向用户转账
            'RATE_MERCHANT_TO_ADMIN' => 15,     //手续费-商户向财务转账
            'MERCHANT_TO_MERCHANT' => 16,       //商户向商户转账
            'RATE_MERCHANT_TO_MERCHANT' => 17,  //手续费-商户向商户转账
            'RATE_INNER_USER_PRIZE' => 18,      //搬砖奖励(交易大厅买单成功)

            'USER_TO_MERCHANT_GAME' => 19,  //从游戏中发起充值订单 -> 用户转商户
            'MERCHANT_TO_USER_GAME' => 20,  //从游戏中发起下发订单 -> 商户转用户

            'SYS_CHANGE_USER' => 21,        //系统给用户加减币

            'RATE_ADMIN_TO_MERCHANT' => 22,     //手续费-财务向商户转账
            'RATE_USER_TO_MERCHANT_GAME' => 23,     //手续费-从游戏中发起充值订单
            'RATE_MERCHANT_TO_USER_GAME' => 24,     //手续费-从游戏中发起下发订单
        ];
    }
    
//    public static function getSysErrorJson($msg){
//        return json(['code' => self::SYS_ERROR, 'msg' => $msg, 'data' => []]);
//    }
//
//    public static function getErrorJsonCode($errorCode){
//        return json(['code' => $errorCode, 'msg' =>"", 'data' => []]);
//    }


    
}

