<?php

test('application boots successfully and up endpoint responds', function () {
    $response = $this->get('/up');

    $response->assertOk();
});
