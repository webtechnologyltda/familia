<?php

namespace App\Models;

use App\Support\Security\SensitiveDataRedactor;
use BezhanSalleh\FilamentExceptions\Models\Exception as BaseException;
use Illuminate\Support\Arr;
use PDOException;

class FilamentException extends BaseException
{
    protected static function booted(): void
    {
        static::creating(function (self $exception): void {
            $trace = $exception->trace ?: [['file' => $exception->file, 'line' => $exception->line]];

            $exception->fill([
                'message' => self::safeMessage($exception),
                'path' => request()->route()?->uri() ?? (app()->runningInConsole() ? 'console' : '/'),
                'ip' => null,
                'headers' => null,
                'body' => null,
                'cookies' => null,
                'query' => null,
                'route_context' => null,
                'route_parameters' => null,
                'markdown' => null,
                'trace' => array_map(
                    fn (array $frame): array => Arr::only($frame, ['file', 'line', 'class', 'type', 'function']),
                    $trace,
                ),
            ]);
        });
    }

    private static function safeMessage(self $exception): string
    {
        if (is_a($exception->type, PDOException::class, true)) {
            return 'Falha no banco de dados. Os detalhes da consulta foram omitidos.';
        }

        $message = app(SensitiveDataRedactor::class)->redact($exception->message);

        return is_string($message) ? $message : json_encode($message, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
