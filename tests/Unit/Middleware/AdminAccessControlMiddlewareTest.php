<?php

namespace Tests\Unit\Middleware;

use Tests\TestCase;
use App\Http\Middleware\AdminAccessControlMiddleware;
use App\Models\User;
use App\Models\Role;
use App\Models\SecurityEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AdminAccessControlMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private AdminAccessControlMiddleware $middleware;
    private User $systemAdmin;
    private User $securityAdmin;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->middleware = new AdminAccessControlMiddleware();
        
        // Create roles
        $systemAdminRole = Role::factory()->create(['name' => 'system_admin']);
        $securityAdminRole = Role::factory()->create(['name' => 'security_admin']);
        $employeeRole = Role::factory()->create(['name' => 'employee']);

        // Create users
        $this->systemAdmin = User::factory()->create(['role_id' => $systemAdminRole->id]);
        $this->securityAdmin = User::factory()->create(['role_id' => $securityAdminRole->id]);
        $this->regularUser = User::factory()->create(['role_id' => $employeeRole->id]);
    }

    /** @test */
    public function middleware_allows_system_admin_access()
    {
        Auth::login($this->systemAdmin);
        
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Success', $response->getContent());
    }

    /** @test */
    public function middleware_allows_security_admin_access()
    {
        Auth::login($this->securityAdmin);
        
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin', 'security_admin');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Success', $response->getContent());
    }

    /** @test */
    public function middleware_blocks_unauthorized_user()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        
        $this->middleware->handle($request, $next, 'system_admin');
    }

    /** @test */
    public function middleware_redirects_unauthenticated_user()
    {
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertTrue(str_contains($response->headers->get('Location'), '/login'));
    }

    /** @test */
    public function middleware_returns_json_error_for_api_requests()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/access', 'GET');
        $request->headers->set('Accept', 'application/json');
        
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(403, $response->getStatusCode());
        
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(false, $content['success']);
        $this->assertEquals('INSUFFICIENT_PERMISSIONS', $content['error_code']);
    }

    /** @test */
    public function middleware_returns_json_error_for_unauthenticated_api_requests()
    {
        $request = Request::create('/admin/security/access', 'GET');
        $request->headers->set('Accept', 'application/json');
        
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(401, $response->getStatusCode());
        
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(false, $content['success']);
        $this->assertEquals('AUTH_REQUIRED', $content['error_code']);
    }

    /** @test */
    public function middleware_logs_unauthorized_access_attempts()
    {
        Auth::login($this->regularUser);
        
        // Clear existing security events
        SecurityEvent::truncate();
        
        $request = Request::create('/admin/security/access/approve/1', 'POST');
        $next = function ($request) {
            return new Response('Success');
        };

        try {
            $this->middleware->handle($request, $next, 'system_admin');
        } catch (\Exception $e) {
            // Expected exception
        }

        // Check that security event was logged
        $this->assertDatabaseHas('security_events', [
            'event_type' => SecurityEvent::EVENT_UNAUTHORIZED_ACCESS,
            'user_id' => $this->regularUser->id,
        ]);
    }

    /** @test */
    public function middleware_identifies_access_request_management_correctly()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/access/approve/1', 'POST');
        $next = function ($request) {
            return new Response('Success');
        };

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        
        $this->middleware->handle($request, $next, 'system_admin');
    }

    /** @test */
    public function middleware_allows_multiple_required_roles()
    {
        Auth::login($this->securityAdmin);
        
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin', 'security_admin', 'other_admin');

        $this->assertEquals(200, $response->getStatusCode());
    }

    /** @test */
    public function middleware_blocks_when_user_has_none_of_required_roles()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/access', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        
        $this->middleware->handle($request, $next, 'system_admin', 'security_admin');
    }

    /** @test */
    public function middleware_logs_successful_admin_access_for_significant_actions()
    {
        Auth::login($this->systemAdmin);
        
        Log::shouldReceive('info')
            ->once()
            ->with('Admin access granted', \Mockery::type('array'));
        
        $request = Request::create('/admin/security/access/approve/1', 'POST');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(200, $response->getStatusCode());
    }

    /** @test */
    public function middleware_does_not_log_regular_page_views()
    {
        Auth::login($this->systemAdmin);
        
        Log::shouldNotReceive('info');
        
        $request = Request::create('/admin/security/dashboard', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next, 'system_admin');

        $this->assertEquals(200, $response->getStatusCode());
    }

    /** @test */
    public function middleware_handles_access_request_rejection_correctly()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/access/reject/1', 'POST');
        $next = function ($request) {
            return new Response('Success');
        };

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        
        $this->middleware->handle($request, $next, 'system_admin');
    }

    /** @test */
    public function middleware_allows_access_when_no_roles_specified()
    {
        Auth::login($this->regularUser);
        
        $request = Request::create('/admin/security/dashboard', 'GET');
        $next = function ($request) {
            return new Response('Success');
        };

        $response = $this->middleware->handle($request, $next);

        $this->assertEquals(200, $response->getStatusCode());
    }
}