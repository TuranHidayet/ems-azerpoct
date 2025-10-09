@component('mail::message')
# Gecikmiş ödəniş xatırlatması

Hörmətli {{ $invoice->client_name }},

Faktura nömrəsi: **{{ $invoice->invoice_number }}**  
Son ödəmə tarixi: **{{ $invoice->due_date->format('d-m-Y') }}**  
Toplam məbləğ: **{{ $invoice->total_with_vat }} AZN**

Zəhmət olmasa gecikmiş ödənişi həyata keçirin.

Təşəkkürlər,  
{{ config('app.name') }}
@endcomponent
