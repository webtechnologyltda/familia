<?php

namespace App\Support;

use App\Enums\RootRegistrationRedirectEnum;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;

class RegistrationAccessGuard
{
    public const string AUDIENCE_CAMPISTAS = 'campistas';

    public const string AUDIENCE_EQUIPE_TRABALHO = 'equipe_trabalho';

    public const string FORBIDDEN_TITLE = 'Acesso restrito';

    public const string FORBIDDEN_MESSAGE = 'Você não tem acesso à página solicitada. Atualmente, as inscrições estão limitadas para inscrições presenciais na Paróquia São Domingos de Gusmão e Nossa Senhora do Carmo.';

    private const string SESSION_KEY_PREFIX = 'registration_access_authorized';

    private const int RANDOM_SUFFIX_LENGTH = 12;

    public static function generateCampistaCode(): string
    {
        return self::generateCode('familia-inscricao');
    }

    public static function generateEquipeTrabalhoCode(): string
    {
        return self::generateCode('familia-equipe');
    }

    public function ensureCodes(?GeneralSettings $settings = null): GeneralSettings
    {
        $settings ??= app(GeneralSettings::class);

        if (
            blank($this->settingValue($settings, 'codigo_acesso_inscricoes_campistas'))
            || blank($this->settingValue($settings, 'codigo_acesso_inscricoes_equipe_trabalho'))
        ) {
            $this->ensureAccessSettingsRows();
        }

        $changes = [];

        if (blank($this->settingValue($settings, 'codigo_acesso_inscricoes_campistas'))) {
            $changes['codigo_acesso_inscricoes_campistas'] = self::generateCampistaCode();
        }

        if (blank($this->settingValue($settings, 'codigo_acesso_inscricoes_equipe_trabalho'))) {
            $changes['codigo_acesso_inscricoes_equipe_trabalho'] = self::generateEquipeTrabalhoCode();
        }

        if ($changes !== []) {
            $this->persistAccessSettings($changes);

            foreach ($changes as $field => $value) {
                $settings->{$field} = $value;
            }
        }

        return $settings;
    }

    public function canAccess(Request $request, string $audience, ?GeneralSettings $settings = null): bool
    {
        if ($request->user() !== null) {
            return true;
        }

        $settings ??= $this->ensureCodes();

        if (! $this->requiresAccessCode($audience, $settings)) {
            return true;
        }

        if (! $request->hasSession()) {
            return false;
        }

        return hash_equals(
            $this->authorizationHash($this->codeFor($audience, $settings)),
            (string) $request->session()->get($this->sessionKey($audience), ''),
        );
    }

    public function authorizeUsingCode(Request $request, string $audience, string $code, ?GeneralSettings $settings = null): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $settings ??= $this->ensureCodes();
        $currentCode = $this->codeFor($audience, $settings);

        if (! hash_equals($currentCode, $code)) {
            return false;
        }

        $request->session()->regenerate();
        $request->session()->put($this->sessionKey($audience), $this->authorizationHash($currentCode));

        return true;
    }

    public function regenerateCode(string $audience, ?GeneralSettings $settings = null): string
    {
        $settings = $this->ensureCodes($settings);
        $code = match ($audience) {
            self::AUDIENCE_CAMPISTAS => self::generateCampistaCode(),
            self::AUDIENCE_EQUIPE_TRABALHO => self::generateEquipeTrabalhoCode(),
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };

        $this->persistAccessSettings([
            $this->codeSettingName($audience) => $code,
        ]);

        $settings->{$this->codeSettingName($audience)} = $code;

        return $code;
    }

    public function ensureAccessSettingsRows(): void
    {
        $defaults = $this->defaultAccessSettings();
        $existingNames = DB::table('settings')
            ->where('group', GeneralSettings::group())
            ->whereIn('name', array_keys($defaults))
            ->pluck('name')
            ->all();

        $missingSettings = collect($defaults)
            ->reject(fn (mixed $payload, string $name): bool => in_array($name, $existingNames, true));

        if ($missingSettings->isEmpty()) {
            return;
        }

        $this->upsertAccessSettings($missingSettings->all());
    }

    public function requiresAccessCode(string $audience, GeneralSettings $settings): bool
    {
        return (bool) $this->settingValue($settings, $this->toggleSettingName($audience));
    }

    public function accessUrl(string $audience, ?GeneralSettings $settings = null): string
    {
        $settings = $this->ensureCodes($settings);

        return route($this->accessRouteName($audience), [
            'codigo' => $this->codeFor($audience, $settings),
        ]);
    }

    public function codeFor(string $audience, GeneralSettings $settings): string
    {
        return (string) $this->settingValue($settings, $this->codeSettingName($audience));
    }

    public function forbiddenMessage(): string
    {
        return self::FORBIDDEN_MESSAGE;
    }

    public function forbiddenResponse(): Response
    {
        return response()->view('errors.403', [
            'title' => self::FORBIDDEN_TITLE,
            'message' => self::FORBIDDEN_MESSAGE,
            'actionLabel' => 'Voltar ao check-in',
        ], 403);
    }

    public function toggleSettingName(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_CAMPISTAS => 'exigir_link_acesso_inscricoes_campistas',
            self::AUDIENCE_EQUIPE_TRABALHO => 'exigir_link_acesso_inscricoes_equipe_trabalho',
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };
    }

    public function codeSettingName(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_CAMPISTAS => 'codigo_acesso_inscricoes_campistas',
            self::AUDIENCE_EQUIPE_TRABALHO => 'codigo_acesso_inscricoes_equipe_trabalho',
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };
    }

    public function accessLinkFormField(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_CAMPISTAS => 'link_acesso_inscricoes_campistas',
            self::AUDIENCE_EQUIPE_TRABALHO => 'link_acesso_inscricoes_equipe_trabalho',
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };
    }

    public function targetRouteName(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_CAMPISTAS => 'campista',
            self::AUDIENCE_EQUIPE_TRABALHO => 'inscricao-equipe-trabalho',
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };
    }

    public function rootRedirectRouteName(?GeneralSettings $settings = null): string
    {
        $settings = $this->ensureCodes($settings);

        if (! $settings->equipe_trabalho_habilitada) {
            return RootRegistrationRedirectEnum::Campistas->routeName();
        }

        return (RootRegistrationRedirectEnum::tryFrom(
            (string) $this->settingValue($settings, 'redirecionamento_pagina_inicial_inscricoes'),
        ) ?? RootRegistrationRedirectEnum::Campistas)->routeName();
    }

    private static function generateCode(string $prefix): string
    {
        return $prefix.'-'.Str::upper(Str::random(self::RANDOM_SUFFIX_LENGTH));
    }

    private function accessRouteName(string $audience): string
    {
        return match ($audience) {
            self::AUDIENCE_CAMPISTAS => 'campista.access',
            self::AUDIENCE_EQUIPE_TRABALHO => 'inscricao-equipe-trabalho.access',
            default => throw new InvalidArgumentException("Invalid registration audience [{$audience}]."),
        };
    }

    private function sessionKey(string $audience): string
    {
        return self::SESSION_KEY_PREFIX.'.'.$audience;
    }

    private function authorizationHash(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultAccessSettings(): array
    {
        return [
            'exigir_link_acesso_inscricoes_campistas' => false,
            'codigo_acesso_inscricoes_campistas' => self::generateCampistaCode(),
            'exigir_link_acesso_inscricoes_equipe_trabalho' => false,
            'codigo_acesso_inscricoes_equipe_trabalho' => self::generateEquipeTrabalhoCode(),
            'redirecionamento_pagina_inicial_inscricoes' => RootRegistrationRedirectEnum::defaultValue(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function persistAccessSettings(array $settings): void
    {
        if ($settings === []) {
            return;
        }

        $this->upsertAccessSettings($settings);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function upsertAccessSettings(array $settings): void
    {
        $now = now();
        $rows = collect($settings)
            ->map(fn (mixed $payload, string $name): array => [
                'group' => GeneralSettings::group(),
                'name' => $name,
                'payload' => json_encode($payload),
                'locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        DB::table('settings')->upsert(
            $rows,
            ['group', 'name'],
            ['payload', 'updated_at'],
        );

        app()->forgetInstance(GeneralSettings::class);
        app(SettingsCacheFactory::class)
            ->build(GeneralSettings::repository())
            ->clear();
    }

    private function settingValue(GeneralSettings $settings, string $field): mixed
    {
        return $settings->{$field} ?? null;
    }
}
