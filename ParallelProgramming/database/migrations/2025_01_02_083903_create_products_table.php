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
        Schema::create('products', function (Blueprint $table) 
        {
            $table->id();
            $table->string('name');
            $table->text('description');
          //  $table->string('image');
            $table->decimal('price', 8, 2); // Adjust precision and scale as needed
            $table->unsignedBigInteger('store_id');
            $table->integer('quantity')->default(0);
            $table->timestamps();

            // Foreign Key Constraint
            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
