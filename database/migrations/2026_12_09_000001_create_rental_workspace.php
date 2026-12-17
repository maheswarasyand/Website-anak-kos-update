<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('kos_name');
            $table->string('room_name');
            $table->unsignedInteger('monthly_price');
            $table->date('move_in');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['room_id','status']);
            $table->index(['user_id','status']);
        });
        Schema::create('rental_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->restrictOnDelete();
            $table->date('period');
            $table->date('due_date');
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['rental_id','period']);
        });
        Schema::create('rental_payment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_invoice_id')->constrained()->restrictOnDelete();
            $table->string('reference', 100);
            $table->date('paid_on');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 300)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('rental_payment_reports');
        Schema::dropIfExists('rental_invoices');
        Schema::dropIfExists('rentals');
    }
};
