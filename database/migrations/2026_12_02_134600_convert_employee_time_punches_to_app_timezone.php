<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->convertPunchTimes('UTC', config('app.timezone'));
    }

    public function down(): void
    {
        $this->convertPunchTimes(config('app.timezone'), 'UTC');
    }

    private function convertPunchTimes(string $fromTimezone, string $toTimezone): void
    {
        DB::table('employee_time_punches')
            ->orderBy('punchID')
            ->chunkById(100, function ($punches) use ($fromTimezone, $toTimezone) {
                foreach ($punches as $punch) {
                    $times = [
                        'punchIn' => Carbon::parse($punch->punchIn, $fromTimezone)
                            ->setTimezone($toTimezone)
                            ->format('Y-m-d H:i:s'),
                    ];

                    if ($punch->punchout !== null) {
                        $times['punchout'] = Carbon::parse($punch->punchout, $fromTimezone)
                            ->setTimezone($toTimezone)
                            ->format('Y-m-d H:i:s');
                    }

                    DB::table('employee_time_punches')
                        ->where('punchID', $punch->punchID)
                        ->update($times);
                }
            }, 'punchID', 'punchID');
    }
};
