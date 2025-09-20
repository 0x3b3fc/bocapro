<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoicePdfService
{
    /**
     * Generate PDF for an invoice.
     */
    public function generatePdf(Invoice $invoice): string
    {
        // Load the invoice with all necessary relationships
        $invoice->load(['order.items.product', 'user']);

        // Generate PDF using DomPDF
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => true,
                'chroot' => public_path(),
            ]);

        // Generate filename
        $filename = 'invoice-'.$invoice->invoice_number.'.pdf';
        $path = 'invoices/'.$filename;

        // Store the PDF file
        Storage::disk('public')->put($path, $pdf->output());

        // Update invoice with PDF path
        $invoice->update(['pdf_path' => $path]);

        return storage_path('app/public/'.$path);
    }

    /**
     * Download PDF for an invoice.
     */
    public function downloadPdf(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        // Generate PDF if not exists or if invoice was updated
        if (! $invoice->pdf_path || ! Storage::disk('public')->exists($invoice->pdf_path) || $this->shouldRegeneratePdf($invoice)) {
            $this->generatePdf($invoice);
        }

        $filename = 'invoice-'.$invoice->invoice_number.'.pdf';

        return response()->download(
            storage_path('app/public/'.$invoice->pdf_path),
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]
        );
    }

    /**
     * Stream PDF for an invoice (view in browser).
     */
    public function streamPdf(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        // Load the invoice with all necessary relationships
        $invoice->load(['order.items.product', 'user']);

        // Generate PDF
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => true,
                'chroot' => public_path(),
            ]);

        $filename = 'invoice-'.$invoice->invoice_number.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Check if PDF should be regenerated.
     */
    private function shouldRegeneratePdf(Invoice $invoice): bool
    {
        if (! $invoice->pdf_path) {
            return true;
        }

        $pdfPath = storage_path('app/public/'.$invoice->pdf_path);

        if (! file_exists($pdfPath)) {
            return true;
        }

        // Regenerate if invoice was updated after PDF was created
        $pdfModified = filemtime($pdfPath);
        $invoiceUpdated = $invoice->updated_at?->timestamp ?? $invoice->created_at?->timestamp ?? time();

        return $invoiceUpdated > $pdfModified;
    }
}
