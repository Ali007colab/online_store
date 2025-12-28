<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('quantity'); // الكمية المضافة او المحذوفة
            $table->enum('type', ['in', 'out']); // in = إضافة، out = إخراج/بيع
            $table->string('reference_type')->nullable(); // order, adjustment, return, etc.
            $table->unsignedBigInteger('reference_id')->nullable(); // order_id مثلاً
            $table->text('notes')->nullable();
            $table->timestamp('transaction_date'); // تاريخ العملية
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
