<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

/**
 * Free spam shield for public forms, no captcha for the visitor.
 *
 * Two cheap traps catch most bots:
 *  1. A hidden "website" field that people never see or fill. Bots
 *     fill every field, so a value there means a bot.
 *  2. A signed form token handed out when the page loads. A real
 *     visitor takes a few seconds to fill a form; a bot posts in
 *     milliseconds, or posts without ever loading the page.
 *
 * A bot that fills the hidden field is told "done" and nothing is
 * saved, so it has no reason to adapt. A missing or too-fast token
 * gets a friendly "try again" message.
 */
class RejectSpam
{
    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 6 * 3600;

    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.spam_guard')) {
            return $next($request);
        }

        if (filled($request->input('website'))) {
            return back()->with('success', $this->message('done'));
        }

        $age = $this->age((string) $request->input('form_token'));

        if ($age === null || $age < self::MIN_SECONDS || $age > self::MAX_SECONDS) {
            return back()->withInput()->with('error', $this->message('retry'));
        }

        return $next($request);
    }

    private function age(string $token): ?int
    {
        try {
            return time() - (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return null;
        }
    }

    private function message(string $key): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($key) {
            'retry' => $ar ? 'حصل خطأ بسيط، استنى ثواني وجرب تاني.' : 'Something went wrong. Please wait a few seconds and try again.',
            default => $ar ? 'تم الإرسال.' : 'Sent.',
        };
    }
}
