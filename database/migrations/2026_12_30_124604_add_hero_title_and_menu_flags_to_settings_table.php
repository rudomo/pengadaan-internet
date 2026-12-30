<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('hero_title')->nullable();
            $table->boolean('show_packages')->default(true);
            $table->boolean('show_timeline')->default(true);
            $table->boolean('show_market_sounding')->default(true);
            $table->boolean('show_login')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['hero_title', 'show_packages', 'show_timeline', 'show_market_sounding', 'show_login']);
        });
    }
};
