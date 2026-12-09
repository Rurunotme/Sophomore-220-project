<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeShift extends Model
{
    protected $primaryKey = 'shiftID';
    public $timestamps = false;
    protected $fillable = [
        'scheduleID',
        'startTime',
        'endTime',
    ];

    public function schedule()
    {
        return $this->belongsTo(EmployeeSchedule::class, 'scheduleID', 'scheduleID');
    }
}
