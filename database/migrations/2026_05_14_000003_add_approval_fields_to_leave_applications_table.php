<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('user_id');
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->text('decision_note')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by_user_id');
            $table->dropColumn('approved_at');
            $table->dropColumn('decision_note');
        });
    }
};
