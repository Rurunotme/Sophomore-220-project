<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeTimePunch extends Model
{
    protected $primaryKey = 'punchID';
    public $timestamps = false;

    protected $fillable = [
        'employeeID',
        'punchIn',
        'punchout',
    ];

    protected function casts(): array
    {
        return [
            'punchIn' => 'datetime',
            'punchout' => 'datetime',
        ];
    }

    public function getDurationAttribute(): string
    {
        $seconds = (int) $this->punchIn->diffInSeconds($this->punchout ?? now(), true);

        return intdiv($seconds, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm';
    }
}
