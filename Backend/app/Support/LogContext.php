<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use PDOException;
use Throwable;


final class LogContext
{

    private const UNREACHABLE = [
        '[2002]', '[2003]', '[2006]', '[2013]',
        'getaddrinfo', 'Connection refused', 'timed out', 'gone away', 'Lost connection',
    ];

    private const CREDENTIALS_REJECTED = ['[1045]', 'Access denied'];

    private const UNKNOWN_DATABASE = ['[1049]', 'Unknown database'];


    public static function who(?int $userId = null, ?string $email = null): array
    {
        $who = [
            'user_id' => $userId ?? (Auth::hasUser() ? Auth::id() : null),
            'ip' => request()->ip(),
        ];

        if ($email !== null) {
            $who['email_hash'] = substr(
                hash_hmac('sha256', Str::lower($email), (string) config('app.key')),
                0,
                12
            );
        }

        return $who;
    }


    public static function where(): string
    {
        $route = request()->route();

        if (! $route instanceof Route) {
            return 'outside a routed request';
        }

        return request()->method().' /'.ltrim($route->uri(), '/');
    }


    public static function safeMessage(Throwable $e): string
    {
        $message = preg_replace("/'[^']*'@'[^']*'/", "'[redacted]'@'[redacted]'", self::rootMessage($e));

        return Str::limit($message ?? 'message unavailable', 300);
    }


    public static function databaseFailure(PDOException $e): array
    {
        $message = self::rootMessage($e);

        $category = match (true) {
            Str::contains($message, self::UNREACHABLE) => 'database_unreachable',
            Str::contains($message, self::CREDENTIALS_REJECTED) => 'database_credentials_rejected',
            Str::contains($message, self::UNKNOWN_DATABASE) => 'database_not_found',
            default => 'query_failed',
        };

        return [
            'category' => $category,
            'sqlstate' => preg_match('/SQLSTATE\[(\w+)\]/', $message, $found) === 1 ? $found[1] : null,
            'exception_class' => get_class($e),
        ];
    }

    private static function rootMessage(Throwable $e): string
    {
        while ($e->getPrevious() !== null) {
            $e = $e->getPrevious();
        }

        return $e->getMessage();
    }
}
