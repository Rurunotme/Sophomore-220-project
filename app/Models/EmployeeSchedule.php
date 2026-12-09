<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeSchedule extends Model
{
    protected $primaryKey = 'scheduleID';
    public $timestamps = false;  
    protected $fillable = [
        'employeeID',
        'scheduleMonth',
    ];

    public function shifts()
    {
        return $this->hasMany(EmployeeShift::class, 'scheduleID', 'scheduleID');
    }
}
