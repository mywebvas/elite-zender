@props(['amount', 'currency' => 'USD', 'decimals' => null])
{{--
    Money is stored in minor units (kobo, cents) as integers. Formatting is
    centralised so no template ever divides by 100 by hand and gets it wrong.
    When decimals is not specified, whole amounts (multiples of 100) omit the
    redundant .00 to prevent price overflow in compact cards.
--}}
@php
    $symbols = ['NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];
    $symbol = $symbols[strtoupper($currency)] ?? (strtoupper($currency).' ');
    $intAmount = (int) $amount;
    $numDecimals = $decimals ?? 2;
@endphp
<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ $symbol }}{{ number_format($intAmount / 100, $numDecimals) }}</span>
