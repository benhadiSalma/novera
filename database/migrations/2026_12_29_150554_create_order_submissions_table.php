<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_submissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();

            $table->string('source_type');
            $table->text('source_text')->nullable();
            $table->string('agent');
            $table->string('status')->default('processing');
            $table->json('result')->nullable();
            $table->decimal('processing_time_ms', 12, 2)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_submissions');
    }
};
