<?php

namespace Modules\Paytm\Services;

use Illuminate\Support\Str;

class PaytmChecksum
{
    private const IV = '@@@@&&&&####$$$$';

    public static function generateSignature(array|string $params, string $key): string
    {
        $string = is_array($params) ? self::getStringByParams($params) : $params;

        return self::generateSignatureByString($string, $key);
    }

    public static function verifySignature(array|string $params, string $key, string $checksum): bool
    {
        if (is_array($params)) {
            unset($params['CHECKSUMHASH']);
            $string = self::getStringByParams($params);
        } else {
            $string = $params;
        }

        return self::verifySignatureByString($string, $key, $checksum);
    }

    public static function generateSignatureByString(string $params, string $key): string
    {
        $salt = Str::random(4);
        $hashString = hash('sha256', $params.'|'.$salt).$salt;

        return self::encrypt($hashString, $key);
    }

    public static function verifySignatureByString(string $params, string $key, string $checksum): bool
    {
        $paytmHash = self::decrypt($checksum, $key);
        if ($paytmHash === false || strlen($paytmHash) < 4) {
            return false;
        }

        $salt = substr($paytmHash, -4);
        $calculated = hash('sha256', $params.'|'.$salt).$salt;

        return hash_equals($calculated, $paytmHash);
    }

    public static function encrypt(string $input, string $key): string
    {
        $normalizedKey = self::normalizeKey($key);
        $encrypted = openssl_encrypt($input, 'AES-128-CBC', $normalizedKey, 0, self::IV);

        return $encrypted === false ? '' : $encrypted;
    }

    public static function decrypt(string $encrypted, string $key): string|false
    {
        $normalizedKey = self::normalizeKey($key);

        return openssl_decrypt($encrypted, 'AES-128-CBC', $normalizedKey, 0, self::IV);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private static function getStringByParams(array $params): string
    {
        ksort($params);

        $values = [];
        foreach ($params as $value) {
            $values[] = ($value !== null && strtolower((string) $value) !== 'null') ? (string) $value : '';
        }

        return implode('|', $values);
    }

    private static function normalizeKey(string $key): string
    {
        return substr(str_pad($key, 16, "\0"), 0, 16);
    }
}
