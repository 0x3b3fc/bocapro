<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Tests\BaseTestCase;

class ModelTest extends BaseTestCase
{
    public function test_product_model_has_correct_attributes(): void
    {
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 99.99,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->assertEquals('Test Product', $product->name);
        $this->assertEquals(99.99, $product->price);
        $this->assertEquals(10, $product->stock);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_featured);
    }

    public function test_product_instance_in_stock_method(): void
    {
        $outOfStockProduct = Product::factory()->create(['stock' => 0]);
        $inStockProduct = Product::factory()->create(['stock' => 5]);

        $this->assertFalse($outOfStockProduct->inStock());
        $this->assertTrue($inStockProduct->inStock());
    }

    public function test_product_can_decrease_stock(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $product->decreaseStock(3);

        $this->assertEquals(7, $product->fresh()->stock);
    }

    public function test_product_can_increase_stock(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $product->increaseStock(3);

        $this->assertEquals(8, $product->fresh()->stock);
    }

    public function test_cart_calculates_subtotal_correctly(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        $product1 = Product::factory()->create(['price' => 50.00]);
        $product2 = Product::factory()->create(['price' => 30.00]);

        $cart->addItem($product1, 2); // $100
        $cart->addItem($product2, 1); // $30

        $this->assertEquals(130.00, $cart->subtotal);
    }

    public function test_cart_counts_total_items(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        $product1 = Product::factory()->create();
        $product2 = Product::factory()->create();

        $cart->addItem($product1, 3);
        $cart->addItem($product2, 2);

        $this->assertEquals(5, $cart->total_items);
    }

    public function test_user_has_relationships(): void
    {
        $user = $this->getTestUser();

        // Test that relationships exist
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasOne::class, $user->cart());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->orders());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->interactions());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->aiRecommendations());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->transactions());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->invoices());
    }

    public function test_order_generates_unique_order_number(): void
    {
        $orderNumber = Order::generateOrderNumber();

        $this->assertStringStartsWith('ORD-', $orderNumber);
        $this->assertEquals(17, strlen($orderNumber)); // ORD- + 13 characters
    }

    public function test_order_marks_as_paid(): void
    {
        $order = Order::factory()->create([
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);

        $order->markAsPaid();

        $this->assertEquals('paid', $order->fresh()->payment_status);
        $this->assertEquals('processing', $order->fresh()->status);
    }

    public function test_order_marks_as_shipped(): void
    {
        $order = Order::factory()->create(['status' => 'processing']);

        $order->markAsShipped();

        $this->assertEquals('shipped', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);
    }

    public function test_order_calculates_total_items(): void
    {
        $order = Order::factory()->create();

        // Create order items
        $order->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Test Product 1',
            'product_price' => 50.00,
            'quantity' => 2,
            'total' => 100.00,
        ]);

        $order->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Test Product 2',
            'product_price' => 30.00,
            'quantity' => 3,
            'total' => 90.00,
        ]);

        $this->assertEquals(5, $order->total_items);
    }

    public function test_invoice_generates_unique_invoice_number(): void
    {
        $invoiceNumber = Invoice::generateInvoiceNumber();

        $this->assertStringStartsWith('INV-', $invoiceNumber);
        $this->assertStringContainsString(date('Ym'), $invoiceNumber);
    }

    public function test_invoice_can_check_if_paid(): void
    {
        $invoice = Invoice::factory()->create(['status' => 'paid']);
        $this->assertTrue($invoice->isPaid());

        $invoice = Invoice::factory()->create(['status' => 'draft']);
        $this->assertFalse($invoice->isPaid());
    }

    public function test_invoice_can_check_if_overdue(): void
    {
        $invoice = Invoice::factory()->create([
            'due_date' => now()->subDays(5),
            'status' => 'sent',
        ]);
        $this->assertTrue($invoice->isOverdue());

        $invoice = Invoice::factory()->create([
            'due_date' => now()->addDays(5),
            'status' => 'draft',
        ]);
        $this->assertFalse($invoice->isOverdue());

        // Paid invoices are never overdue
        $invoice = Invoice::factory()->create([
            'due_date' => now()->subDays(5),
            'status' => 'paid',
        ]);
        $this->assertFalse($invoice->isOverdue());
    }

    public function test_transaction_generates_unique_transaction_id(): void
    {
        $transaction = Transaction::factory()->create();

        $this->assertStringStartsWith('txn_', $transaction->transaction_id);
    }

    public function test_transaction_can_check_if_completed(): void
    {
        $transaction = Transaction::factory()->create(['status' => 'completed']);
        $this->assertTrue($transaction->isCompleted());

        $transaction = Transaction::factory()->create(['status' => 'pending']);
        $this->assertFalse($transaction->isCompleted());
    }
}
