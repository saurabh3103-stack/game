<?php

namespace App\Helpers;

class CryptoHelper
{
    public static function encryptXOR($string, $key = 'mySecretKey')
    {
        $result = '';
        for ($i = 0; $i < strlen($string); $i++) {
            $result .= chr(ord($string[$i]) ^ ord($key[$i % strlen($key)]));
        }
        return base64_encode($result);
    }

    public static function decryptXOR($encrypted, $key = 'mySecretKey')
    {
        $string = base64_decode($encrypted);
        $result = '';
        for ($i = 0; $i < strlen($string); $i++) {
            $result .= chr(ord($string[$i]) ^ ord($key[$i % strlen($key)]));
        }
        return $result;
    }
}
