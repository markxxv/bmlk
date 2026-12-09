<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_customer_orders_and_return_to_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create(['name' => 'Preview Customer']);
        $order = $this->order($customer);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('customer_preview.admin_id', $admin->id)
            ->assertSessionHas('customer_preview.user_id', $customer->id);

        $this->assertAuthenticatedAs($customer);

        $this->get(route('account.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Preview Customer')
            ->assertSee('Read-only preview')
            ->assertSee('Return to admin');

        $this->get(route('account.order', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee(__('Télécharger la facture'));

        $this->get(route('account.invoice', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post(route('customer-preview.stop'))
            ->assertRedirect(route('filament.admin.resources.customers.index'))
            ->assertSessionMissing('customer_preview');

        $this->assertAuthenticatedAs($admin);
        $this->get(route('account.index'))->assertOk()->assertDontSee('Read-only preview');
    }

    public function test_preview_shows_real_paid_courses_and_private_links_without_allowing_purchases(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $other = User::factory()->create();

        $paid = Course::create([
            'name' => ['fr' => 'Owned paid course'],
            'price' => 150,
            'telegram_channel_url' => 'https://t.me/owned-materials',
            'telegram_chat_url' => 'https://t.me/owned-chat',
        ]);
        $pending = Course::create([
            'name' => ['fr' => 'Unpaid course'],
            'price' => 150,
            'telegram_channel_url' => 'https://t.me/unpaid-materials',
        ]);
        $foreign = Course::create([
            'name' => ['fr' => 'Other customer course'],
            'price' => 150,
            'telegram_chat_url' => 'https://t.me/foreign-chat',
        ]);

        foreach ([[$paid, $customer, 'paid'], [$pending, $customer, 'pending'], [$foreign, $other, 'paid']] as [$course, $owner, $status]) {
            CoursePurchase::create([
                'course_id' => $course->id,
                'user_id' => $owner->id,
                'email' => $owner->email,
                'status' => $status,
                'amount_cents' => 15000,
                'access_token' => Str::random(64),
                'paid_at' => $status === 'paid' ? now() : null,
            ]);
        }

        $this->actingAs($customer)->get(route('account.courses'))
            ->assertOk()
            ->assertSee('Owned paid course')
            ->assertSee('https://t.me/owned-materials', false)
            ->assertSee('https://t.me/owned-chat', false)
            ->assertDontSee('https://t.me/unpaid-materials', false)
            ->assertDontSee('https://t.me/foreign-chat', false);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $this->get(route('account.courses'))
            ->assertOk()
            ->assertSee('Read-only preview')
            ->assertSee('Owned paid course')
            ->assertSee('https://t.me/owned-materials', false)
            ->assertSee('https://t.me/owned-chat', false)
            ->assertDontSee('Unpaid course')
            ->assertDontSee('Other customer course')
            ->assertDontSee('https://t.me/unpaid-materials', false)
            ->assertDontSee('https://t.me/foreign-chat', false);

        $this->post(route('courses.buy', ['slug' => $pending->slug]))->assertForbidden();
        $this->assertDatabaseCount('course_purchases', 3);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_preview_is_read_only_and_prevents_payment_and_admin_access(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->order($customer);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $this->post(route('account.password'), [
            'current_password' => 'password',
            'password' => 'new-password-12345',
            'password_confirmation' => 'new-password-12345',
        ])->assertForbidden();

        $this->post(route('order.pay', ['orderNumber' => $order->order_number]))
            ->assertForbidden();

        $this->post(route('account.logout'))->assertForbidden();

        $this->post(route('customer-preview.start', User::factory()->create()))->assertForbidden();

        // Filament denies non-admin users before the preview redirect can run.
        $this->get('/admin')->assertForbidden();
        $this->get(route('account.checkout', ['orderNumber' => $order->order_number]))
            ->assertRedirect(route('account.index'));

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_preview_can_generate_passwords_but_cannot_save_them(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $originalPassword = $customer->password;

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $response = $this->postJson(route('account.password.generate'))->assertOk();
        $password = $response->json('password');
        $this->assertSame(20, strlen($password));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->post(route('account.password'), [
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertForbidden();

        $this->assertSame($originalPassword, $customer->fresh()->password);
        $this->assertAuthenticatedAs($customer);
        $this->assertTrue(session()->has('customer_preview'));
    }

    public function test_preview_does_not_claim_unowned_orders_from_customer_email(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $orphan = $this->order($customer, ['user_id' => null]);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $this->get(route('account.index'))
            ->assertOk()
            ->assertSee($orphan->order_number);

        $this->get(route('account.order', $orphan))
            ->assertOk()
            ->assertSee($orphan->order_number);

        $this->assertNull($orphan->fresh()->user_id);
    }

    public function test_preview_does_not_expose_other_people_or_unverified_email_orders(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->unverified()->create();
        $another = User::factory()->create();
        $unclaimed = $this->order($customer, ['user_id' => null]);
        $other = $this->order($another);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $this->get(route('account.index'))
            ->assertOk()
            ->assertDontSee($unclaimed->order_number)
            ->assertDontSee($other->order_number);

        $this->get(route('account.order', $unclaimed))->assertNotFound();
        $this->get(route('account.order', $other))->assertNotFound();
    }

    public function test_non_admin_cannot_start_preview_or_restore_an_admin(): void
    {
        $customer = User::factory()->create();
        $another = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('customer-preview.start', $another))
            ->assertForbidden();

        $this->post(route('customer-preview.stop'))->assertForbidden();
        $this->assertAuthenticatedAs($customer);
    }

    public function test_preview_cannot_restore_an_admin_whose_access_was_revoked(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $customer))
            ->assertRedirect(route('account.index'));

        $admin->forceFill(['is_admin' => false])->save();

        $this->post(route('customer-preview.stop'))
            ->assertRedirect(route('account.login'))
            ->assertSessionMissing('customer_preview');

        $this->assertGuest();
    }

    public function test_admin_cannot_preview_other_admins_or_warehouse_staff(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $otherAdmin = User::factory()->create(['is_admin' => true]);
        $warehouse = User::factory()->create(['is_warehouse' => true]);

        $this->actingAs($admin)
            ->post(route('customer-preview.start', $otherAdmin))
            ->assertForbidden();

        $this->post(route('customer-preview.start', $warehouse))->assertForbidden();
        $this->post(route('customer-preview.start', $admin))->assertForbidden();

        $this->assertAuthenticatedAs($admin);
    }

    private function order(User $customer, array $overrides = []): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'first_name' => 'Preview',
            'phone' => '0102030405',
            'email' => $customer->email,
            'country' => 'France',
            'city' => 'Paris',
            'address' => 'Rue de Test 1',
            'items' => [['name' => 'Gel', 'quantity' => 1, 'unit_price' => 15, 'line_total' => 15]],
            'subtotal' => 15,
            'delivery_cost' => 5,
            'total_amount' => 20,
            'status' => 'shipped',
            'payment_status' => 'paid',
            ...$overrides,
        ]);
    }
}
