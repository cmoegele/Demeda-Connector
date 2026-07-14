<?php
namespace MosesConnector;

/**
 * Authorization-Header für externe APIs.
 */
final class ApiAuth
{
    public static function mosesAuthorizationHeader(string $token): string
    {
        $token = trim($token);
        if (preg_match('/^(Bearer|Token)\s+\S+/i', $token)) {
            return $token;
        }

        $scheme = getenv('MOSES_API_AUTH_SCHEME');
        if ($scheme === false || $scheme === '') {
            $scheme = 'Bearer';
        }

        return trim($scheme . ' ' . $token);
    }
}
