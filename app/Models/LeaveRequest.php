<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $primaryKey = 'requestID';
    public $timestamps = false;
    protected $fillable = [
    'employeeID',
    'leaveType',
    'reason',
    'status',
    'leaveDate',
    'returnDate',
];

    protected function casts(): array
    {
        return [
            'leaveDate' => 'date',
            'returnDate' => 'date',
        ];
    }
}
