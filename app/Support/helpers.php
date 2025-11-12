<?php

use Illuminate\Support\Facades\DB;

if (!function_exists('setting')) {
    /**
     * Parametr dəyərini əldə et
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function setting(string $key, $default = null)
    {
        $setting = \App\Models\Setting::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }
}

if (! function_exists('getVatPercentage')) {
    function getVatPercentage(): float
    {
        $val = DB::table('settings')->where('key', 'vat_percentage')->value('value');
        return $val !== null ? (float)$val : 18.0;
    }
}

if (! function_exists('generateInvoiceNumber')) {
    function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');

        $last = \App\Models\FinancialInvoice::query()
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 0;
        if ($last && preg_match('/^INV-' . $year . '-(\d{4,})$/', $last, $m)) {
            $seq = (int)$m[1];
        }

        $next = $seq + 1;
        return sprintf('INV-%s-%04d', $year, $next);
    }
}

if (! function_exists('trans_model')) {
    function trans_model($model, $field, $locale = null, $fallback = null)
    {
        $locale = $locale ?? app()->getLocale();

        if (method_exists($model, 'translation')) {
            $t = $model->translation($locale);
            if ($t && isset($t->{$field})) {
                return $t->{$field};
            }
        }

        return $fallback ?? ($model->{$field} ?? null);
    }
}
