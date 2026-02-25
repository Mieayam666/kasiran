<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // If the column doesn't exist, add it with a foreign key; otherwise only add the FK (if missing) and other columns.
        if (! Schema::hasColumn('products', 'uom_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('uom_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('base_unit')->nullable();
                $table->string('purchase_unit')->nullable();
                $table->string('conversion_factor')->nullable();
                $table->decimal('gross_margin', 10,2)->nullable();
            });
        } else {
            // Make the existing column nullable in case it has invalid default values and
            // remove problematic values before adding the foreign key.
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedBigInteger('uom_id')->nullable()->change();
            });

            // Set invalid values (e.g. 0) to NULL so the FK can be added cleanly.
            DB::table('products')->where('uom_id', 0)->update(['uom_id' => null]);

            Schema::table('products', function (Blueprint $table) {
                // add foreign key constraint if it doesn't already exist
                $table->foreign('uom_id')->references('id')->on('uoms')->cascadeOnDelete();
                $table->string('base_unit')->nullable();
                $table->string('purchase_unit')->nullable();
                $table->string('conversion_factor')->nullable();
                $table->decimal('gross_margin', 10,2)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            //
        });
    }
};
