<?php

namespace App\Support\Filament;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

final class CompactPanelActions
{
    public static function register(): void
    {
        Action::configureUsing(function (Action $action): void {
            self::configureLabel($action);

            $color = match ($action->getName()) {
                'create', 'createAnother', 'createFamilyLedgerEntry', 'lote', 'replicate' => 'success',
                'edit', 'save', 'revisarCartao' => 'primary',
                'export', 'exportar', 'exportarInscricao', 'generateReport', 'download' => 'violet',
                'view', 'select', 'attach', 'associate', 'associateFamilies' => 'blue',
                'ratear', 'conciliar', 'registerPayment' => 'teal',
                default => null,
            };

            if ($color !== null) {
                $action->defaultColor($color);
            }

            if (! $action->hasIcon()) {
                $action->icon(fn (Action $action): string|BackedEnum|Htmlable|null => self::isDirectAction($action)
                    ? ($action->getTableIcon() ?? self::icon($action))
                    : null);
            }
        }, isImportant: true);

        ActionGroup::configureUsing(self::configureLabel(...), isImportant: true);

        Table::configureUsing(fn (Table $table) => $table
            ->modifyUngroupedRecordActionsUsing(fn (Action $action) => $action
                ->button()
                ->extraAttributes(['data-compact-panel-action' => 'true'], merge: true)));
    }

    private static function configureLabel(Action|ActionGroup $action): void
    {
        $action->hiddenLabel($action instanceof Action
            ? fn (Action $action): bool => self::isDirectAction($action)
            : fn (ActionGroup $group): bool => self::isDirectAction($group));

        if (! $action->hasTooltip()) {
            $action->tooltip($action instanceof Action
                ? fn (Action $action): string|Htmlable|null => self::isDirectAction($action) ? $action->getLabel() : null
                : fn (ActionGroup $group): string|Htmlable|null => self::isDirectAction($group) ? $group->getLabel() : null);
        }
    }

    private static function isDirectAction(Action|ActionGroup $action): bool
    {
        if ($table = $action->getTable()) {
            // Filament clones record actions for each row before rendering them.
            return ($action instanceof Action && isset($action->getExtraAttributes()['data-compact-panel-action']))
                || in_array($action, $table->getHeaderActions(), true)
                || in_array($action, $table->getToolbarActions(), true);
        }

        $page = $action->getLivewire();

        return $page && method_exists($page, 'getCachedHeaderActions')
            && in_array($action, $page->getCachedHeaderActions(), true);
    }

    private static function icon(Action $action): Heroicon
    {
        return match ($action->getName()) {
            'create', 'attach', 'associate' => Heroicon::Plus,
            'edit' => Heroicon::PencilSquare,
            'delete', 'forceDelete', 'deleteBulk', 'forceDeleteBulk' => Heroicon::Trash,
            'view' => Heroicon::Eye,
            'exportar', 'exportarInscricao' => Heroicon::ArrowDownTray,
            'ratear' => Heroicon::Banknotes,
            'lote' => Heroicon::RectangleStack,
            default => Heroicon::EllipsisHorizontal,
        };
    }
}
