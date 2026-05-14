<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocoa_exports', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();

            $table->unsignedBigInteger('cocoa_beans_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_beans_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_beans_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('cocoa_shell_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_shell_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_shell_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('cocoa_cake_undefatted_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_cake_undefatted_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_cake_undefatted_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('cocoa_cake_defatted_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_cake_defatted_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_cake_defatted_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('cocoa_butter_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_butter_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_butter_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('cocoa_powder_quantity_ton')->nullable();
            $table->unsignedBigInteger('cocoa_powder_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('cocoa_powder_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('chocolate_quantity_ton')->nullable();
            $table->unsignedBigInteger('chocolate_value_rm_thousand')->nullable();
            $table->unsignedBigInteger('chocolate_fob_rm_per_ton')->nullable();

            $table->unsignedBigInteger('total_value_rm_thousand')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cocoa_exports');
    }
};
