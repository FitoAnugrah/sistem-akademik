<?php

test('health endpoint returns healthy status and service diagnostics', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'System is healthy.',
            'data' => [
                'status' => 'healthy',
                'services' => [
                    'database' => 'ok',
                ],
            ],
        ]);
});
