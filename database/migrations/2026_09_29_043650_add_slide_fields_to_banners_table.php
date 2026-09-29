<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('eyebrow')->nullable()->after('placement');
            $table->string('secondary_cta_label')->nullable()->after('cta_url');
            $table->string('secondary_cta_url')->nullable()->after('secondary_cta_label');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['eyebrow', 'secondary_cta_label', 'secondary_cta_url']);
        });
    }
};
