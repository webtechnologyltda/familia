<?php

namespace App\Support\RegistrationExports;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RegistrationPdf
{
    private const array WIDE_MEMBER_FIELDS = [
        'retreat_details',
        'medication',
        'controlled_medication_notes',
        'recommendation',
    ];

    private const array PRINT_LABELS = [
        'birth_date' => 'Nascimento',
        'relationship' => 'Vínculo',
        'shirt_size' => 'Camiseta',
        'other_shirt_size' => 'Outro tamanho',
        'previous_retreat' => 'Participação anterior',
        'retreat_details' => 'Retiros anteriores',
        'takes_medication' => 'Uso de medicamento',
        'medication' => 'Medicamentos e horários',
        'controlled_medication' => 'Uso controlado',
        'controlled_medication_notes' => 'Cuidados com medicação',
        'has_recommendation' => 'Cuidados especiais',
        'recommendation' => 'Recomendação',
    ];

    /**
     * @param array<string, string> $columns
     * @param iterable<array{type: string, family: array, members: array, photo: ?string, tribe_color?: ?string}> $registrations
     */
    public static function render(array $columns, iterable $registrations): string
    {
        $sheets = [];
        foreach ($registrations as $registration) {
            $sheets[] = self::sheet($columns, $registration);
        }

        $pdf = self::document();
        $pdf->loadHtml(view('exports.registration-pdf', [
            'sheets' => $sheets,
            'logo' => 'file://'.public_path('img/camp-shield.png'),
            'event' => config('acampamento.edicao').' Acampamento de Família',
            'dates' => config('acampamento.datas'),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->addInfo('Title', 'Fichas de inscrição do Acampamento de Família');
        $pdf->render();

        return $pdf->output();
    }

    private static function document(): Dompdf
    {
        $cache = storage_path('framework/cache');
        $options = new Options([
            'chroot' => [resource_path('fonts'), public_path('img')],
            'allowedProtocols' => ['file://', 'data://'],
            'fontDir' => $cache,
            'fontCache' => $cache,
            'fontHeightRatio' => 0.92,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isFontSubsettingEnabled' => true,
        ]);

        // Dompdf writes the font registry when it first sees a font.
        $lock = fopen($cache.'/registration-pdf-fonts.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Não foi possível preparar as fontes da ficha.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Não foi possível preparar as fontes da ficha.');
            }

            $pdf = new Dompdf($options);
            $fontMetrics = $pdf->getFontMetrics();
            $fontMetrics->registerFont(['family' => 'DM Sans', 'style' => 'normal', 'weight' => '400'], 'file://'.resource_path('fonts/dm-sans-print.ttf'));
            $fontMetrics->registerFont(['family' => 'Bricolage Grotesque', 'style' => 'normal', 'weight' => '700'], 'file://'.resource_path('fonts/bricolage-grotesque-print.ttf'));

            return $pdf;
        } finally {
            fclose($lock);
        }
    }

    private static function sheet(array $columns, array $registration): array
    {
        $family = array_intersect_key($registration['family'], $columns);
        $name = $family['family_name'] ?? null;
        $type = $registration['type'];
        $title = filled($name) ? ($type === 'Família' ? 'Família '.$name : $name) : $type;
        $familyFields = array_diff_key($family, array_flip(['family_name', 'registration_id', 'registered_at', 'member_count', 'status', 'photo']));
        $details = [];
        $familyFields = self::fields($columns, $familyFields, $details, $title);
        $members = [];
        foreach ($registration['members'] as $index => $member) {
            $member = array_intersect_key($member, $columns);
            if ($member === []) {
                continue;
            }

            $memberTitle = filled($member['member_name'] ?? null) ? $member['member_name'] : 'Integrante '.($index + 1);
            unset($member['member_name']);
            $memberFields = self::fields($columns, $member, $details, $memberTitle, member: true);
            $members[] = ['name' => $memberTitle, 'fields' => $memberFields];
        }

        return [
            'title' => $title,
            'status' => $family['status'] ?? null,
            'signature' => array_values(array_filter([
                filled($family['registration_id'] ?? null) ? 'Inscrição nº '.$family['registration_id'] : null,
                $family['registered_at'] ?? null,
                isset($family['member_count']) ? trans_choice('{0} 0 integrantes|{1} 1 integrante|[2,*] :count integrantes', $family['member_count']) : null,
            ], filled(...))),
            'photo' => array_key_exists('photo', $columns) ? self::photo($registration['photo']) : null,
            'tribe_color' => isset($family['tribe']) ? ($registration['tribe_color'] ?? null) : null,
            'presence_confirmed' => isset($family['presence']) ? $family['presence'] === 'Sim' : null,
            'family' => $familyFields,
            'pages' => $members !== [] ? array_chunk($members, 6) : [[]],
            'details' => $details,
        ];
    }

    /** @return list<array{key: string, label: string, value: string, wide: bool}> */
    private static function fields(array $columns, array $data, array &$details, string $title, bool $member = false): array
    {
        $short = [];
        $wide = [];
        foreach ($columns as $key => $label) {
            if (! array_key_exists($key, $data) || ! filled($data[$key])) {
                continue;
            }

            $label = self::PRINT_LABELS[$key] ?? $label;
            $value = $data[$key];
            $value = match ($key) {
                'payment_total', 'payment_paid', 'payment_outstanding' => 'R$ '.number_format((float) $value, 2, ',', '.'),
                default => (string) $value,
            };

            if (mb_strlen($value) > ($member ? 200 : 460) || substr_count($value, "\n") > 3) {
                $details[] = ['name' => $title, 'label' => $label, 'value' => $value];
                $wide[] = ['key' => $key, 'label' => $label, 'value' => 'Ver detalhes complementares.', 'wide' => true];
            } elseif (($member && in_array($key, self::WIDE_MEMBER_FIELDS, true))
                || mb_strlen($value) > ($member ? 30 : 40) || str_contains($value, "\n")) {
                $wide[] = ['key' => $key, 'label' => $label, 'value' => $value, 'wide' => true];
            } else {
                $short[] = ['key' => $key, 'label' => $label, 'value' => $value, 'wide' => false];
            }
        }

        return [...$short, ...$wide];
    }

    private static function photo(?string $key): ?string
    {
        if (! $key || ! str_starts_with($key, 'foto-formulario/') || config('filesystems.disks.public.driver') !== 'local') {
            return null;
        }

        $disk = Storage::disk('public');
        $directory = realpath($disk->path('foto-formulario'));
        $path = realpath($disk->path($key));
        if (! $directory || ! $path || ! str_starts_with($path, $directory.DIRECTORY_SEPARATOR)
            || ! is_file($path) || filesize($path) > 5 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > 20_000_000) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            return $info[2] !== IMAGETYPE_WEBP ? 'data:'.$info['mime'].';base64,'.base64_encode($contents) : null;
        }

        $source = @imagecreatefromstring($contents);
        if (! $source) {
            return null;
        }

        $size = min($info[0], $info[1]);
        $thumbnail = imagecreatetruecolor(160, 160);
        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 248, 245, 236));
        imagecopyresampled($thumbnail, $source, 0, 0, intdiv($info[0] - $size, 2), intdiv($info[1] - $size, 2), 160, 160, $size, $size);

        ob_start();
        try {
            imagejpeg($thumbnail, quality: 84);

            return 'data:image/jpeg;base64,'.base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }
}
