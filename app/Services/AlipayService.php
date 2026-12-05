<?php
namespace App\Services;

use App\Core\DB;
use function App\Core\url;

/**
 * 支付宝服务：RSA2 签名/验签 + 当面付预下单（扫码支付）。
 * 配置优先级：.env 环境变量 > settings 数据库（兼容旧数据）。
 * 1 元 = 1 金锭，充值后不支持退款。
 */
class AlipayService
{
    private const GATEWAY_PROD = 'https://openapi.alipay.com/gateway.do';
    private const GATEWAY_SANDBOX = 'https://openapi.alipaydev.com/gateway.do';

    /**
     * 网关地址：可通过 ALIPAY_GATEWAY 环境变量或 settings.alipay_gateway 覆盖；
     * 默认正式环境，填入沙箱网关地址即可切换沙箱测试。
     */
    private static function gateway(): string
    {
        $gw = self::config('gateway', '');
        if ($gw === '') return self::GATEWAY_PROD;
        if (str_contains($gw, 'alipaydev.com')) return self::GATEWAY_SANDBOX;
        return $gw;
    }

    /**
     * 读取配置：优先从 .env 环境变量（ALIPAY_APP_ID / ALIPAY_PRIVATE_KEY / ALIPAY_PUBLIC_KEY）读取，
     * 若未配置则回退到 settings 数据库表，便于平滑迁移。
     */
    public static function config(string $key, string $default = ''): string
    {
        $envKey = 'ALIPAY_' . strtoupper($key);
        $envVal = env($envKey);
        if ($envVal !== null && $envVal !== '') {
            return (string)$envVal;
        }
        $val = DB::scalar("SELECT `value` FROM settings WHERE `key`=?", ['alipay_' . $key]);
        return $val !== null && $val !== '' ? $val : $default;
    }

    /** 获取支付宝基础参数 */
    private static function baseParams(string $method): array
    {
        return [
            'app_id'     => self::config('app_id'),
            'method'     => $method,
            'format'     => 'JSON',
            'charset'    => 'utf-8',
            'sign_type'  => 'RSA2',
            'timestamp'  => date('Y-m-d H:i:s'),
            'version'    => '1.0',
            'notify_url' => self::config('notify_url', url('/alipay/notify')),
            'return_url' => self::config('return_url', url('/alipay/return')),
        ];
    }

    /** RSA2 签名（私钥自动兼容 PKCS#1 / PKCS#8 / 带头尾格式） */
    private static function sign(array $params): string
    {
        ksort($params);
        $str = '';
        foreach ($params as $k => $v) {
            if ($str) $str .= '&';
            $str .= "{$k}={$v}";
        }
        $key = openssl_pkey_get_private(self::privateKeyPem(self::config('private_key')));
        if ($key === false) {
            throw new \RuntimeException(\App\Core\__('be.0140'));
        }
        openssl_sign($str, $sign, $key, OPENSSL_ALGO_SHA256);
        return base64_encode($sign);
    }

    /** 将配置的私钥规范为可解析的 PEM（兼容裸 PKCS#1 / 裸 PKCS#8 / 已带头尾） */
    private static function privateKeyPem(string $key): string
    {
        $key = trim($key);
        if ($key === '') throw new \RuntimeException(\App\Core\__('be.0209'));
        if (str_contains($key, 'BEGIN')) return $key;
        $pem1 = "-----BEGIN RSA PRIVATE KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END RSA PRIVATE KEY-----";
        if (@openssl_pkey_get_private($pem1) !== false) return $pem1;
        return "-----BEGIN PRIVATE KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PRIVATE KEY-----";
    }

    /** RSA2 验签 */
    public static function verify(array $data): bool
    {
        $sign = $data['sign'] ?? '';
        unset($data['sign'], $data['sign_type']);
        ksort($data);
        $str = '';
        foreach ($data as $k => $v) {
            if ($str) $str .= '&';
            $str .= "{$k}={$v}";
        }
        $publicKey = self::config('public_key');
        $pem = "-----BEGIN PUBLIC KEY-----\n" . wordwrap($publicKey, 64, "\n", true) . "\n-----END PUBLIC KEY-----";
        $result = openssl_verify($str, base64_decode($sign), $pem, OPENSSL_ALGO_SHA256);
        return $result === 1;
    }

    /** 当面付预下单（alipay.trade.precreate），返回 qr_code 或抛异常 */
    public static function precreate(string $orderNo, float $amount, string $subject): string
    {
        $params = self::baseParams('alipay.trade.precreate');
        $params['biz_content'] = json_encode([
            'out_trade_no'    => $orderNo,
            'total_amount'    => number_format($amount, 2, '.', ''),
            'subject'         => $subject,
            'timeout_express' => '15m',
        ], JSON_UNESCAPED_UNICODE);
        $params['sign'] = self::sign($params);

        $url = self::gateway() . '?' . http_build_query($params);
        $resp = self::httpGet($url);
        $body = json_decode($resp, true);
        $respData = $body['alipay_trade_precreate_response'] ?? [];

        if (($respData['code'] ?? '') !== '10000') {
            throw new \RuntimeException(\App\Core\__('be.0161') . ($respData['sub_msg'] ?? $respData['msg'] ?? \App\Core\__('be.0188')));
        }
        return $respData['qr_code'];
    }

    /**
     * 手机网站支付（alipay.trade.wap.pay）：手机端唤起支付宝 APP / H5 收银台。
     * 返回可直接 GET 访问的支付跳转 URL（点击即跳转支付宝）。
     * 注：此产品需在支付宝开放平台单独签约「手机网站支付」。
     */
    public static function wapPay(string $orderNo, float $amount, string $subject, string $quitUrl = ''): string
    {
        $params = self::baseParams('alipay.trade.wap.pay');
        $biz = [
            'out_trade_no'    => $orderNo,
            'total_amount'    => number_format($amount, 2, '.', ''),
            'subject'         => $subject,
            'product_code'    => 'QUICK_WAP_WAY',
            'timeout_express' => '15m',
        ];
        if ($quitUrl !== '') $biz['quit_url'] = $quitUrl;
        $params['biz_content'] = json_encode($biz, JSON_UNESCAPED_UNICODE);
        $params['sign'] = self::sign($params);
        return self::gateway() . '?' . http_build_query($params);
    }

    /**
     * 交易退款（alipay.trade.refund），支持全额/部分退款。
     * 部分退款必须传唯一 out_request_no，同一交易多次部分退款需不同请求号。
     */
    public static function refund(string $tradeNo, float $amount, string $reason = '', string $outRequestNo = ''): array
    {
        $params = self::baseParams('alipay.trade.refund');
        $biz = [
            'trade_no'      => $tradeNo,
            'refund_amount' => number_format($amount, 2, '.', ''),
        ];
        if ($reason !== '') $biz['refund_reason'] = $reason;
        if ($outRequestNo !== '') $biz['out_request_no'] = $outRequestNo;
        $params['biz_content'] = json_encode($biz, JSON_UNESCAPED_UNICODE);
        $params['sign'] = self::sign($params);

        $resp = self::httpPost(self::gateway(), $params);
        $body = json_decode($resp, true);
        $data = $body['alipay_trade_refund_response'] ?? [];
        return [
            'code'        => $data['code'] ?? '',
            'msg'         => $data['msg'] ?? '',
            'sub_code'    => $data['sub_code'] ?? '',
            'sub_msg'     => $data['sub_msg'] ?? '',
            'trade_no'    => $data['trade_no'] ?? '',
            'out_trade_no'=> $data['out_trade_no'] ?? '',
            'refund_fee'  => (float)($data['refund_fee'] ?? 0),
            'fund_change' => $data['fund_change'] ?? '',
            'raw'         => $resp,
        ];
    }

    /** 主动查询订单状态（alipay.trade.query） */
    public static function query(string $orderNo): array
    {
        $params = self::baseParams('alipay.trade.query');
        $params['biz_content'] = json_encode(['out_trade_no' => $orderNo], JSON_UNESCAPED_UNICODE);
        $params['sign'] = self::sign($params);

        $url = self::gateway() . '?' . http_build_query($params);
        $resp = self::httpGet($url);
        $body = json_decode($resp, true);
        $respData = $body['alipay_trade_query_response'] ?? [];
        return [
            'code'        => $respData['code'] ?? '',
            'trade_status'=> $respData['trade_status'] ?? '',
            'trade_no'    => $respData['trade_no'] ?? '',
            'total_amount'=> (float)($respData['total_amount'] ?? 0),
        ];
    }

    /** HTTP POST 请求（支付宝退款等写接口要求表单 POST） */
    private static function httpPost(string $url, array $params): string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded;charset=utf-8'],
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        return $resp ?: '';
    }

    /** HTTP GET 请求 */
    private static function httpGet(string $url): string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        return $resp ?: '';
    }

    /** 生成订单号（密码学安全随机数） */
    public static function genOrderNo(): string
    {
        return date('YmdHis') . bin2hex(random_bytes(2));
    }

    /** 1元=1金锭换算 */
    public static function rmbToGold(float $rmb): float
    {
        return round($rmb, 2);
    }
}
