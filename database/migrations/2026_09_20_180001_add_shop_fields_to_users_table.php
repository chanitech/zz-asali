<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('company_name')->nullable()->after('phone');
            $table->string('wholesale_status', 16)->default('none')->after('company_name')->index();
            $table->timestamp('wholesale_approved_at')->nullable()->after('wholesale_status');
            $table->boolean('is_active')->default(true)->after('wholesale_approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['wholesale_status']);
            $table->dropColumn(['phone', 'company_name', 'wholesale_status', 'wholesale_approved_at', 'is_active']);
        });
    }
};
