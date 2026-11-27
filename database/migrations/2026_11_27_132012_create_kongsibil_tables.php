<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->enum('type', ['room', 'bathroom', 'common']);
            // 平面图上的位置和大小，单位是"格"（整间屋子是 10 × 10 格）
            $table->decimal('x', 4, 1);
            $table->decimal('y', 4, 1);
            $table->decimal('w', 4, 1);
            $table->decimal('h', 4, 1);
            // 房间 = 月租；厕所和公共空间 = 每月花费
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['house_id', 'name']); // 同一间屋子里名称不能重复
        });

        // 共用空间（厕所、厨房）由哪些房间共用
        Schema::create('space_shares', function (Blueprint $table) {
            $table->foreignId('space_id')->constrained('spaces')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('spaces')->cascadeOnDelete();
            $table->primary(['space_id', 'room_id']);
        });

        Schema::create('tenancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('spaces')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->date('move_in');
            $table->date('move_out')->nullable(); // null = 还住在这里
            $table->timestamps();
        });

        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('spaces')->cascadeOnDelete();
            $table->string('code', 8)->unique(); // 例如 TSR-4821
            $table->date('move_in');
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('utilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7); // 例如 2026-11
            $table->decimal('tnb', 10, 2)->default(0);
            $table->decimal('water', 10, 2)->default(0);
            $table->decimal('wifi', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['house_id', 'month']);
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7);
            $table->date('due_date');
            $table->decimal('total', 10, 2);
            $table->enum('status', ['unpaid', 'checking', 'paid'])->default('unpaid');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['tenancy_id', 'month']); // 一个住户一个月只有一张账单
        });

        Schema::create('bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['room', 'shared', 'utility']);
            $table->string('label'); // 例如 "Bath 2 (2 rooms)"
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // 删除顺序和建立顺序相反，先删依赖别人的表
        Schema::dropIfExists('bill_items');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('utilities');
        Schema::dropIfExists('invites');
        Schema::dropIfExists('tenancies');
        Schema::dropIfExists('space_shares');
        Schema::dropIfExists('spaces');
        Schema::dropIfExists('houses');
    }
};