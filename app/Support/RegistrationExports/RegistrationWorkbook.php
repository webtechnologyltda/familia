<?php

namespace App\Support\RegistrationExports;

use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

final class RegistrationWorkbook
{
    private const string PINE = '173D32';

    private const int HEADER_ROW = 3;

    /**
     * @param  array<string, string>  $columns
     * @param  iterable<array<string, bool|float|int|string|null>>  $rows
     */
    public static function render(array $columns, iterable $rows): string
    {
        if ($columns === []) {
            throw new InvalidArgumentException('Selecione ao menos uma coluna para exportar.');
        }

        $path = tempnam(sys_get_temp_dir(), 'inscricoes-');
        if ($path === false) {
            throw new RuntimeException('Não foi possível criar a planilha temporária.');
        }

        try {
            self::write($path, $columns, $rows);
            $file = file_get_contents($path);

            if ($file === false) {
                throw new RuntimeException('Não foi possível ler a planilha gerada.');
            }

            return $file;
        } finally {
            unlink($path);
        }
    }

    private static function write(string $path, array $columns, iterable $rows): void
    {
        $options = new Options;
        $options->setProperties(new Properties(
            title: 'Inscrições do Acampamento de Família',
            creator: 'Acampamento de Família',
            language: 'pt-BR',
        ));
        $lastColumn = count($columns) - 1;
        if ($lastColumn > 0) {
            $options->mergeCells(0, 1, $lastColumn, 1);
            $options->mergeCells(0, 2, $lastColumn, 2);
        }

        $writer = new Writer($options);

        try {
            $writer->openToFile($path);
            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Inscrições')
                ->setSheetView((new SheetView)->setShowGridLines(false)
                    ->setFreezeRow(self::HEADER_ROW + 1)
                    ->setFreezeColumn($lastColumn > 0 ? 'B' : 'A'));

            $widths = [];
            foreach (array_values($columns) as $index => $label) {
                $widths[$index] = $lastColumn === 0 ? 42 : self::columnWidth($label);
                $sheet->setColumnWidth($widths[$index], $index + 1);
            }

            $title = self::style(self::PINE, 'FFFFFF', 20)->setFontBold();
            $subtitle = self::style('FF9B67', self::PINE, 11)->setFontBold();
            $header = self::style('2C5848', 'FFFFFF', 11)->setFontBold();
            $writer->addRow(self::row(['Inscrições'], $title, 38, $lastColumn + 1));
            $writer->addRow(self::row(['Acampamento de Família'], $subtitle, 23, $lastColumn + 1));
            $writer->addRow(self::row(array_values($columns), $header, 31));

            $dataStyles = [self::style('FFFFFF', self::PINE, 11), self::style('F8F5EC', self::PINE, 11)];
            $currencyStyles = array_map(fn (Style $style): Style => (clone $style)->setFormat('"R$" #,##0.00'), $dataStyles);
            $keys = array_keys($columns);
            $currencyColumns = array_intersect($keys, ['payment_total', 'payment_paid', 'payment_outstanding']);
            $rowNumber = self::HEADER_ROW;
            foreach ($rows as $record) {
                $values = array_map(fn (string $key) => $record[$key] ?? null, $keys);
                $height = self::rowHeight($values, $widths);
                $stripe = ($rowNumber - self::HEADER_ROW) % 2;
                $row = self::row($values, $dataStyles[$stripe], $height);
                foreach (array_keys($currencyColumns) as $index) {
                    $row->getCellAtIndex($index)?->setStyle($currencyStyles[$stripe]);
                }
                $writer->addRow($row);
                $rowNumber++;
            }

            $sheet->setAutoFilter(new AutoFilter(0, self::HEADER_ROW, $lastColumn, $rowNumber));
        } finally {
            $writer->close();
        }
    }

    private static function style(string $background, string $foreground, int $size): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontSize($size)
            ->setFontColor($foreground)
            ->setBackgroundColor($background)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText();
    }

    private static function row(array $values, Style $style, float $height, ?int $size = null): Row
    {
        if ($size !== null) {
            $values = array_pad($values, $size, '');
        }

        // OpenSpout's Cell::fromValue treats strings starting with "=" as formulas.
        $cells = array_map(fn ($value): Cell => is_string($value) || $value === null
            ? new StringCell($value ?? '', null)
            : Cell::fromValue($value), $values);

        return (new Row($cells, $style))->setHeight($height);
    }

    private static function columnWidth(string $label): int
    {
        if (preg_match('/endere[cç]o|medicamento|observa[çc]|recomenda[çc]|refer[eê]ncia|retiros anteriores/iu', $label)) {
            return 42;
        }

        return max(15, min(35, mb_strwidth($label) + 5));
    }

    private static function rowHeight(array $values, array $widths): float
    {
        $linesByColumn = array_map(function ($value, int $width): int {
            if (! is_string($value)) {
                return 1;
            }

            $lines = preg_split('/\R/u', $value) ?: [$value];

            return array_sum(array_map(fn (string $line): int => max(1, (int) ceil(mb_strwidth($line) / ($width - 3))), $lines));
        }, $values, $widths);

        return min(409, max($linesByColumn) * 15 + 7);
    }
}
