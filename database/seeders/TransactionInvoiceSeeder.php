<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinancialService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TransactionInvoiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $financialService = new FinancialService;

        // Get existing paid orders that don't have transactions/invoices yet
        $paidOrders = Order::where('payment_status', 'paid')
            ->whereDoesntHave('transactions')
            ->whereDoesntHave('invoices')
            ->with('user', 'items.product')
            ->get();

        foreach ($paidOrders as $order) {
            try {
                // Create transaction and invoice for existing paid orders
                $financialService->processOrderCompletion(
                    $order,
                    $order->stripe_payment_intent_id ?? 'pi_sample_'.Str::random(16),
                    [
                        'payment_method' => 'card',
                        'payment_intent_id' => $order->stripe_payment_intent_id ?? 'pi_sample_'.Str::random(16),
                        'seeded_at' => now()->toISOString(),
                        'note' => 'Seeded financial records for existing order',
                    ]
                );

                $this->command->info("Created financial records for order #{$order->order_number}");
            } catch (\Exception $e) {
                $this->command->error("Failed to create financial records for order #{$order->order_number}: ".$e->getMessage());
            }
        }

        // If no paid orders exist, create some sample data
        if ($paidOrders->isEmpty()) {
            $this->command->info('No existing paid orders found. Creating sample data...');
            $this->createSampleData($financialService);
        }
    }

    private function createSampleData(FinancialService $financialService): void
    {
        // Create some sample transactions for testing
        $sampleTransactions = [
            [
                'transaction_id' => 'txn_'.Str::random(16),
                'order_id' => null, // Will be created separately if needed
                'user_id' => User::first()?->id ?? 1,
                'payment_method' => 'card',
                'gateway_transaction_id' => 'pi_sample_'.Str::random(16),
                'type' => 'payment',
                'status' => 'completed',
                'amount' => 99.99,
                'currency' => 'USD',
                'gateway_response' => [
                    'payment_method' => 'card',
                    'brand' => 'visa',
                    'last4' => '4242',
                    'seeded' => true,
                ],
                'metadata' => [
                    'note' => 'Sample transaction for testing dashboard',
                    'seeded' => true,
                ],
                'processed_at' => now(),
            ],
            [
                'transaction_id' => 'txn_'.Str::random(16),
                'order_id' => null,
                'user_id' => User::first()?->id ?? 1,
                'payment_method' => 'card',
                'gateway_transaction_id' => 'pi_sample_'.Str::random(16),
                'type' => 'payment',
                'status' => 'failed',
                'amount' => 149.50,
                'currency' => 'USD',
                'gateway_response' => [
                    'error' => 'Your card was declined.',
                    'seeded' => true,
                ],
                'metadata' => [
                    'note' => 'Sample failed transaction for testing',
                    'seeded' => true,
                ],
                'failure_reason' => 'Your card was declined.',
            ],
            [
                'transaction_id' => 'rfnd_'.Str::random(16),
                'order_id' => null,
                'user_id' => User::first()?->id ?? 1,
                'payment_method' => 'refund',
                'gateway_transaction_id' => 're_sample_'.Str::random(16),
                'type' => 'refund',
                'status' => 'completed',
                'amount' => 25.00,
                'currency' => 'USD',
                'gateway_response' => [
                    'refund_reason' => 'requested_by_customer',
                    'seeded' => true,
                ],
                'metadata' => [
                    'note' => 'Sample refund transaction',
                    'seeded' => true,
                ],
                'processed_at' => now(),
            ],
        ];

        foreach ($sampleTransactions as $transactionData) {
            Transaction::create($transactionData);
            $this->command->info("Created sample transaction: {$transactionData['transaction_id']}");
        }

        // Create sample invoices
        $sampleInvoices = [
            [
                'invoice_number' => 'INV-'.now()->format('Ym').'-0001',
                'order_id' => null,
                'user_id' => User::first()?->id ?? 1,
                'status' => 'paid',
                'subtotal' => 92.59,
                'tax_amount' => 7.40,
                'discount_amount' => 0.00,
                'total_amount' => 99.99,
                'currency' => 'USD',
                'issue_date' => now(),
                'due_date' => now()->addDays(30),
                'paid_date' => now(),
                'billing_address' => json_encode([
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'address' => '123 Main St',
                    'city' => 'New York',
                    'state' => 'NY',
                    'zip' => '10001',
                ]),
                'line_items' => json_encode([
                    [
                        'product_name' => 'Sample Product',
                        'quantity' => 1,
                        'unit_price' => 92.59,
                        'total' => 92.59,
                    ],
                ]),
                'notes' => 'Sample paid invoice for testing',
                'terms' => 'Payment is due within 30 days of invoice date.',
            ],
            [
                'invoice_number' => 'INV-'.now()->format('Ym').'-0002',
                'order_id' => null,
                'user_id' => User::first()?->id ?? 1,
                'status' => 'overdue',
                'subtotal' => 137.79,
                'tax_amount' => 11.71,
                'discount_amount' => 0.00,
                'total_amount' => 149.50,
                'currency' => 'USD',
                'issue_date' => now()->subDays(45),
                'due_date' => now()->subDays(15),
                'paid_date' => null,
                'billing_address' => json_encode([
                    'name' => 'Jane Smith',
                    'email' => 'jane@example.com',
                    'address' => '456 Oak Ave',
                    'city' => 'Los Angeles',
                    'state' => 'CA',
                    'zip' => '90210',
                ]),
                'line_items' => json_encode([
                    [
                        'product_name' => 'Premium Product',
                        'quantity' => 1,
                        'unit_price' => 137.79,
                        'total' => 137.79,
                    ],
                ]),
                'notes' => 'Sample overdue invoice for testing',
                'terms' => 'Payment is due within 30 days of invoice date.',
            ],
        ];

        foreach ($sampleInvoices as $invoiceData) {
            Invoice::create($invoiceData);
            $this->command->info("Created sample invoice: {$invoiceData['invoice_number']}");
        }
    }
}
