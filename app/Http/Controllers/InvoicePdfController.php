<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoicePdfService;

class InvoicePdfController extends Controller
{
    public function __construct(
        private InvoicePdfService $pdfService
    ) {}

    /**
     * Download invoice PDF.
     */
    public function download(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        // Check if user has access to this invoice
        $user = auth()->user();
        if (! $user || ($invoice->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403, 'Unauthorized access to invoice');
        }

        return $this->pdfService->downloadPdf($invoice);
    }

    /**
     * Stream invoice PDF for viewing in browser.
     */
    public function stream(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        // Check if user has access to this invoice
        $user = auth()->user();
        if (! $user || ($invoice->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403, 'Unauthorized access to invoice');
        }

        return $this->pdfService->streamPdf($invoice);
    }
}
