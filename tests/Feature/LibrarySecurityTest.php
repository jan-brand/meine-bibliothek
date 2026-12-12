<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarySecurityTest extends TestCase
{
    use RefreshDatabase;
    public function test_private_pages_have_security_headers(): void
    {
        $this->get(route('login'))->assertOk()->assertHeader('X-Frame-Options','DENY')->assertHeader('X-Content-Type-Options','nosniff');
        $response=$this->actingAs(User::factory()->create())->get(route('system.health'));
        $response->assertOk()->assertSee('Systemdiagnose')->assertHeader('Referrer-Policy','no-referrer');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->assertStringContainsString('camera=(self)',$response->headers->get('Permissions-Policy'));
    }
    public function test_diagnostics_require_authentication(): void
    {
        $this->get(route('system.health'))->assertRedirect('/login');
    }
}
