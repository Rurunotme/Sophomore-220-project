<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeTimePunch;

class WebController extends Controller
{
    public function home(){
        return view('home');
    }

    public function viewlogin(){

        $employeeCount = Employee::where('roleID', '!=', 1)
        ->where('departmentID', '!=', 1)
        ->where('isCurrentEmployee', true)
        ->count();

        $presentToday = EmployeeTimePunch::join('employees', 'employee_time_punches.employeeID', '=', 'employees.employeeID')
            ->where('employee_time_punches.punchIn', '>=', today())
            ->where('employee_time_punches.punchIn', '<', today()->addDay())
            ->where('employees.roleID', '!=', 1)
            ->where('employees.departmentID', '!=', 1)
            ->where('employees.isCurrentEmployee', true)
            ->distinct()
            ->count('employee_time_punches.employeeID');

        $departmentCount = Department::where('departmentID', '!=', 1)->count();

        return view('login', compact('employeeCount', 'presentToday', 'departmentCount'));
    }

    public function login(Request $request){

        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($validated, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if (($user->roleID!=1&&$request->role==='admin')||($user->roleID===1&&$request->role==='employee')){
                return view('login');
            }
            if($user->roleID===1){
                return redirect('admin/overview');
            }
            else{
                return redirect('employee/workspace');
            }
        }
        return view('login');
    }

    public function logout(Request $request){
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
