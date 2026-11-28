<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class CatchUpDailyCare
{
    public function handle(Request $request, Closure $next): Response
    {
        // A Laragon project can be reopened after midnight without a running scheduler.
        if (config('app.care_web_catchup') && $request->user()) {
            $day = today()->toDateString();
            $key = 'care:checked:'.$day;
            if (! Cache::has($key)) {
                Cache::lock('care:web-rollover', 300)->get(function () use ($key) {
                    if (Cache::has($key)) {
                        return;
                    }
                    $status = Context::scope(fn () => Artisan::call('care:expire-overnight'), ['care_system_job' => true]);
                    Cache::put($key, true, $status === 0 ? now()->endOfDay() : now()->addMinute());
                });
            }
        }

        return $next($request);
    }
}
