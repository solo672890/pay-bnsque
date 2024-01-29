<?php
namespace app\enum;

class Errs
{
    #系统错误 对一些不知道的错误没有来得及定义 全部使用SYS_ERROR 然后传入msg
    const VAR_ERROR = -1000;
    const PUSH_ERROR = -1001;



    const ORDER_ERROR = -2000;
    const ORDER_EMPTY_ERROR = -2001;
    const ORDER_ONPAY_ERROR = -2002;
    const ORDER_DEAL_ERROR = -2003;
    //
    # 没有找到token


    public static function getErrorMessage($errorCode)
    {
        switch ($errorCode) {
            case self::VAR_ERROR:
                return "必传参数不能为空";
            case self::ORDER_ERROR:
                return "订单号不能够为空";
            case self::ORDER_EMPTY_ERROR:
                return "订单号未找到";
            case self::ORDER_ONPAY_ERROR:
                return "订单号未支付";
            case self::PUSH_ERROR:
                return "数据投递失败";
            case self::ORDER_DEAL_ERROR:
                return "订单已处理";


            // 添加更多错误消息...
            default:
                return "未知错误";
        }
    }
    
    public static function getErrorJson($errorCode){
        return json(['code' => $errorCode, 'msg' => self::getErrorMessage($errorCode), 'data' => []]);
    }
    
//    public static function getSysErrorJson($msg){
//        return json(['code' => self::SYS_ERROR, 'msg' => $msg, 'data' => []]);
//    }
//
//    public static function getErrorJsonCode($errorCode){
//        return json(['code' => $errorCode, 'msg' =>"", 'data' => []]);
//    }
    
}

