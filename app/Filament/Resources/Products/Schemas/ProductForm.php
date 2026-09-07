<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Color;
use App\Models\Size;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
// use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->columnSpan(1)
                ->extraInputAttributes([
                    'autocomplete' => 'off',
                ]),

            Select::make('category_id')->relationship('category', 'name')->required()->columnSpan(1),

            CheckboxList::make('colors')
                ->label('Pilih Warna')
                ->options(fn() => Color::pluck('name', 'id'))
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function ($get, $set) {
                    self::syncVariants($get, $set, 'colors');
                })
                ->columnSpan(1),

            CheckboxList::make('sizes')
                ->label('Pilih Ukuran')
                ->options(fn() => Size::pluck('size', 'id'))
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function ($get, $set) {
                    self::syncVariants($get, $set, 'sizes');
                })
                ->columnSpan(1),

Repeater::make('productVariants')
    ->label('Product Variants')
    ->relationship('productVariants')
    ->schema([
        Select::make('color_id')
            ->label('Color')
            ->options(fn() => Color::pluck('name', 'id'))
            ->required()
            ->preload()
            ->createOptionForm([
                TextInput::make('name')
                    ->label('Nama Warna')
                    ->required()
                    ->unique(
                        table: \App\Models\Color::class,
                        column: 'name'
                    )
                    ->validationMessages([
                        'unique' => 'Warna ini sudah ada.',
                    ]),
            ])
            ->createOptionUsing(function (array $data) {
                return Color::firstOrCreate([
                    'name' => $data['name'],
                ])->id;
            }),

        Select::make('size_id')
            ->label('Size')
            ->options(fn() => Size::pluck('size', 'id'))
            ->required()
            ->preload()
            ->createOptionForm([
                TextInput::make('size')
                    ->label('Ukuran')
                    ->required()
                    ->unique(
                        table: \App\Models\Size::class,
                        column: 'size'
                    )
                    ->validationMessages([
                        'unique' => 'Ukuran ini sudah ada.',
                    ]),
            ])
            ->createOptionUsing(function (array $data) {
                return Size::firstOrCreate([
                    'size' => $data['size'],
                ])->id;
            }),

        TextInput::make('stock')
            ->numeric()
            ->required()
            ->minValue(0)
            ->default(0)
            ->extraInputAttributes([
                'onwheel' => 'event.preventDefault()',
            ]),
    ])
    ->columns(3)
    ->addable(true)
    ->deletable(true)
    ->reorderableWithButtons()
    ->reorderableWithDragAndDrop(false)
    ->orderColumn('sort_order')
    ->columnSpanFull(),
            TextInput::make('price')
                ->numeric()
                ->required()
                ->prefix('IDR')
                ->live(onBlur: true)
                ->extraInputAttributes([
                    'onwheel' => 'event.preventDefault()',
                ])
                ->columnSpan(1),

            Toggle::make('is_sale')->label('Sedang Sale')->live()->columnSpan(1),

            TextInput::make('sale_price')
                ->label('Harga Diskon')
                ->numeric()
                ->prefix('IDR')
                ->nullable()
                ->visible(fn($get) => $get('is_sale'))
                ->required(fn($get) => $get('is_sale'))
                ->lt('price')
                ->validationMessages([
                    'lt' => 'Harga diskon harus lebih rendah dari harga asli.',
                ])
                ->extraInputAttributes([
                    'onwheel' => 'event.preventDefault()',
                ])
                ->columnSpanFull(),

            RichEditor::make('description')->required(),

            FileUpload::make('thumbnail')->image()->directory('products/thumbnails')->disk('public')->required(),
Repeater::make('productImages')
    ->label('Product Images Gallery')
    ->relationship('productImages')
    ->schema([
        FileUpload::make('image')
            ->label('Gambar')
            ->image()
            ->directory('products/gallery')
            ->disk('public')
            ->required()
            ->columnSpan(1),

        Select::make('color_id')
            ->label('Warna')
            ->options(fn() => Color::pluck('name', 'id'))
            ->placeholder('Umum (tidak terikat warna)')
            ->nullable()
            ->preload()
            ->columnSpan(1),
    ])
    ->columns(2)
    ->addable(true)
    ->deletable(true)
    ->reorderableWithButtons()
    ->reorderableWithDragAndDrop(false)
    ->itemLabel(fn (array $state): ?string =>
        isset($state['color_id']) && $state['color_id']
            ? (Color::find($state['color_id'])?->name ?? 'Umum')
            : 'Umum'
    )
    ->collapsed()
    ->columnSpanFull(),
            Toggle::make('is_best_seller'),
        ]);
    }

    protected static function syncVariants($get, $set, string $trigger = 'colors'): void
{
    $colorIds = array_map('intval', $get('colors') ?? []);
    $sizeIds = array_map('intval', $get('sizes') ?? []);

    $existingVariants = collect($get('productVariants') ?? []);

    $existingMap = $existingVariants->keyBy(
        fn($v) => (int) ($v['color_id'] ?? 0) . '_' . (int) ($v['size_id'] ?? 0)
    );

    if ($trigger === 'colors') {
        $filteredSizeIds = array_values(
            array_filter($sizeIds, function ($sizeId) use ($colorIds, $existingMap) {
                foreach ($colorIds as $colorId) {
                    if ($existingMap->has($colorId . '_' . $sizeId)) {
                        return true;
                    }
                }

                return false;
            }),
        );

        $set('sizes', array_map('strval', $filteredSizeIds));
    } else {
        $filteredSizeIds = $sizeIds;
    }

    if (empty($colorIds) || empty($filteredSizeIds)) {
        return;
    }

    $newVariants = [];

    foreach ($colorIds as $colorId) {
        foreach ($filteredSizeIds as $sizeId) {
            $key = $colorId . '_' . $sizeId;

            if ($existingMap->has($key)) {
                $newVariants[] = $existingMap[$key];
            } else {
                $newVariants[] = [
                    'color_id' => $colorId,
                    'size_id' => $sizeId,
                    'stock' => 0,
                ];
            }
        }
    }

    $set('productVariants', $newVariants);
}

    public static function fillFromRecord(\App\Models\Product $product): array
    {
        $variants = $product
            ->productVariants()
            ->with(['color', 'size'])
            ->orderBy('sort_order')
            ->get();

        return [
            'colors' => $variants->pluck('color_id')->unique()->values()->map(fn($id) => (string) $id)->toArray(),
            'sizes' => $variants->pluck('size_id')->unique()->values()->map(fn($id) => (string) $id)->toArray(),
        ];
    }
}
