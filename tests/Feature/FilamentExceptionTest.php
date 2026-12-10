<?php

use App\Models\FilamentException;
use BezhanSalleh\FilamentExceptions\FilamentExceptions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;

it('records reported exceptions without persisting family data from the request', function () {
    Route::post('/exception-recording-test/{token}', function (): never {
        throw new RuntimeException('Falha de processamento token=segredo-no-erro');
    });

    $this->withHeader('Authorization', 'Bearer segredo-no-header')
        ->post('/exception-recording-test/segredo-na-rota?chave=segredo-na-query', [
            'nome' => 'Dado privado no formulário',
        ])
        ->assertInternalServerError();

    $record = FilamentException::query()->sole();

    expect($record->type)->toBe(RuntimeException::class)
        ->and($record->message)->toBe('Falha de processamento token=[REDACTED]')
        ->and($record->path)->toBe('exception-recording-test/{token}')
        ->and($record->body)->toBeNull()
        ->and($record->headers)->toBeNull()
        ->and($record->cookies)->toBeNull()
        ->and($record->ip)->toBeNull()
        ->and($record->route_parameters)->toBeNull()
        ->and($record->query)->toBeNull()
        ->and($record->markdown)->toBeNull();
});

it('retains stack locations while omitting query bindings and stack arguments', function () {
    $error = new QueryException('sqlite', 'select ?', ['dado privado'], new PDOException('Falha'));

    FilamentExceptions::store([
        'type' => $error::class,
        'message' => $error->getMessage(),
        'file' => __FILE__,
        'line' => __LINE__,
        'trace' => [['file' => __FILE__, 'line' => 42, 'args' => ['dado privado']]],
        'method' => 'POST',
    ]);

    $record = FilamentException::query()->sole();

    expect($record->type)->toBe(QueryException::class)
        ->and($record->message)->toBe('Falha no banco de dados. Os detalhes da consulta foram omitidos.')
        ->and($record->trace)->toBe([['file' => __FILE__, 'line' => 42]]);
});
