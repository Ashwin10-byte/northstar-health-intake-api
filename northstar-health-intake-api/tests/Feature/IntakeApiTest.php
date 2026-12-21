<?php

namespace Tests\Feature;

use Tests\TestCase;

class IntakeApiTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/health');

        $response
            ->assertStatus(200)
            ->assertJson([
                'service' => 'northstar-intake-api',
                'status' => 'ok',
            ]);
    }

    public function test_intake_triage_routes_urgent_requests(): void
    {
        $response = $this->postJson('/api/intake/triage', [
            'clinic_code' => 'NS-ON-01',
            'urgency_level' => 'urgent',
        ]);

        $response
            ->assertStatus(201)
            ->assertJson([
                'clinic_code' => 'NS-ON-01',
                'assigned_queue' => 'priority-nurse-callback',
            ]);
    }
}