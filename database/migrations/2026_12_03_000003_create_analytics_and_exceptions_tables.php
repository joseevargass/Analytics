<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->uuid('visitor_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->json('properties')->nullable();
            $table->string('path')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['key', 'created_at']);
            $table->index(['product_id', 'key']);
        });

        Schema::create('exceptions', function (Blueprint $table) {
            $table->id();
            $table->string('class');
            $table->text('message');
            $table->string('code')->nullable();
            $table->string('file');
            $table->unsignedInteger('line');
            $table->longText('trace')->nullable();
            $table->string('method', 10)->nullable();
            $table->string('url', 2048)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exceptions');
        Schema::dropIfExists('analytics');
    }
};
