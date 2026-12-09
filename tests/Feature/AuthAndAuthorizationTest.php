<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Vow',
            'email' => 'admin@itsvow.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    protected function createCustomer(): User
    {
        return User::create([
            'name' => 'Siti Aisyah',
            'email' => 'siti@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    // ─── Authentication Tests ────────────────────────────────────────

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('Login');
    }

    public function test_register_page_renders_successfully(): void
    {
        $response = $this->get(route('register'));
        $response->assertStatus(200);
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = $this->createAdmin();

        $response = $this->post(route('login'), [
            'email' => 'admin@itsvow.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_can_login_with_valid_credentials(): void
    {
        $customer = $this->createCustomer();

        $response = $this->post(route('login'), [
            'email' => 'siti@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->createAdmin();

        $response = $this->post(route('login'), [
            'email' => 'admin@itsvow.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_customer_can_register(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $response = $this->post(route('logout'));

        $response->assertRedirect();
        $this->assertGuest();
    }

    // ─── Authorization Tests ─────────────────────────────────────────

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_customer_cannot_access_admin_products(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('admin.products.index'));
        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_admin_stock_opname(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('admin.stock_opname.index'));
        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_admin_orders(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('admin.orders.index'));
        $response->assertStatus(403);
    }

    public function test_guest_cannot_access_customer_orders_list(): void
    {
        $response = $this->get(route('orders.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_access_own_orders_page(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('orders.index'));
        $response->assertStatus(200);
    }

    // ─── Public Pages ────────────────────────────────────────────────

    public function test_homepage_is_accessible(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
    }

    public function test_shop_page_is_accessible(): void
    {
        $response = $this->get(route('shop.index'));
        $response->assertStatus(200);
    }
}
