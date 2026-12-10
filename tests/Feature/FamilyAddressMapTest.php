<?php

use App\Support\Campistas\FamilyAddressMap;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('shows an approximate map for a matching street and sends only the postal code', function () {
    Http::preventStrayRequests();
    Http::fake([
        'cep.awesomeapi.com.br/json/01001000' => Http::response([
            'cep' => '01001000', 'address' => 'Praça da Sé', 'city' => 'São Paulo', 'state' => 'SP',
            'lat' => '-23.5505', 'lng' => '-46.6333',
        ]),
        'brasilapi.com.br/api/cep/v2/01001000' => Http::response([], 404),
    ]);

    $address = [
        'cep' => '01001-000', 'rua' => 'Praca da Se', 'cidade' => 'São Paulo', 'estado' => 'sp',
        'numero' => '456', 'ponto_referencia' => 'Ao lado da igreja',
    ];

    $url = FamilyAddressMap::embedUrl($address);
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect(parse_url($url, PHP_URL_HOST))->toBe('www.openstreetmap.org')
        ->and($query['marker'])->toBe('-23.5505,-46.6333')
        ->and(FamilyAddressMap::embedUrl($address))->toBe($url)
        ->and(FamilyAddressMap::embedUrl([...$address, 'rua' => 'Rua inexistente']))->toBeNull();
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://cep.awesomeapi.com.br/json/01001000'
        && $request->data() === []);
});

it('locates the Navegantes postal code despite a cached miss from the previous lookup', function () {
    Cache::put('family-address-map:cep:88370278', [], now()->addDay());
    Http::preventStrayRequests();
    Http::fake([
        'cep.awesomeapi.com.br/json/88370278' => Http::response([
            'cep' => '88370278', 'address' => 'Rua Adilio Juvenal Mafra', 'city' => 'Navegantes', 'state' => 'SC',
            'lat' => '-26.8853561', 'lng' => '-48.6472488',
        ]),
    ]);

    $url = FamilyAddressMap::embedUrl([
        'cep' => '88370-278', 'rua' => 'Rua Adilio Juvenal Mafra', 'cidade' => 'Navegantes', 'estado' => 'SC',
    ]);

    expect($url)->toContain('marker=-26.8853561%2C-48.6472488');
    Http::assertSentCount(1);
});

it('skips remote lookups for an incomplete address', function () {
    Http::fake();

    expect(FamilyAddressMap::embedUrl([]))->toBeNull()
        ->and(FamilyAddressMap::embedUrl([
            'cep' => '01001-000', 'rua' => '', 'cidade' => 'São Paulo', 'estado' => 'SP',
        ]))->toBeNull()
        ->and(FamilyAddressMap::embedUrl([
            'cep' => '0000<1000', 'rua' => 'Praça da Sé', 'cidade' => 'São Paulo', 'estado' => 'SP',
        ]))->toBeNull();
    Http::assertNothingSent();
});

it('omits the map for missing or invalid provider data', function (int $status, array $coordinates) {
    Http::fake(['*' => Http::response([
        'cep' => '01001000', 'street' => 'Praça da Sé', 'city' => 'São Paulo', 'state' => 'SP',
        'location' => ['coordinates' => $coordinates],
    ], $status)]);
    $address = ['cep' => '01001000', 'rua' => 'Praça da Sé', 'cidade' => 'São Paulo', 'estado' => 'SP'];

    expect(FamilyAddressMap::embedUrl($address))->toBeNull()
        ->and(FamilyAddressMap::embedUrl($address))->toBeNull();
    Http::assertSentCount(2);
})->with([
    'no coordinates' => [200, []],
    'coordinates outside Brazil' => [200, ['latitude' => 0, 'longitude' => 0]],
    'postal code not found' => [404, []],
    'temporary failure' => [503, []],
]);
