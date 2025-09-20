<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Str;

class FinancialService
{
    /**
     * Create a transaction record for a successful payment.
     */
    public function createTransactionForOrder(Order $order, string $paymentIntentId, array $paymentDetails = []): Transaction
    {
        return Transaction::create([
            'transaction_id' => 'txn_'.Str::random(16),
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'payment_method' => $paymentDetails['payment_method'] ?? 'card',
            'gateway_transaction_id' => $paymentIntentId,
            'type' => 'payment',
            'status' => 'completed',
            'amount' => $order->total,
            'currency' => 'USD',
            'gateway_response' => $paymentDetails,
            'metadata' => [
                'order_number' => $order->order_number,
                'note' => "Payment for order #{$order->order_number}",
            ],
            'processed_at' => now(),
        ]);
    }

    /**
     * Create an invoice for an order.
     */
    public function createInvoiceForOrder(Order $order): Invoice
    {
        // Generate unique invoice number
        $invoiceNumber = $this->generateInvoiceNumber();

        // Calculate tax amount (8.5% as used in OrderService)
        $subtotal = $order->subtotal ?? ($order->total / 1.085);
        $taxAmount = $order->total - $subtotal;

        // Prepare line items from order items
        $lineItems = $order->items->map(function ($item) {
            if (! $item->product) {
                return null;
            }

            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->product->price,
                'total' => $item->product->price * $item->quantity,
            ];
        })->filter()->values()->toArray();

        // Prepare billing address
        $billingAddress = [
            'name' => $order->shipping_name,
            'email' => $order->shipping_email,
            'phone' => $order->shipping_phone,
            'address' => $order->shipping_address,
            'city' => $order->shipping_city,
            'state' => $order->shipping_state,
            'zip' => $order->shipping_zip,
            'country' => $order->shipping_country ?? 'US',
        ];

        return Invoice::create([
            'invoice_number' => $invoiceNumber,
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'status' => $order->payment_status === 'paid' ? 'paid' : 'sent',
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount_amount' => 0.00,
            'total_amount' => $order->total,
            'currency' => 'USD',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'paid_date' => $order->payment_status === 'paid' ? now() : null,
            'billing_address' => json_encode($billingAddress),
            'line_items' => json_encode($lineItems),
            'notes' => "Invoice for order #{$order->order_number}",
            'terms' => 'Payment is due within 30 days of invoice date.',
        ]);
    }

    /**
     * Create a refund transaction.
     */
    public function createRefundTransaction(Order $order, float $refundAmount, string $refundReason = '', array $gatewayDetails = []): Transaction
    {
        return Transaction::create([
            'transaction_id' => 'rfnd_'.Str::random(16),
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'payment_method' => 'refund',
            'gateway_transaction_id' => $gatewayDetails['refund_id'] ?? null,
            'type' => 'refund',
            'status' => 'completed',
            'amount' => $refundAmount,
            'currency' => 'USD',
            'gateway_response' => $gatewayDetails,
            'metadata' => [
                'order_number' => $order->order_number,
                'note' => $refundReason ?: "Refund for order #{$order->order_number}",
            ],
            'processed_at' => now(),
        ]);
    }

    /**
     * Handle complete order financial processing.
     * Creates both transaction and invoice records.
     */
    public function processOrderCompletion(Order $order, string $paymentIntentId, array $paymentDetails = []): array
    {
        $results = [];

        try {
            // Create transaction record
            $transaction = $this->createTransactionForOrder($order, $paymentIntentId, $paymentDetails);
            $results['transaction'] = $transaction;

            // Create invoice record
            $invoice = $this->createInvoiceForOrder($order);
            $results['invoice'] = $invoice;

            logger()->info("Financial records created for order #{$order->order_number}", [
                'order_id' => $order->id,
                'transaction_id' => $transaction->id,
                'invoice_id' => $invoice->id,
            ]);

        } catch (\Exception $e) {
            logger()->error("Failed to create financial records for order #{$order->order_number}: ".$e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $results;
    }

    /**
     * Generate a unique invoice number.
     */
    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $year = now()->year;
        $month = now()->format('m');

        // Get the last invoice number for this month
        $lastInvoice = Invoice::where('invoice_number', 'like', "{$prefix}-{$year}{$month}-%")
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($lastInvoice) {
            // Extract the sequence number and increment it
            $lastNumber = (int) substr($lastInvoice->invoice_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('%s-%s%s-%04d', $prefix, $year, $month, $nextNumber);
    }
}
