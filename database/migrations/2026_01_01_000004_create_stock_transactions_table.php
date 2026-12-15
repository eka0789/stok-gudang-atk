<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 40)->unique();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20)->index();
            $table->string('direction', 3)->index();
            $table->unsignedInteger('quantity');
            $table->integer('signed_quantity');
            $table->date('transaction_date')->index();
            $table->string('supplier_name', 150)->nullable();
            $table->string('destination', 150)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('reference_transaction_id')->nullable()->constrained('stock_transactions')->restrictOnDelete();
            $table->foreignId('stock_opname_id')->nullable()->constrained('stock_opnames')->restrictOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['item_id', 'transaction_date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
