<?php
use Illuminate\Support\Facades\DB;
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
        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->increments('shiftID');
            $table->unsignedInteger('scheduleID');
            $table->foreign('scheduleID')->references('scheduleID')->on('employee_schedules');
            $table->datetime('startTime');
            $table->datetime('endTime');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("
                CREATE TRIGGER employee_shifts_check_times_insert
                BEFORE INSERT ON employee_shifts
                WHEN NEW.endTime <= NEW.startTime
                BEGIN
                    SELECT RAISE(ABORT, 'endTime must be after startTime');
                END
            ");
            DB::unprepared("
                CREATE TRIGGER employee_shifts_check_times_update
                BEFORE UPDATE ON employee_shifts
                WHEN NEW.endTime <= NEW.startTime
                BEGIN
                    SELECT RAISE(ABORT, 'endTime must be after startTime');
                END
            ");
        } else {
            DB::statement('ALTER TABLE employee_shifts ADD CONSTRAINT chk_shift_times CHECK (endTime > startTime)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_shifts');
    }
};
