<?php
namespace App\Services;

/**
 * 邮箱域名策略：拒绝临时/一次性邮箱（防薅券、防刷号），放行常见邮箱（QQ、微软等）与自有域名。
 * 采用黑名单策略：仅屏蔽已知一次性/临时邮箱域名，其余（含自定义域名）默认放行。
 */
class EmailPolicyService
{
    /**
     * 已知临时 / 一次性邮箱域名（小写，不含通配符）。
     * 命中列表内域名或其子域名（如 xxx.mailinator.com）即视为一次性邮箱。
     */
    private const DISPOSABLE_DOMAINS = [
        // Mailinator 家族
        'mailinator.com','mailinator.net','mailinator.org','mailinator2.com','mailinator3.com',
        // Guerrilla / 10分钟
        'guerrillamail.com','guerrillamail.de','guerrillamail.net','guerrillamail.info','guerrillamail.biz',
        'guerrillamail.org','guerrillamail.co.uk','shrtspam.com','grr.la','guerrillamailblock.com',
        // 10分钟邮箱
        '10minutemail.com','10minutemail.net','10minutemail.info','10minutemail.org','10minutemail.pl',
        '10minuteemail.com','10minutesemail.com','10minmail.com','10mails.net','chammy.info','spam4.me',
        // TempMail 家族
        'tempmail.com','tempmail.net','tempmail.org','tempmail.io','tempmailo.com','tempmailaddress.com',
        'temp-mail.org','temp-mail.io','temp-mail.com','temp-mail.net','temp-mail.page',
        'temporarymail.com','temporarymail.net','tempinbox.com','tempemail.net','tempemail.co','tempmail.dev',
        'tmails.net','tmpmail.org','tmail.ws','tmail.mm.me','tmailor.com','tmailweb.com',
        // Yopmail 家族
        'yopmail.com','yopmail.fr','yopmail.net','yopmail.es','yopmail.gq','yopmail.de',
        // Throwaway / 垃圾邮件
        'throwaway.email','throwawaymail.com','throwamail.com','spamgourmet.com','nospamthanks.info',
        // Trashmail 家族
        'trashmail.com','trashmail.de','trashmail.net','trashmail.org','trashmail.ws','trashmail.se',
        'trashmail.io','mytrashmail.com','trash2009.com','trashymail.com','maildrop.cc',
        // 其它常见一次性
        'mailnesia.com','mailcatch.com','mintemail.com','mailtemp.net','emailondeck.com','mailnator.com',
        'fakeinbox.com','fake-mail.net','mailfake.com','dropmail.me','emltmp.com','emailfake.com',
        'email-fake.com','shitmail.de','shitmail.me','33mail.com','dudmail.com','e4ward.com',
        'jetable.org','jetable.com','freemailnow.net','temporaria.email','mailmetrash.com','spambox.us',
        'mvrht.net','mvrht.com','mozej.com','discard.email','discardmail.com','mailer.fun','getnada.com',
        'nada.email','inboxkitten.com','maildu.de','dispostable.com','tempr.email','getfunnymail.com',
        'uunlock.com','anonmails.de','scryptmail.com','boymail.net','tmpbox.net','thisisnotmyrealemail.com',
        'nthrl.com','mailforspam.com','emailtemporario.com','meltmail.com','s0ny.net','fanclub.pw',
        'kopitiam.email','pokemail.net','yourmail.online','mailto.plus','email.net.pl','auti.st',
        'primaryedx.com','hubii.com','jobposts.net','moncourrier.fr.nf','mailmyemail.com','maildrop.email',
        'bumpymail.com','cliptik.net','inboxbear.com','cobaremailing.com','coxly.net','dummymail.top',
        'fnzm.net','ktikm.com','thejark.com','amail4.me','gorillasanddolphins.com','kaffeine.land',
        // 中文常见临时邮箱
        '10minmail.cn','tmp.zntx.cc','zntx.cc','mail.zntx.cc','aa4en.com','tmpmail.org','binzihao.cc',
        'haodada.cc','vipqd.com','yzmailer.com','3395736.com','mail1888.com','heqizhu.xyz','21as.com',
    ];

    /** 邮箱是否命中一次性 / 临时邮箱黑名单 */
    public static function isDisposable(string $email): bool
    {
        $email = strtolower(trim($email));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $domain = (string)substr($email, (int)strrpos($email, '@') + 1);
        $domain = trim($domain, " \t\n\r\0\x0B.");
        if ($domain === '') return false;

        foreach (self::DISPOSABLE_DOMAINS as $d) {
            if ($domain === $d) return true;
            // 命中子域名（如 abc.mailinator.com）
            if (str_ends_with($domain, '.' . $d)) return true;
        }
        return false;
    }

    /** 邮箱域名是否被允许注册 / 换绑 */
    public static function isAllowed(string $email): bool
    {
        return !self::isDisposable($email);
    }
}
