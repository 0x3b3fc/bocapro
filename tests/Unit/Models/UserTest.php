<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserInteraction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\BaseTestCase;

/**
 * Comprehensive User Model Tests
 *
 * Tests all User model functionality including:
 * - Authentication
 * - Relationships
 * - Roles and permissions
 * - Business logic methods
 * - Validation
 * - Security features
 */
final class UserTest extends BaseTestCase
{
    use RefreshDatabase;

    public function test_user_creation_with_all_attributes(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'email_verified_at' => now(),
            'is_admin' => false,
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'is_admin' => false,
        ]);

        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals('john@example.com', $user->email);
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => 'plaintext']);

        $this->assertTrue(Hash::check('plaintext', $user->password));
        $this->assertNotEquals('plaintext', $user->password);
    }

    public function test_user_admin_role(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->assertTrue($admin->is_admin);
        $this->assertFalse($regularUser->is_admin);
    }

    public function test_user_has_cart_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasOne::class, $user->cart());

        // Cart is automatically created when accessed
        $cart = $user->cart;
        $this->assertInstanceOf(Cart::class, $cart);
        $this->assertEquals($user->id, $cart->user_id);
    }

    public function test_user_has_orders_relationship(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->orders());
        $this->assertCount(1, $user->orders);
        $this->assertEquals($order->id, $user->orders->first()->id);
    }

    public function test_user_has_interactions_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->interactions());
    }

    public function test_user_has_ai_recommendations_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->aiRecommendations());
    }

    public function test_user_has_transactions_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->transactions());
    }

    public function test_user_has_invoices_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->invoices());
    }

    public function test_user_email_verification(): void
    {
        $unverifiedUser = User::factory()->unverified()->create();
        $verifiedUser = User::factory()->create();

        $this->assertNull($unverifiedUser->email_verified_at);
        $this->assertNotNull($verifiedUser->email_verified_at);

        $this->assertFalse($unverifiedUser->hasVerifiedEmail());
        $this->assertTrue($verifiedUser->hasVerifiedEmail());
    }

    public function test_user_remember_token(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->remember_token);

        $user->setRememberToken('test-token');

        $this->assertEquals('test-token', $user->remember_token);
    }

    public function test_user_timestamps(): void
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->created_at);
        $this->assertNotNull($user->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $user->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $user->updated_at);
    }

    public function test_user_fillable_attributes(): void
    {
        $attributes = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'is_admin' => true,
        ];

        $user = User::create($attributes);

        $this->assertEquals('Jane Doe', $user->name);
        $this->assertEquals('jane@example.com', $user->email);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertTrue($user->is_admin);
    }

    public function test_user_hidden_attributes(): void
    {
        $user = User::factory()->create(['password' => 'secret', 'remember_token' => 'token']);

        $userArray = $user->toArray();

        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
    }

    public function test_user_casts(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => '2023-01-01 12:00:00',
            'is_admin' => 1,
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $user->email_verified_at);
        $this->assertIsBool($user->is_admin);
        $this->assertTrue($user->is_admin);
    }

    public function test_user_admin_scope(): void
    {
        // Clear existing users for this test
        User::query()->delete();

        User::factory()->count(3)->create(['is_admin' => true]);
        User::factory()->count(5)->create(['is_admin' => false]);

        $admins = User::admin()->get();

        $this->assertCount(3, $admins);
        foreach ($admins as $admin) {
            $this->assertTrue($admin->is_admin);
        }
    }

    public function test_user_regular_scope(): void
    {
        // Clear existing users for this test
        User::query()->delete();

        User::factory()->count(2)->create(['is_admin' => true]);
        User::factory()->count(4)->create(['is_admin' => false]);

        $regularUsers = User::regular()->get();

        $this->assertCount(4, $regularUsers);
        foreach ($regularUsers as $user) {
            $this->assertFalse($user->is_admin);
        }
    }

    public function test_user_verified_scope(): void
    {
        // Clear existing users for this test
        User::query()->delete();

        User::factory()->count(3)->create(['email_verified_at' => now()]);
        User::factory()->count(2)->unverified()->create();

        $verifiedUsers = User::verified()->get();

        $this->assertCount(3, $verifiedUsers);
        foreach ($verifiedUsers as $user) {
            $this->assertNotNull($user->email_verified_at);
        }
    }

    public function test_user_email_uniqueness(): void
    {
        User::factory()->create(['email' => 'unique@example.com']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        User::factory()->create(['email' => 'unique@example.com']);
    }

    public function test_user_can_be_soft_deleted(): void
    {
        $user = User::factory()->create();
        $userId = $user->id;

        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $userId]);
        $this->assertNull(User::find($userId));
        $this->assertNotNull(User::withTrashed()->find($userId));
    }

    public function test_user_full_name_accessor(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
        ]);

        $this->assertEquals('John Doe', $user->full_name);
        $this->assertEquals('John Doe', $user->name); // Same as name in this case
    }

    public function test_user_initials_accessor(): void
    {
        $user = User::factory()->create(['name' => 'John Doe']);

        $this->assertEquals('JD', $user->initials);
    }

    public function test_user_avatar_url_accessor(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);

        $expectedGravatar = 'https://www.gravatar.com/avatar/'.md5(strtolower(trim('test@example.com'))).'?d=mp&s=200';
        $this->assertEquals($expectedGravatar, $user->avatar_url);
    }

    public function test_user_has_made_purchase_method(): void
    {
        $userWithPurchase = User::factory()->create();
        $userWithoutPurchase = User::factory()->create();

        Order::factory()->create([
            'user_id' => $userWithPurchase->id,
            'status' => 'delivered',
        ]);

        $this->assertTrue($userWithPurchase->hasMadePurchase());
        $this->assertFalse($userWithoutPurchase->hasMadePurchase());
    }

    public function test_user_total_spent_method(): void
    {
        $user = User::factory()->create();

        Order::factory()->create([
            'user_id' => $user->id,
            'total' => 100.00,
            'status' => 'delivered',
        ]);

        Order::factory()->create([
            'user_id' => $user->id,
            'total' => 250.00,
            'status' => 'delivered',
        ]);

        // Pending order should not count
        Order::factory()->create([
            'user_id' => $user->id,
            'total' => 50.00,
            'status' => 'pending',
        ]);

        $this->assertEquals(350.00, $user->totalSpent());
    }

    public function test_user_order_count_method(): void
    {
        $user = User::factory()->create();

        Order::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => 'delivered',
        ]);

        Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $this->assertEquals(4, $user->orderCount());
        $this->assertEquals(3, $user->completedOrderCount());
    }

    public function test_user_is_premium_customer_method(): void
    {
        $premiumUser = User::factory()->create();
        $regularUser = User::factory()->create();

        // Create orders totaling over $1000 for premium status
        Order::factory()->create([
            'user_id' => $premiumUser->id,
            'total' => 600.00,
            'status' => 'delivered',
        ]);

        Order::factory()->create([
            'user_id' => $premiumUser->id,
            'total' => 500.00,
            'status' => 'delivered',
        ]);

        Order::factory()->create([
            'user_id' => $regularUser->id,
            'total' => 50.00,
            'status' => 'delivered',
        ]);

        $this->assertTrue($premiumUser->isPremiumCustomer());
        $this->assertFalse($regularUser->isPremiumCustomer());
    }

    public function test_user_can_access_admin_panel(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $regular = User::factory()->create(['is_admin' => false]);

        $this->assertTrue($admin->canAccessAdminPanel());
        $this->assertFalse($regular->canAccessAdminPanel());
    }

    public function test_user_performance_with_relationships(): void
    {
        $user = User::factory()->create();

        $startTime = microtime(true);

        // Create related data
        Order::factory()->count(10)->create(['user_id' => $user->id]);
        UserInteraction::factory()->count(20)->create(['user_id' => $user->id]);
        Transaction::factory()->count(5)->create(['user_id' => $user->id]);

        $endTime = microtime(true);
        $duration = $endTime - $startTime;

        $this->assertLessThan(2, $duration, 'Creating user relationships should be fast');

        // Test eager loading performance
        $queryStart = microtime(true);
        $userWithRelations = User::with(['orders', 'interactions', 'transactions'])->find($user->id);
        $queryEnd = microtime(true);
        $queryDuration = $queryEnd - $queryStart;

        $this->assertLessThan(0.5, $queryDuration, 'Eager loading should be fast');
        $this->assertCount(10, $userWithRelations->orders);
        $this->assertCount(20, $userWithRelations->interactions);
        $this->assertCount(5, $userWithRelations->transactions);
    }

    public function test_user_factory_states(): void
    {
        $admin = User::factory()->admin()->create();
        $unverified = User::factory()->unverified()->create();

        $this->assertTrue($admin->is_admin);
        $this->assertNull($unverified->email_verified_at);
    }

    public function test_user_search_functionality(): void
    {
        // Clear existing users for this test
        User::query()->delete();

        User::factory()->create(['name' => 'John Smith', 'email' => 'john@example.com']);
        User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        User::factory()->create(['name' => 'Bob Johnson', 'email' => 'bob@test.com']);

        $johnResults = User::where('name', 'like', '%John%')->get();
        $exampleResults = User::where('email', 'like', '%example.com%')->get();

        $this->assertCount(2, $johnResults); // John Smith and Bob Johnson
        $this->assertCount(2, $exampleResults); // john@ and jane@
    }
}
