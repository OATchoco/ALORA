<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * An HR Admin cannot approve their own request, so an existing demo database needs a second one.
     * A fresh database gets the same account from DatabaseSeeder.
     */
    public function up(): void
    {
        $employee = DB::table('employees')->where('employee_code', 'EMP-012')->whereNull('user_id')->first();

        if (! $employee
            || ! DB::table('users')->where('email', 'admin@alora.demo')->exists()
            || DB::table('users')->where('email', 'admin2@alora.demo')->exists()) {
            return;
        }

        $userId = DB::table('users')->insertGetId([
            'name' => $employee->full_name,
            'email' => 'admin2@alora.demo',
            'role' => 'hr_admin',
            'job_title' => $employee->position,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('employees')->where('id', $employee->id)->update(['user_id' => $userId]);
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'admin2@alora.demo')->delete();
    }
};
