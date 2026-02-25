<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\BaseUnit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Uom;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;



class PurchaseForm
{

    public static function generatePurchaseNumber()
    {
        return DB::transaction(function () {
            $year = date('Y');

            $last = Purchase::whereYear('created_at', $year)
            ->lockForUpdate()
            ->orderByDesc('purchase_number')
            ->first();

            if ($last) {

                $lastNumber = intval(substr($last->purchase_number, -4));
                $next = $lastNumber + 1;
            }else {
                $next = 1;
            }

            $number = str_pad($next, 4, '0', STR_PAD_LEFT);

            return "PO-$year-$number";
        });
    }
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            FusedGroup::make([
                TextInput::make('purchase_number')
                    ->default(fn() => self::generatePurchaseNumber())
                    ->hiddenLabel()
                    ->disabled()
                    ->dehydrated()
                    ->prefix('Purchase Number')
                    ->required()
                    ->columnSpanFull(),

                Select::make('user_id')
                    ->default(Auth::id())
                    ->options([Auth::id() => Auth::user()->name])
                    ->hiddenLabel()
                    ->disabled()
                    ->dehydrated()
                    ->prefix('Created By:')
                    ->required()
                    ->columnSpanFull(),
            ])->columnSpanFull(),

            Group::make([
                Fieldset::make('Purchase Header')
                    ->schema([
                        Select::make('supplier_id')
                            ->label('Supplier Name')
                            ->relationship('supplier', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        DatePicker::make('purchase_date')
                            ->label('Purchase Date'),

                        DatePicker::make('received_date')
                            ->label('Received Date'),
                    ])
                    ->columns(3),

                Fieldset::make('Purchase Details')
                    ->schema([
                        Repeater::make('purchase_details')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([

                                Select::make('product_id')
                                    ->relationship('product', 'name')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $product = Product::with(['BaseUnit', 'PurchaseUnit'])->find($state);


                                        if (!$product) return; 

                                        if (!$get('purchase_unit')) {
                                                $set('purchase_unit', $product->purchase_unit);
                                            }

                                        if(!$get('base_unit')) {
                                                $set('base_unit', $product->base_unit);
                                            }

                                            $set('conversion', $product->conversion_factor);

                                        if(!$get('qty'))

                                             {
                                                $set('qty', 1);
                                        }

                                         $set('total_qty', $product->conversion_factor * $get('qty'));

                                    })->columnSpan(2),

                                    TextInput::make('price')
                                        ->label('Price')
                                        ->prefix('IDR ')
                                        ->numeric()
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                            $qty = $get('qty') ?? 1;
                                            $set('subtotal', $qty * $state);

                                            $items = $get('../../purchase_details') ?? [];
                                            $subtotal = collect($items)->sum(fn ($i) => $i['subtotal'] ?? 0);

                                            $set('../../total_before_tax', $subtotal);

                                            $tax = $get('../../tax_rate') ?? 11;
                                            $taxAmount = ($tax /100) * $subtotal;
                                            $set ('../../tax_amount', $taxAmount);

                                            $discount = $get('../../discount') ?? 0;
                                            $discountAmount = ($discount /100) * $subtotal;
                                            $set ('../../discount_amount', $discountAmount);

                                            $set('../../total_payment', $subtotal + $taxAmount - $discountAmount);
                                        }),

                                FusedGroup::make()
                                    ->label('Quantity')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('qty')
                                            ->label('Quantity')
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(1)
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                                $price = $get('price') ?? 0;
                                                $conversion = $get('conversion') ?? 1;

                                                $set('subtotal', $state * $price);
                                                $set('total_qty', $state * $conversion);

                                                $items = $get('../../purchase_details') ?? [];
                                                $subtotal = collect($items)->sum(fn ($i) => $i['subtotal'] ?? 0);

                                                $set('../../total_before_tax', $subtotal);

                                                $tax = $get('../../tax_rate') ?? 11;
                                                $taxAmount = ($tax /100) * $subtotal;
                                                $set ('../../tax_amount', $taxAmount);

                                                $discount = $get('../../discount') ?? 0;
                                                $discountAmount = ($discount /100) * $subtotal;
                                                $set ('../../discount_amount', $discountAmount);

                                                $set('../../total_payment', $subtotal + $taxAmount - $discountAmount);
                                            })
                                            ->label('Quantity')
                                            ->default(1)
                                            ->minValue(1),

                                        Select::make('purchase_unit')
                                            ->options(Uom::pluck('name', 'id'))
                                            ->placeholder('Unit')
                                            ->label('Purchase Unit'),
                                    ]),

                                TextInput::make('conversion')
                                    ->hidden(),

                                FusedGroup::make()
                                    ->label('Total Quantity')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('total_qty')
                                            ->label('Total Quantity'),

                                        Select::make('base_unit')
                                            ->options(BaseUnit::pluck('name', 'id'))
                                            ->placeholder('Unit')
                                            ->label('Base Unit'),
                                    ]),

                                TextInput::make('subtotal')
                                    ->label('Subtotal')
                                    ->prefix('IDR ')
                                    ->readOnly(),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),
            ])->columnSpan(2),

            Fieldset::make('Payment Information')
                ->schema([
                    Select::make('status')
                        ->options([
                            'draft' => 'Draft',
                            'received' => 'Received',
                            'cancelled' => 'Cancelled',
                        ])
                        ->default('draft')
                        ->required()
                        ->columnSpanFull(),

                    TextInput::make('total_before_tax')
                        ->prefix('IDR ')
                        ->numeric()
                        ->readOnly()
                        ->columnSpanFull(),

                    FusedGroup::make([
                        TextInput::make('tax_rate')
                            ->default(11)
                            ->suffix('%')
                            ->numeric()
                            ->readOnly(),

                        TextInput::make('tax_amount')
                            ->prefix('IDR ')
                            ->numeric()
                            ->readOnly(),
                    ])
                        ->columns(2)
                        ->columnSpanFull()
                        ->label('Tax'),

                    FusedGroup::make([
                        TextInput::make('discount')
                            ->default(0)
                            ->suffix('%')
                            ->numeric()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                $subtotal = $get('total_before_tax') ?? 0;
                                $tax = $get('../../tax_rate') ?? 11;
                                $taxAmount = ($tax /100) * $subtotal;
                                $set ('tax_amount', $taxAmount);

                                $discount = $get('../../discount') ?? 0;
                                $discountAmount = ($discount /100) * $subtotal;
                                $set ('discount_amount', $discountAmount);

                                $set('../../total_payment', $subtotal + $taxAmount - $discountAmount);
                            }),

                        TextInput::make('discount_amount')
                            ->prefix('IDR ')
                            ->numeric()
                            ->readOnly(),
                    ])
                        ->columns(2)
                        ->columnSpanFull()
                        ->label('Discount'),

                    TextInput::make('total_payment')
                        ->prefix('IDR ')
                        ->numeric()
                        ->readOnly()
                        ->columnSpanFull(),

                    Select::make('status_payment')
                        ->options([
                            'paid' => 'Paid',
                            'unpaid' => 'Unpaid',
                        ])
                        ->required(),

                    Select::make('payment_metho')
                        ->options([
                            'cash' => 'Cash',
                            'credit' => 'Credit',
                            'debit' => 'Debit',
                        ])
                        ->default('cash')
                        ->required(),
                ])
                ->columnSpan(1),

        ])->columns(3);
    }
}
