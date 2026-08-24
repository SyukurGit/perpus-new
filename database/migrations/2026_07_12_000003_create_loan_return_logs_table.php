<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_return_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_pembayaran_id')->nullable()->constrained('laporan_pembayaran')->nullOnDelete();
            $table->foreignId('laporan_item_id')->nullable()->constrained('laporan_items')->nullOnDelete();
            $table->string('loan_id')->index();
            $table->string('member_id')->nullable()->index();
            $table->string('member_name')->nullable();
            $table->string('item_code')->nullable();
            $table->string('title')->nullable();
            $table->string('payment_method')->nullable()->index();
            $table->string('source')->nullable()->index();
            $table->boolean('success')->default(false)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->json('request_payload')->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->string('attempted_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_return_logs');
    }
};
