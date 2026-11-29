<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['status', 'created_at']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unique(['order_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropUnique(['order_id', 'product_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
        });
    }
};
