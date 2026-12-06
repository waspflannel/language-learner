<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * A phone on a flaky connection retries. The first successful answer for an `idempotency_key`
 * is stored and replayed, so a retried review never schedules or pays out twice.
 */
class ReplayIdempotentRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->input('idempotency_key');

        // Missing or malformed: the Form Request answers with a 422.
        if (! is_string($key) || $key === '' || strlen($key) > 100) {
            return $next($request);
        }

        $key = $request->path().'|'.$key;

        // The lock makes two concurrent retries wait for each other instead of both reviewing.
        return Cache::lock('idempotency:'.sha1($key), 30)->block(30, function () use ($request, $next, $key) {
            $saved = DB::table('api_idempotency_keys')->where('key', $key)->first();

            if ($saved !== null) {
                return response($saved->response, (int) $saved->status, ['Content-Type' => 'application/json']);
            }

            $response = $next($request);

            if ($response->isSuccessful()) {
                DB::table('api_idempotency_keys')->insert([
                    'key' => $key,
                    'status' => $response->getStatusCode(),
                    'response' => $response->getContent(),
                    'created_at' => now(),
                ]);
            }

            return $response;
        });
    }
}
