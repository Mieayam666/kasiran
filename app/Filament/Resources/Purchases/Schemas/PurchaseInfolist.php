<?php

namespace App\Filament\Resources\Purchases\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make()
                        ->label('Purchase Information')
                            ->schema([
                                TextEntry::make('purchase_number')
                                    ->label('Purchase Number'),
                                TextEntry::make('user.name')
                                    ->label('Created By'),

                                TextEntry::make('purchase_date')
                                    ->label('Purchase Date')
                                    ->date()
                                    ->placeholder('-'),
                                TextEntry::make('received_date')
                                    ->label('Received Date')
                                    ->date()
                                    ->placeholder('-'),
                            ])->columns(2),

                        Section::make()
                            ->schema([
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge(),
                                TextEntry::make('status_payment')
                                    ->label('Status Payment')
                                    ->badge(),
                                TextEntry::make('payment_method')
                                    ->label('Payment Method')
                                    ->badge(),
                            ])->columns(3),

                    ])->columnSpan(2),
                

                    Section::make()
                        ->label('Supplier Information')
                        ->schema([
                            TextEntry::make('supplier.name')
                                ->label('Supplier Name'),
                            TextEntry::make('supplier.address')
                                ->label('address'),
                            TextEntry::make('supplier.phone')
                                ->label('phone'),
                        ]),

                        Group::make()
                            ->schema([
                                Section::make()
                                ->label('Purchase Details')
                                    ->schema([
                                        RepeatableEntry::make('purchase_details')
                                            ->schema([
                                                ImageEntry::make('product.image')
                                                ->label('image'),

                                                TextEntry::make('product.name')
                                                    ->label('Product Name'),

                                                TextEntry::make('price')
                                                    ->label('Price'),
                                                    
                                                TextEntry::make('Quantity')
                                                    ->state(function($record) {
                                                        return $record->qty . ' ' . $record->purchase_unit;
                                                    }),

                                                TextEntry::make(' Total Quantity')
                                                    ->state(function($record) {
                                                        return $record->total_qty . ' ' . $record->base_unit;
                                                    }),

                                                TextEntry::make('subtotal')
                                                    ->label('Subtotal'),

                                        ])->columns(6),
                                    ]),

                                    Section::make()
                                        ->label('summary')
                                        ->schema([
                                            TextEntry::make('total_before_tax')
                                                ->label('Subtotal')
                                                ->money('IDR'),
                                            TextEntry::make('tax_rate')
                                                ->label('Tax (%)'),
                                            TextEntry::make('tax_amount')
                                                ->label('Tax Amount')
                                                ->money('IDR'),
                                            TextEntry::make('discount')
                                                ->label('Discount (%)'),
                                            TextEntry::make('discount_amount')
                                                ->label('Discount Amount')
                                                ->money('IDR'),
                                            TextEntry::make('total_payment')
                                                ->label('Total Payment')
                                                ->money('IDR'),
                                        ])->columns(6)

                            ])->columnSpanFull(),

            ])->columns(3);
    }
}
