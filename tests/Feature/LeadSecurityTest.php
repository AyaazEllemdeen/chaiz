<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LeadSecurityTest extends TestCase
{
    private array $lead = [
        'sel-year' => 2020,
        'sel-make' => 'Toyota',
        'sel-model' => 'Corolla',
        'car_mileage' => '100k-140k',
        'user-state' => 'NJ',
        'email' => 'jane@example.com',
        'user-name' => 'Jane Example',
        'user-number' => '5550001234',
    ];

    public function test_lead_is_sent_with_configured_token_and_no_customer_data_is_logged(): void
    {
        config(['services.chaiz.token' => 'test-token']);
        Http::fake(['*' => Http::response(['email' => 'jane@example.com'], 200)]);

        $logged = '';
        Event::listen(MessageLogged::class, function ($event) use (&$logged) {
            $logged .= $event->message . json_encode($event->context);
        });

        $this->postJson('/lead-submit', $this->lead)
            ->assertOk()
            ->assertJson(['success' => true, 'destination' => 'Chaiz']);
        $this->withSession(['carData' => $this->lead])->get('/thank-you')->assertOk();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['lead']['email'] === 'jane@example.com');

        $this->assertStringContainsString('Partner Lead API response', $logged);
        foreach (['jane@example.com', 'Jane', '5550001234'] as $private) {
            $this->assertStringNotContainsString($private, $logged);
        }
    }

    public function test_internal_errors_are_not_shown_to_visitors(): void
    {
        Http::fake(fn () => throw new ConnectionException('internal-host-detail'));

        $this->postJson('/lead-submit', $this->lead)
            ->assertJson(['success' => false])
            ->assertDontSee('internal-host-detail');
    }

    public function test_lead_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/store-car-data', $this->lead)->assertOk();
        }

        $this->postJson('/lead-submit', $this->lead)->assertStatus(429);
        $this->postJson('/lead/store', $this->lead)->assertStatus(429);
    }
}
