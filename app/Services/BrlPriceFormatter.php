<?php

namespace App\Services;

/**
 * Formatação e leitura do preço no padrão brasileiro (PRD §5.5, §9.4):
 * o valor é digitado e exibido como "R$ 12,50", mas sempre armazenado
 * como número decimal no banco (ex.: 12.50).
 *
 * A máscara "digita 1250 → mostra R$ 12,50" é aplicada no navegador
 * (ver resources/js/app.js, função `moneyMask`, usada via Alpine `x-mask`).
 * Esta classe apenas formata para exibição e interpreta o texto já
 * mascarado enviado pelo formulário.
 */
class BrlPriceFormatter
{
    public static function format(string|float|int $value): string
    {
        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }

    /**
     * Converte um valor no formato brasileiro (ex.: "R$ 12,50", "12,50",
     * "1.234,56") para float (ex.: 12.5, 1234.56).
     */
    public static function parse(string $masked): float
    {
        $normalized = preg_replace('/[^0-9,.-]/', '', $masked) ?? '';
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);

        return (float) $normalized;
    }
}
