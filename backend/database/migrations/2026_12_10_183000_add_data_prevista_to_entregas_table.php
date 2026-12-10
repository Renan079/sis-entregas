<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('entregas')) {
            return;
        }

        if (!Schema::hasColumn('entregas', 'data_prevista')) {
            Schema::table('entregas', function (Blueprint $table) {
                $table->date('data_prevista')
                    ->nullable()
                    ->after('numero_pedido');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('entregas')) {
            return;
        }

        if (Schema::hasColumn('entregas', 'data_prevista')) {
            Schema::table('entregas', function (Blueprint $table) {
                $table->dropColumn('data_prevista');
            });
        }
    }
};