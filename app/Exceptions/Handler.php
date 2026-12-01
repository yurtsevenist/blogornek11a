<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            if ($e instanceof ValidationException) {
                return;
            }

            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
                return;
            }

            try {
                $request = app()->bound('request') ? request() : null;
                $user = $request?->user();
                $userAgent = $request?->userAgent();
                [$deviceType, $platform, $browser] = $this->parseUserAgent($userAgent);
                $referer = $request?->headers->get('referer');
                if ($referer) {
                    $refererParts = parse_url($referer);
                    $referer = isset($refererParts['host'])
                        ? ($refererParts['scheme'] ?? 'https') . '://' . $refererParts['host'] . ($refererParts['path'] ?? '')
                        : null;
                }
                DB::table('exception_logs')->insert([
                    'level' => 'error',
                    'exception' => get_class($e),
                    'message' => mb_substr($e->getMessage(), 0, 60000),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => mb_substr($e->getTraceAsString(), 0, 60000),
                    'method' => $request?->method(),
                    'url' => $request ? mb_substr($request->url(), 0, 2000) : null,
                    'user_id' => $user?->id,
                    'user_name' => $user?->name,
                    'user_email' => $user?->email,
                    'ip_address' => $request?->ip(),
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                    'device_type' => $deviceType,
                    'platform' => $platform,
                    'browser' => $browser,
                    'accept_language' => $request ? mb_substr((string) $request->headers->get('accept-language'), 0, 255) : null,
                    'referer' => $referer ? mb_substr($referer, 0, 2000) : null,
                    'route_name' => $request?->route()?->getName(),
                    'environment' => app()->environment(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (Throwable $loggingException) {
                Log::error('Uygulama hatası veritabanı loguna kaydedilemedi.', [
                    'exception' => get_class($e),
                    'logging_exception' => get_class($loggingException),
                ]);
            }
        });
    }

    private function parseUserAgent(?string $userAgent): array
    {
        if (! $userAgent) {
            return [null, null, null];
        }

        $platform = match (true) {
            stripos($userAgent, 'windows') !== false => 'Windows',
            stripos($userAgent, 'android') !== false => 'Android',
            stripos($userAgent, 'iphone') !== false, stripos($userAgent, 'ipad') !== false, stripos($userAgent, 'ios') !== false => 'iOS',
            stripos($userAgent, 'mac os') !== false, stripos($userAgent, 'macintosh') !== false => 'macOS',
            stripos($userAgent, 'linux') !== false => 'Linux',
            default => 'Bilinmiyor',
        };

        $deviceType = preg_match('/bot|crawler|spider|slurp/i', $userAgent)
            ? 'Bot'
            : (preg_match('/ipad|tablet/i', $userAgent)
                ? 'Tablet'
                : (preg_match('/mobile|iphone|ipod|android/i', $userAgent) ? 'Mobil' : 'Masaüstü'));

        $browser = match (true) {
            stripos($userAgent, 'edg/') !== false => 'Edge',
            stripos($userAgent, 'opr/') !== false, stripos($userAgent, 'opera') !== false => 'Opera',
            stripos($userAgent, 'chrome/') !== false, stripos($userAgent, 'crios/') !== false => 'Chrome',
            stripos($userAgent, 'firefox/') !== false, stripos($userAgent, 'fxios/') !== false => 'Firefox',
            stripos($userAgent, 'safari/') !== false => 'Safari',
            default => 'Bilinmiyor',
        };

        return [$deviceType, $platform, $browser];
    }
}
