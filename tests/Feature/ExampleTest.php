<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    
    public function test_the_application_redirects_to_test_client(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/test-client.html');
    }
}
