<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Random public code for storefront URLs (/products/k7m2x9qf4a) so the
 * database id isn't exposed. New products get one automatically (see Product::booted).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('public_id', 16)->nullable()->unique()->after('id');
        });

        // Backfill existing products
        $taken = [];
        foreach (DB::table('products')->whereNull('public_id')->pluck('id') as $id) {
            do {
                $code = Str::lower(Str::random(10));
            } while (isset($taken[$code]));
            $taken[$code] = true;

            DB::table('products')->where('id', $id)->update(['public_id' => $code]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
