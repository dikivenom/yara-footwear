<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Color;
use App\Models\Size;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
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
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->columnSpan(1),

                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->required()
                    ->columnSpan(1),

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
                                    ->unique(table: \App\Models\Color::class, column: 'name')
                                    ->validationMessages([
                                        'unique' => 'Warna ini sudah ada.',
                                    ]),
                            ])
                            ->createOptionUsing(function (array $data) {
                                return Color::firstOrCreate(['name' => $data['name']])->id;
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
                                    ->unique(table: \App\Models\Size::class, column: 'size')
                                    ->validationMessages([
                                        'unique' => 'Ukuran ini sudah ada.',
                                    ]),
                            ])
                            ->createOptionUsing(function (array $data) {
                                return Size::firstOrCreate(['size' => $data['size']])->id;
                            }),

                        TextInput::make('stock')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0),

                        Hidden::make('sort_order'),
                    ])
                    ->columns(3)
                    ->addable(true)
                    ->deletable(true)
                    ->reorderable(true)
                    ->orderColumn('sort_order')
                    ->columnSpanFull(),

                TextInput::make('price')
                    ->numeric()
                    ->required()
                    ->prefix('IDR'),

                RichEditor::make('description')
                    ->required(),

                FileUpload::make('thumbnail')
                    ->image()
                    ->directory('products/thumbnails')
                    ->disk('public')
                    ->required(),

                Repeater::make('productImages')
                    ->label('Product Images Gallery')
                    ->relationship('productImages')
                    ->schema([
                        FileUpload::make('image')
                            ->image()
                            ->directory('products/gallery')
                            ->disk('public')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->addable(true)
                    ->deletable(true)
                    ->reorderable(true)
                    ->columnSpanFull(),

                Repeater::make('productColorImages')
                    ->label('Foto Per Warna')
                    ->relationship('productColorImages')
                    ->schema([
                        Select::make('color_id')
                            ->label('Warna')
                            ->options(fn() => Color::pluck('name', 'id'))
                            ->required()
                            ->preload()
                            ->disablePlaceholderSelection()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Warna')
                                    ->required()
                                    ->unique(table: \App\Models\Color::class, column: 'name')
                                    ->validationMessages([
                                        'unique' => 'Warna ini sudah ada.',
                                    ]),
                            ])
                            ->createOptionUsing(function (array $data) {
                                return Color::firstOrCreate(['name' => $data['name']])->id;
                            }),

                        FileUpload::make('image')
                            ->label('Foto Warna')
                            ->image()
                            ->directory('product-colors')
                            ->disk('public')
                            ->required(),
                    ])
                    ->columns(2)
                    ->addable(true)
                    ->deletable(true)
                    ->columnSpanFull(),


                Toggle::make('is_best_seller'),
                Toggle::make('is_sale')->label('Sale'),
            ]);
    }

    protected static function syncVariants($get, $set, string $trigger = 'colors'): void
    {
        $colorIds = array_map('intval', $get('colors') ?? []);
        $sizeIds  = array_map('intval', $get('sizes') ?? []);

        $existingVariants = collect($get('productVariants') ?? []);
        $existingMap = $existingVariants->keyBy(
            fn($v) => (int)($v['color_id'] ?? 0) . '_' . (int)($v['size_id'] ?? 0)
        );

        if ($trigger === 'colors') {
            $filteredSizeIds = array_values(array_filter($sizeIds, function ($sizeId) use ($colorIds, $existingMap) {
                foreach ($colorIds as $colorId) {
                    if ($existingMap->has($colorId . '_' . $sizeId)) {
                        return true;
                    }
                }
                return false;
            }));

            $set('sizes', array_map('strval', $filteredSizeIds));
        } else {
            // Trigger dari sizes, pakai sizeIds apa adanya
            $filteredSizeIds = $sizeIds;
        }

        if (empty($colorIds) || empty($filteredSizeIds)) {
            return;
        }

        $newVariants = [];
        $index = 0;

        foreach ($colorIds as $colorId) {
            foreach ($filteredSizeIds as $sizeId) {
                $key = $colorId . '_' . $sizeId;

                if ($existingMap->has($key)) {
                    $newVariants[] = $existingMap[$key];
                } else {
                    $newVariants[] = [
                        'color_id'   => $colorId,
                        'size_id'    => $sizeId,
                        'stock'      => 0,
                        'sort_order' => $index,
                    ];
                }

                $index++;
            }
        }

        $set('productVariants', $newVariants);
    }

    public static function fillFromRecord(\App\Models\Product $product): array
    {
        $variants = $product->productVariants()->with(['color', 'size'])->orderBy('sort_order')->get();

        return [
            'colors' => $variants->pluck('color_id')->unique()->values()->map(fn($id) => (string) $id)->toArray(),
            'sizes'  => $variants->pluck('size_id')->unique()->values()->map(fn($id) => (string) $id)->toArray(),
        ];
    }
}
