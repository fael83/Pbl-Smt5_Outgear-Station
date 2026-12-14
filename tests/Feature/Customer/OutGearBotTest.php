<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('ignores empty or self sender messages and replies to known keywords via fonnte', function () {
    Http::fake();

    $this->postJson('/wa/webhook', [
        'sender' => '6281234567890',
        'device' => '6281234567890',
        'message' => 'halo',
    ])->assertOk()->assertJson(['status' => 'success']);

    Http::assertNothingSent();

    config(['services.fonnte.token' => 'test-fonnte-token']);

    $this->postJson('/wa/webhook', [
        'sender' => '62811112222',
        'device' => '62899998888',
        'message' => 'katalog',
    ])->assertOk()->assertJson(['status' => 'success']);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request['target'] === '62811112222'
            && str_contains($request['message'], '/katalog');
    });
});