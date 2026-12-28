<?php

use A2Insights\FilamentSaas\FilamentSaas;
use Illuminate\Support\Facades\App;

if (! function_exists('filament_saas')) {
    /**
     * Return FilamentSaas instance.
     */
    function filament_saas(): FilamentSaas
    {
        return App::make(FilamentSaas::class);
    }
}

if (! function_exists('mask')) {
    /**
     * Format a numeric string using `#` or `9` as digit placeholders.
     */
    function mask(mixed $value, string $pattern): string
    {
        $digits = preg_replace('/\D/', '', is_scalar($value) ? (string) $value : '') ?? '';

        $result = '';
        $k = 0;
        $length = strlen($pattern);

        for ($i = 0; $i < $length; $i++) {
            $char = $pattern[$i];

            if ($char === '#' || $char === '9') {
                if (isset($digits[$k])) {
                    $result .= $digits[$k++];
                } else {
                    break;
                }
            } else {
                $result .= $char;
            }
        }

        return $result;
    }
}

if (! function_exists('mask_cpf_cnpj')) {
    /**
     * Format a Brazilian CPF (11 digits) or CNPJ (14 digits).
     */
    function mask_cpf_cnpj(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', is_scalar($value) ? (string) $value : '') ?? '';

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits);
        }

        if (strlen($digits) === 14) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits);
        }

        return $digits;
    }
}

if (! function_exists('anonymize_cpf_cnpj')) {
    /**
     * LGPD-friendly partial anonymization of CPF (`***.123.456-**`) or CNPJ (`**.123.456/0001-**`).
     */
    function anonymize_cpf_cnpj(mixed $value): string
    {
        if (blank($value)) {
            return '—';
        }

        $digits = preg_replace('/\D/', '', is_scalar($value) ? (string) $value : '') ?? '';

        if (strlen($digits) === 11) {
            return sprintf('***.%s.%s-**', substr($digits, 3, 3), substr($digits, 6, 3));
        }

        if (strlen($digits) === 14) {
            return sprintf('**.%s.%s/%s-**', substr($digits, 2, 3), substr($digits, 5, 3), substr($digits, 8, 4));
        }

        return mask_cpf_cnpj($value) ?? '';
    }
}

if (! function_exists('label_cpf_cnpj')) {
    /**
     * Return 'CPF', 'CNPJ', or fallback label based on digit count.
     */
    function label_cpf_cnpj(mixed $value, string $fallback = 'Documento'): string
    {
        if (blank($value)) {
            return $fallback;
        }

        $digits = preg_replace('/\D/', '', is_scalar($value) ? (string) $value : '') ?? '';

        return match (strlen($digits)) {
            11 => 'CPF',
            14 => 'CNPJ',
            default => $fallback,
        };
    }
}
