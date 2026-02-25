<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialInvoice\AddExtraCostRequest;
use App\Http\Requests\FinancialInvoice\StoreFinancialInvoiceRequest;
use App\Http\Requests\FinancialInvoice\UpdateFinancialInvoiceStatusRequest;
use App\Models\ExtraService;
use App\Models\FinancialInvoice;
use App\Models\FinancialInvoiceItem;
use App\Models\Order;
use App\Models\User;
use App\Services\FinancialInvoiceBuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PDF;

class FinancialInvoiceController extends Controller
{
    public function index(Request $request, FinancialInvoiceBuilderService $builder)
    {
        $perPage = (int) $request->get('per_page', 20);
        $invoices = $builder->listInvoices($request->all(), $perPage);

        $invoices->load('items.extraService', 'client.bankAccount');

        return response()->json([
            'message' => 'Hesab-fakturalar uğurla gətirildi.',
            'data'    => $invoices,
            'status'  => 'success',
        ]);
    }

    public function store(StoreFinancialInvoiceRequest $request)
    {
        $validated = $request->validated();
        $clientId = $validated['client_id'];

        $clients = $clientId === 'all'
            ? User::where('is_deleted', 0)->where('type', 'corporate')->get()
            : User::where('id', (int) $clientId)->get();

        $invoices = [];

        DB::transaction(function () use ($clients, $validated, &$invoices) {

            $vatPercent = getVatPercentage();

            foreach ($clients as $client) {

                $orders = Order::where('user_id', $client->id)
                    ->where('is_invoiced', 0)
                    ->where(function ($q) {
                        $q->leftJoin('payment_method_translations as pmt', function ($join) {
                            $join->on('pmt.payment_method_id', '=', 'orders.payment_method_id')
                                ->where('pmt.lang_code', app()->getLocale());
                        })
                            ->where(function ($query) {
                                $query->whereNull('orders.payment_method_id')
                                    ->orWhere('pmt.name', 'Hesab-faktura');
                            });
                    })
                    ->get();

                if ($orders->isEmpty()) {
                    continue;
                }

                $clientName = $client->company_name ?? $client->name ?? 'Müştəri #' . $client->id;

                $invoice = FinancialInvoice::create([
                    'client_id'      => $client->id,
                    'client_name'    => $clientName,
                    'invoice_number' => generateInvoiceNumber(),
                    'status'         => 'unpaid',
                    'period_start'   => $validated['period_start'] ?? null,
                    'period_end'     => $validated['period_end'] ?? null,
                    'due_date'       => $validated['due_date'] ?? null,
                    'payment_method' => $validated['payment_method'] ?? null,
                    'notes'          => $validated['notes'] ?? null,
                    'created_by'     => auth()->id(),
                ]);

                foreach ($orders as $order) {

                    $baseAmount = (float) $order->price;
                    $vatAmount = round($baseAmount * ($vatPercent / 100), 2);
                    $amountWithVat = $baseAmount + $vatAmount;

                    FinancialInvoiceItem::create([
                        'financial_invoice_id' => $invoice->id,
                        'order_id'             => $order->id,
                        'service_type'         => 'order',
                        'description'          => 'Göndəriş xidməti (Order #' . $order->id . ')',
                        'from_name'            => $order->sender_name,
                        'from_address'         => $order->sender_address,
                        'from_phone'           => $order->sender_phone,
                        'from_email'           => $order->sender_email,
                        'to_name'              => $order->receiver_name,
                        'to_address'           => $order->receiver_address,
                        'to_phone'             => $order->receiver_phone,
                        'to_email'             => $order->receiver_email,
                        'waybill_number'       => $order->barcode,
                        'pickup_at'            => $order->created_at,
                        'delivered_at'         => $order->delivery_date
                            ? now()->setDateFrom($order->delivery_date)
                            : null,
                        'amount_without_vat'   => $baseAmount,
                        'vat_amount'           => $vatAmount,
                        'amount_with_vat'      => $amountWithVat,
                    ]);

                    $extraServices = DB::table('order_extra_service')
                        ->join('extra_services', 'order_extra_service.extra_service_id', '=', 'extra_services.id')
                        ->join('extra_service_translations as est', function ($join) {
                            $join->on('extra_services.id', '=', 'est.extra_service_id')
                                ->where('est.locale', app()->getLocale());
                        })
                        ->where('order_extra_service.order_id', $order->id)
                        ->select(['extra_services.price', 'est.name'])
                        ->get();

                    foreach ($extraServices as $extra) {
                        FinancialInvoiceItem::create([
                            'financial_invoice_id' => $invoice->id,
                            'order_id'             => $order->id,
                            'service_type'         => 'extra',
                            'description'          => 'Əlavə xidmət: ' . $extra->name,
                            'from_name'            => $order->sender_name,
                            'from_address'         => $order->sender_address,
                            'from_phone'           => $order->sender_phone,
                            'from_email'           => $order->sender_email,
                            'to_name'              => $order->receiver_name,
                            'to_address'           => $order->receiver_address,
                            'to_phone'             => $order->receiver_phone,
                            'to_email'             => $order->receiver_email,
                            'waybill_number'       => $order->barcode,
                            'pickup_at'            => $order->created_at,
                            'delivered_at'         => $order->delivery_date
                                ? now()->setDateFrom($order->delivery_date)
                                : null,
                            'amount_without_vat'   => $extra->price,
                            'vat_amount'           => 0,
                            'amount_with_vat'      => $extra->price,
                        ]);
                    }

                    $order->update(['is_invoiced' => 1]);
                }

                $invoice->recalcTotals();

                $invoices[] = $invoice->load([
                    'items' => function ($q) {
                        $q->select(
                            'id',
                            'financial_invoice_id',
                            'order_id',
                            'service_type',
                            'description',
                            'amount_without_vat',
                            'vat_amount',
                            'amount_with_vat',
                            'waybill_number',
                            'pickup_at',
                            'delivered_at'
                        );
                    },
                    'items.order:id,invoice_number,sender_name,receiver_name',
                ]);
            }
        });

        $companySettings = [
            'company_name' => setting('company_name'),
            'voen'         => setting('company_voen'),
            'address'      => setting('company_address'),
            'phone'        => setting('company_phone'),
            'email'        => setting('company_email'),
        ];

        return response()->json([
            'message' => $clientId === 'all'
                ? 'Bütün şirkətlər üçün fakturalar yaradıldı.'
                : 'Hesab-faktura uğurla yaradıldı.',
            'data' => [
                'invoices' => $invoices,
                'company'  => $companySettings,
            ],
            'status' => 'success',
        ], 201);
    }

    public function addExtraCost(AddExtraCostRequest $request, FinancialInvoice $financialInvoice)
    {
        $vatPercent = getVatPercentage();

        $extraService = $request->filled('extra_service_id')
            ? ExtraService::findOrFail($request->input('extra_service_id'))
            : null;

        $amountWithoutVat = $extraService
            ? (float) $extraService->price
            : (float) $request->input('amount_without_vat');

        $description = $extraService
            ? $extraService->name
            : $request->input('description');

        $vatAmount = round($amountWithoutVat * ($vatPercent / 100), 2);
        $amountWithVat = $amountWithoutVat + $vatAmount;

        $orderId = $request->input('order_id', null);

        $item = FinancialInvoiceItem::create([
            'financial_invoice_id' => $financialInvoice->id,
            'order_id'             => $orderId,
            'service_type'         => 'extra',
            'extra_service_id'     => $extraService?->id,
            'description'          => $description,
            'amount_without_vat'   => $amountWithoutVat,
            'vat_amount'           => $vatAmount,
            'amount_with_vat'      => $amountWithVat,
        ]);

        $financialInvoice->recalcTotals();

        return response()->json([
            'message' => 'Əlavə xərc uğurla əlavə edildi.',
            'data' => $item,
            'status' => 'success',
        ], 201);
    }

    public function show(FinancialInvoice $financialInvoice)
    {
        $financialInvoice->load('items.extraService', 'client.bankAccount', 'items.order.deliveryType.translations');

        return response()->json([
            'message' => 'Hesab-faktura detalları uğurla gətirildi.',
            'data'    => $financialInvoice,
            'status'  => 'success',
        ]);
    }

    public function updateStatus(UpdateFinancialInvoiceStatusRequest $request, FinancialInvoice $financialInvoice)
    {
        $newStatus = $request->string('status');
        $oldStatus = $financialInvoice->status;

        if ($oldStatus === $newStatus) {
            return response()->json([
                'message' => 'Bu status artıq təyin olunub.',
                'data'    => $financialInvoice->only(['id', 'invoice_number', 'status', 'paid_at']),
                'status'  => 'info',
            ], 200);
        }

        if ($newStatus === 'paid') {
            $financialInvoice->update([
                'status'  => 'paid',
                'paid_at' => now(),
            ]);
        } else {
            $financialInvoice->update([
                'status'  => $newStatus,
                'paid_at' => null,
            ]);
        }

        $financialInvoice->refresh();

        Log::info('Hesab-fakturanın statusu admin tərəfindən yeniləndi.', [
            'invoice_id' => $financialInvoice->id,
            'invoice_no' => $financialInvoice->invoice_number,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'paid_at'    => $financialInvoice->paid_at,
        ]);

        return response()->json([
            'message' => 'Status uğurla yeniləndi.',
            'data'    => $financialInvoice->only(['id', 'invoice_number', 'status', 'paid_at']),
            'status'  => 'success',
        ]);
    }

    public function export($id, Request $request)
    {
        $format = $request->query('format', 'pdf');
        $invoice = FinancialInvoice::with(['items.order', 'items.extraService'])->findOrFail($id);

        $allowed = ['pdf', 'excel'];
        if (!in_array($format, $allowed)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid format'
            ], 400);
        }

        $rows = [];
        $grouped = $invoice->items->groupBy('order_id');

        foreach ($grouped as $orderId => $items) {
            $mainService = $items->firstWhere('service_type', '!=', 'extra');
            $extraServices = $items->where('service_type', 'extra');

            if ($mainService) {
                $rows[] = [
                    'Xidmət' => $mainService->description,
                    'Məbləğ (AZN)' => number_format($mainService->amount_with_vat, 2),
                ];
            }

            if ($extraServices->count() > 0) {
                $names = $extraServices->pluck('description')->implode(', ');
                $sum = $extraServices->sum('amount_with_vat');

                $rows[] = [
                    'Xidmət' => "Əlavə xidmətlər ($names)",
                    'Məbləğ (AZN)' => number_format($sum, 2),
                ];
            }
        }

        if ($format === 'pdf') {
            $html = '
        <html lang="az">
        <head>
            <meta charset="UTF-8">
            <style>
                body {
                    font-family: "DejaVu Sans", sans-serif;
                    font-size: 12px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                }
                th, td {
                    border: 1px solid #000;
                    padding: 6px;
                }
                th {
                    background: #f2f2f2;
                    text-align: left;
                }
                td:last-child, th:last-child {
                    text-align: right;
                }
            </style>
        </head>
        <body>';

            $html .= '<h2>Hesab-Faktura: ' . e($invoice->invoice_number) . '</h2>';
            $html .= '<p><strong>Müştəri:</strong> ' . e($invoice->client_name) . '</p>';
            $html .= '<p><strong>Dövür:</strong> ' . e($invoice->period_start) . ' - ' . e($invoice->period_end) . '</p>';
            $html .= '<br><table><tr><th>Xidmət</th><th>Məbləğ (AZN)</th></tr>';

            foreach ($rows as $row) {
                $html .= '<tr>
                <td>' . e($row['Xidmət']) . '</td>
                <td>' . e($row['Məbləğ (AZN)']) . '</td>
            </tr>';
            }

            $html .= '<tr>
            <td style="text-align:right;"><strong>Cəmi:</strong></td>
            <td><strong>' . number_format($invoice->total_with_vat, 2) . ' AZN</strong></td>
        </tr>';

            $html .= '</table></body></html>';

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait');
            return response()->streamDownload(
                fn() => print($pdf->output()),
                $invoice->invoice_number . '.pdf'
            );
        }

        if ($format === 'excel') {
            return Excel::download(new \App\Exports\FinancialInvoiceExport($invoice, $rows), $invoice->invoice_number . '.xlsx');
        }
    }

    public function savePdf(Request $request)
    {
        $invoice = FinancialInvoice::findOrFail($request->input('invoice_id'));

        if ($request->hasFile('pdf_file')) {

            $file = $request->file('pdf_file');

            $fileName = 'invoice_' . $invoice->id . '.pdf';
            $filePath = 'financial_invoices/' . $fileName;

            Storage::disk('public')->putFileAs('financial_invoices', $file, $fileName);

            $invoice->update([
                'pdf_path' => $filePath
            ]);

            return response()->json([
                'status'  => 'success',
                'pdf_url' => asset('storage/' . $filePath),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'PDF file not sent'
        ], 400);
    }

    public function userPdf($id)
    {
        $invoice = FinancialInvoice::findOrFail($id);

        if (!$invoice->pdf_path) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu invoice üçün PDF yaradılmayıb!'
            ], 404);
        }

        if (!Storage::disk('public')->exists($invoice->pdf_path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'PDF fayl tapılmadı! Path: ' . $invoice->pdf_path
            ], 404);
        }

        $fullPath = Storage::disk('public')->path($invoice->pdf_path);

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($invoice->pdf_path) . '"'
        ]);
    }

    public function destroy(FinancialInvoice $financialInvoice)
    {
        $financialInvoice->items()->delete();

        $financialInvoice->delete();

        return response()->json([
            'message' => 'Hesab-faktura uğurla silindi.',
            'status'  => 'success'
        ]);
    }

}
