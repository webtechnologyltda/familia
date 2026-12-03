<?php

namespace App\Support\Auditing;

final class AuditDevicePresenter
{
    /**
     * @return array{device: array{label: string, icon: string}, operating_system: array{label: string, icon: string}, browser: array{label: string, icon: string}}
     */
    public static function present(mixed $userAgent): array
    {
        $agent = is_string($userAgent) ? trim($userAgent) : '';

        return [
            'device' => match (true) {
                $agent === '' => ['label' => 'Dispositivo não identificado', 'icon' => 'heroicon-o-question-mark-circle'],
                preg_match('/tablet|ipad/i', $agent) === 1 => ['label' => 'Tablet', 'icon' => 'heroicon-o-device-tablet'],
                preg_match('/mobile|android|iphone|ipod/i', $agent) === 1 => ['label' => 'Celular', 'icon' => 'heroicon-o-device-phone-mobile'],
                default => ['label' => 'Computador', 'icon' => 'heroicon-o-computer-desktop'],
            },
            'operating_system' => match (true) {
                preg_match('/iphone|ipad|ipod/i', $agent) === 1 => ['label' => 'iOS', 'icon' => 'heroicon-o-device-phone-mobile'],
                preg_match('/macintosh|mac os x/i', $agent) === 1 => ['label' => 'macOS', 'icon' => 'heroicon-o-computer-desktop'],
                preg_match('/windows(?: nt)?/i', $agent) === 1 => ['label' => 'Windows', 'icon' => 'heroicon-o-window'],
                preg_match('/android/i', $agent) === 1 => ['label' => 'Android', 'icon' => 'heroicon-o-device-phone-mobile'],
                preg_match('/linux|x11/i', $agent) === 1 => ['label' => 'Linux', 'icon' => 'heroicon-o-command-line'],
                default => ['label' => 'Sistema não identificado', 'icon' => 'heroicon-o-question-mark-circle'],
            },
            'browser' => match (true) {
                preg_match('/edg(?:e|a|ios)?\//i', $agent) === 1 => ['label' => 'Microsoft Edge', 'icon' => 'heroicon-o-globe-alt'],
                preg_match('/opr\/|opera/i', $agent) === 1 => ['label' => 'Opera', 'icon' => 'heroicon-o-globe-alt'],
                preg_match('/firefox\/|fxios\//i', $agent) === 1 => ['label' => 'Firefox', 'icon' => 'heroicon-o-globe-alt'],
                preg_match('/chrome\/|crios\//i', $agent) === 1 => ['label' => 'Google Chrome', 'icon' => 'heroicon-o-globe-alt'],
                preg_match('/safari\//i', $agent) === 1 => ['label' => 'Safari', 'icon' => 'heroicon-o-globe-alt'],
                default => ['label' => 'Navegador não identificado', 'icon' => 'heroicon-o-globe-alt'],
            },
        ];
    }
}
