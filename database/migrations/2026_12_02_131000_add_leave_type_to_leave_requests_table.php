<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('leave_requests', 'leaveType')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                $table->string('leaveType', 50)->default('Other');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('leave_requests', 'leaveType')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                $table->dropColumn('leaveType');
            });
        }
    }
};
