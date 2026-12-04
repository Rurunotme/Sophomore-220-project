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
        Schema::create('employee_time_punches', function (Blueprint $table) {
            $table->increments('punchID');
            $table->unsignedInteger('employeeID');
            $table->foreign('employeeID')->references('employeeID')->on('employees');
            $table->datetime('punchIn')->useCurrent();
            $table->datetime('punchout')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("
                CREATE TRIGGER employee_time_punches_check_times_insert
                BEFORE INSERT ON employee_time_punches
                WHEN NEW.punchout IS NOT NULL AND NEW.punchout <= NEW.punchIn
                BEGIN
                    SELECT RAISE(ABORT, 'punchout must be after punchIn');
                END
            ");
            DB::unprepared("
                CREATE TRIGGER employee_time_punches_check_times_update
                BEFORE UPDATE ON employee_time_punches
                WHEN NEW.punchout IS NOT NULL AND NEW.punchout <= NEW.punchIn
                BEGIN
                    SELECT RAISE(ABORT, 'punchout must be after punchIn');
                END
            ");
        } else {
            DB::statement('ALTER TABLE employee_time_punches ADD CONSTRAINT chk_punch_times CHECK (punchout IS NULL OR punchout > punchIn)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_time_punches');
    }
};
