<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    public function test_untrusted_forwarded_headers_do_not_change_client_ip(): void
    {
        Route::get('/_test/client-ip', fn (Request $request) => response()->json([
            'ip' => $request->ip(),
            'trusted' => $request->getTrustedProxies(),
        ]));

        $response = $this->withHeaders(['X-Forwarded-For' => '6.6.6.6'])
            ->get('/_test/client-ip');

        $response->assertOk();
        $this->assertNotSame('6.6.6.6', $response->json('ip'));
        $this->assertEmpty($response->json('trusted'));
    }
}
