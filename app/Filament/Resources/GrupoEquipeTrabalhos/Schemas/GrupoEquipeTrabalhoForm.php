<?php

namespace App\Filament\Resources\GrupoEquipeTrabalhos\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class GrupoEquipeTrabalhoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Dados do grupo de equipe de trabalho')
                    ->icon('heroicon-o-user-group')
                    ->description('Defina como este grupo será identificado nas inscrições e relatórios.')
                    ->columns([
                        'default' => 1,
                        'lg' => 12,
                    ])
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Imagem do grupo')
                            ->directory('foto-formulario-grupo-equipe-trabalho')
                            ->placeholder(fn (): HtmlString => new HtmlString('<span><a class="text-primary-600 font-bold">Clique aqui</a><br>Para adicionar uma foto</span>'))
                            ->acceptedFileTypes(['image/png', 'image/jpg', 'image/jpeg', 'image/webp'])
                            ->helperText('Imagem quadrada em PNG, JPG ou WEBP, com até 10 MB.')
                            ->disk('public')
                            ->visibility('public')
                            ->image()
                            ->imagePreviewHeight('220')
                            ->panelAspectRatio('1:1')
                            ->panelLayout('integrated')
                            ->openable()
                            ->maxSize(10240)
                            ->imageResizeTargetWidth('400')
                            ->imageResizeTargetHeight('400')
                            ->extraFieldWrapperAttributes([
                                'class' => 'w-full max-w-xs',
                            ])
                            ->columnSpan([
                                'default' => 'full',
                                'lg' => 4,
                                'xl' => 3,
                            ]),

                        Grid::make([
                            'default' => 1,
                        ])
                            ->key('team-work-group-fields')
                            ->columnSpan([
                                'default' => 'full',
                                'lg' => 8,
                                'xl' => 9,
                            ])
                            ->schema([
                                TextInput::make('nome')
                                    ->label('Nome do grupo')
                                    ->placeholder('Ex.: Servo, Liturgia ou Cozinha')
                                    ->helperText('Este nome identifica o grupo nas inscrições e relatórios.')
                                    ->required()
                                    ->maxLength(255),

                                ToggleButtons::make('is_equipe_externa')
                                    ->label('Tipo de equipe')
                                    ->boolean(trueLabel: 'Externa', falseLabel: 'Interna')
                                    ->icons([
                                        1 => Heroicon::BuildingOffice2,
                                        0 => Heroicon::HomeModern,
                                    ])
                                    ->colors([
                                        1 => 'warning',
                                        0 => 'success',
                                    ])
                                    ->grouped()
                                    ->inline()
                                    ->helperText('Informe se a equipe é interna ou externa à organização do acampamento.')
                                    ->required()
                                    ->default(false),
                            ]),
                    ]),
            ]);
    }
}
