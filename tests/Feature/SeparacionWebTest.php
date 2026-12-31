<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeparacionWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_erp_root_opens_login_and_corporate_site_is_external(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/servicios')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Conocer nuestros servicios de desarrollo');
        config(['roccocode.website_url'=>'https://example.com/roccocode']);
        $this->get('/login')->assertOk()->assertSee('https://example.com/roccocode');
    }
}
