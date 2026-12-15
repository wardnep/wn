<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journey_items', function (Blueprint $table) {
            $table->boolean('has_news')->default(false)->after('grade');
        });
    }

    public function down(): void
    {
        Schema::table('journey_items', function (Blueprint $table) {
            $table->dropColumn('has_news');
        });
    }
};
