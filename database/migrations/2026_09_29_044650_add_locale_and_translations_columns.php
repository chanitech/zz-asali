<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two-language storefront (Kiswahili / English):
 *  - `locale` on users and orders, so emails reach a customer in the language they shopped in;
 *  - `translations` JSON on public content, e.g. {"sw": {"name": "..."}}. The plain columns
 *    stay the English text and the fallback whenever a translation is missing.
 */
return new class extends Migration
{
    private const TRANSLATABLE = [
        'categories', 'products', 'product_variants', 'attributes', 'attribute_values',
        'pages', 'banners', 'testimonials', 'shipping_zones', 'shipping_methods',
    ];

    public function up(): void
    {
        foreach (['users', 'orders'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('locale', 5)->nullable());
        }

        foreach (self::TRANSLATABLE as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['users', 'orders'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('locale'));
        }

        foreach (self::TRANSLATABLE as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('translations'));
        }
    }
};
