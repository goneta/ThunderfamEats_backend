<?php

/** Kiosk device identity helpers shared by the front API and merchant panel. */
class CKioskDevice
{
    public static function sessionCacheKey($token)
    {
        return self::sessionCacheKeyFromHash(hash('sha256', (string) $token));
    }

    public static function sessionCacheKeyFromHash($tokenHash)
    {
        return 'kiosk_device_' . preg_replace('/[^a-f0-9]/i', '', (string) $tokenHash);
    }

    public static function issueDeviceId()
    {
        return bin2hex(random_bytes(18));
    }
}
