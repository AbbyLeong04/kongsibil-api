<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 先检查有没有，避免栏位已经存在时出错
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 15)->default('');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['owner', 'tenant'])->default('tenant');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role']);
        });
    }
};