@php($childPriceMaxAge = $settings->idade_maxima_valor_infantil)
<div class="camp-family-prices">
    <p class="{{ $priceClass }}"><strong>R$ {{ number_format($settings->valor_acampamento_infantil / 100, 2, ',', '.') }}</strong> por pessoa até {{ $childPriceMaxAge }} anos</p>
    <p class="{{ $priceClass }}"><strong>R$ {{ number_format($settings->valor_acampamento / 100, 2, ',', '.') }}</strong> por pessoa a partir de {{ $childPriceMaxAge + 1 }} anos</p>
</div>
