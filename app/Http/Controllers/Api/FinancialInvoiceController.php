<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFinancialInvoiceRequest;
use App\Http\Requests\UpdateFinancialInvoiceStatusRequest;
use App\Http\Requests\AddExtraCostRequest;
use App\Models\FinancialInvoice;
use App\Models\FinancialInvoiceItem;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FinancialInvoiceExport;
use App\Models\User;
use App\Services\FinancialInvoiceBuilderService;
use PDF;

class FinancialInvoiceController extends Controller
{
    public function index(Request $request, FinancialInvoiceBuilderService $builder)
    {
        $perPage = (int) $request->get('per_page', 20);
        $invoices = $builder->listInvoices($request->all(), $perPage);

        Log::info('Hesab-faktura siyahısı gətirildi.', [
            'istifadəçi' => optional($request->user())->id,
            'filterlər' => $request->all(),
            'total' => $invoices->total(),
        ]);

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
        $ordersCollection = collect();

        $clients = [];

        if ($clientId === 'all') {
            $clients = User::where('is_deleted', 0)->get();
        } else {
            $clients = User::where('id', (int)$clientId)->get();
        }

        $invoices = [];

        DB::transaction(function () use ($clients, $validated, &$invoices, $request) {
            $vatPercent = getVatPercentage();

            foreach ($clients as $client) {
                $orderQuery = Order::query()->where('user_id', $client->id);

                if (!empty($validated['period_start'])) {
                    $orderQuery->whereDate('created_at', '>=', $validated['period_start']);
                }
                if (!empty($validated['period_end'])) {
                    $orderQuery->whereDate('created_at', '<=', $validated['period_end']);
                }
                if (!empty($validated['order_ids'])) {
                    $orderQuery->whereIn('id', $validated['order_ids']);
                }

                $orderQuery->where('price', '>', 0);

                $orders = $orderQuery->get();

                if ($orders->isEmpty()) {
                    Log::notice('Faktura yaradılmadı: uyğun sifariş tapılmadı.', [
                        'client_id' => $client->id,
                        'period' => [$validated['period_start'] ?? null, $validated['period_end'] ?? null],
                    ]);
                    continue;
                }

                $first = $orders->first();
                $clientName = $first->company_name ?: $first->sender_name;

                $invoice = FinancialInvoice::create([
                    'client_id'      => $client->id,
                    'client_name'    => $clientName,
                    'invoice_number' => generateInvoiceNumber(),
                    'period_start'   => $validated['period_start'] ?? null,
                    'period_end'     => $validated['period_end'] ?? null,
                    'due_date'       => $validated['due_date'] ?? null,
                    'status'         => 'unpaid',
                    'payment_method' => $validated['payment_method'] ?? null,
                    'currency'       => 'AZN',
                    'created_by'     => optional($request->user())->id,
                    'notes'          => $validated['notes'] ?? null,
                ]);

                foreach ($orders as $o) {
                    $amountWithoutVat = (float) $o->price;
                    $vatAmount        = round($amountWithoutVat * ($vatPercent / 100), 2);
                    $amountWithVat    = $amountWithoutVat + $vatAmount;

                    FinancialInvoiceItem::create([
                        'financial_invoice_id' => $invoice->id,
                        'order_id'             => $o->id,
                        'service_type'         => $o->delivery_type,
                        'description'          => 'Göndəriş xidməti (Order #' . $o->id . ')',
                        'from_name'            => $o->sender_name,
                        'from_address'         => $o->sender_address,
                        'from_phone'           => $o->sender_phone,
                        'from_email'           => $o->sender_email,
                        'to_name'              => $o->receiver_name,
                        'to_address'           => $o->receiver_address,
                        'to_phone'             => $o->receiver_phone,
                        'to_email'             => $o->receiver_email,
                        'waybill_number'       => (string)$o->id,
                        'pickup_at'            => $o->created_at,
                        'delivered_at'         => $o->delivery_date ? now()->setDateFrom($o->delivery_date) : null,
                        'amount_without_vat'   => $amountWithoutVat,
                        'vat_amount'           => $vatAmount,
                        'amount_with_vat'      => $amountWithVat,
                    ]);
                }

                $invoice->recalcTotals();

                Log::info('Hesab-faktura yaradıldı.', [
                    'invoice_id'   => $invoice->id,
                    'invoice_no'   => $invoice->invoice_number,
                    'client_id'    => $invoice->client_id,
                    'client_name'  => $invoice->client_name,
                    'item_count'   => $invoice->items()->count(),
                    'vat_percent'  => $vatPercent,
                ]);

                $invoices[] = $invoice->load('items');
            }
        });

        $message = $clientId === 'all' ? 'Bütün müştərilər üçün fakturalar yaradıldı.' : 'Hesab-faktura uğurla yaradıldı.';

        return response()->json([
            'message' => $message,
            'data'    => $invoices,
            'status'  => 'success',
        ], 201);
    }

    public function show(FinancialInvoice $financialInvoice)
    {
        $financialInvoice->load('items');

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

        // ✅ Modeli yenilə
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




    public function addExtraCost(AddExtraCostRequest $request, FinancialInvoice $financialInvoice)
    {
        $vatPercent = getVatPercentage();
        $amountWithoutVat = (float) $request->input('amount_without_vat');
        $vatAmount        = round($amountWithoutVat * ($vatPercent / 100), 2);
        $amountWithVat    = $amountWithoutVat + $vatAmount;

        $item = FinancialInvoiceItem::create([
            'financial_invoice_id' => $financialInvoice->id,
            'order_id'             => null,
            'service_type'         => 'extra',
            'description'          => $request->input('description'),
            'amount_without_vat'   => $amountWithoutVat,
            'vat_amount'           => $vatAmount,
            'amount_with_vat'      => $amountWithVat,
        ]);

        $financialInvoice->recalcTotals();

        Log::info('Fakturaya əlavə xərc daxil edildi.', [
            'invoice_id' => $financialInvoice->id,
            'description' => $item->description,
            'amount'     => $amountWithVat,
        ]);

        return response()->json([
            'message' => 'Əlavə xərc uğurla əlavə edildi.',
            'data'    => $item,
            'status'  => 'success',
        ], 201);
    }

    public function export($id, Request $request)
    {
        $format = $request->query('format', 'pdf');

        $invoice = FinancialInvoice::with('items')->findOrFail($id);

        $allowed = ['pdf', 'excel'];
        if (!in_array($format, $allowed)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid format'
            ], 400);
        }

        if ($format === 'pdf') {
            $html = '<h1>Hesab-Faktura: ' . $invoice->invoice_number . '</h1>';
            $html .= '<p>Client: ' . $invoice->client_name . '</p>';
            $html .= '<p>Period: ' . $invoice->period_start . ' - ' . $invoice->period_end . '</p>';
            $html .= '<table border="1" cellpadding="5" cellspacing="0"><tr><th>Order ID</th><th>Amount</th></tr>';
            foreach ($invoice->items as $item) {
                $html .= '<tr><td>' . $item->order_id . '</td><td>' . $item->amount_with_vat . '</td></tr>';
            }
            $html .= '</table>';
            $html .= '<p>Total: ' . $invoice->total_with_vat . '</p>';

            $pdf = Pdf::loadHTML($html);

            return response()->streamDownload(
                fn() => print($pdf->output()),
                $invoice->invoice_number . '.pdf'
            );
        }

        if ($format === 'excel') {
            return Excel::download(new FinancialInvoiceExport($invoice), $invoice->invoice_number . '.xlsx');
        }
    }
}
