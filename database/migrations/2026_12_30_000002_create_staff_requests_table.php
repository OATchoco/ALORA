<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->boolean('is_rest_day')->default(false)->after('break_minutes');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('ot_eligible')->default(false)->after('allowance_rm');
        });

        // First Schedule wage threshold (RM 4,000). HR Admin can switch it on for contractual entitlement.
        DB::table('employees')->where('base_salary_rm', '<=', 4000)->update(['ot_eligible' => true]);
        DB::table('employees')->where('email', 'staff@alora.demo')->update(['ot_eligible' => true]);

        Schema::create('staff_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('request_type', 20)->index();
            $table->string('leave_category', 10)->nullable();
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->foreignId('target_shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->foreignId('swap_with_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('swap_with_shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->decimal('overtime_hours', 4, 1)->nullable();
            $table->decimal('manual_ot_amount', 10, 2)->nullable();
            $table->string('day_type', 20)->nullable();
            $table->string('reason', 255);
            $table->string('input_channel', 10)->default('gui');
            $table->json('checks')->nullable();
            $table->string('status', 30)->index();
            $table->foreignId('reviewer_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('email_logs', function (Blueprint $table) {
            $table->foreignId('staff_request_id')->nullable()->after('id')->constrained('staff_requests')->nullOnDelete();
        });

        $this->copyLeaveRequests();
    }

    /**
     * Carry the old leave_requests rows over. The old table itself is left untouched.
     */
    private function copyLeaveRequests(): void
    {
        foreach (DB::table('leave_requests')->orderBy('id')->get() as $old) {
            $requester = DB::table('users')->find($old->requested_by_user_id);
            $managerUserId = DB::table('departments')->where('id', $old->department_id)->value('manager_user_id');
            $goesToManager = $requester?->role === 'staff' && $managerUserId && $managerUserId !== $old->requested_by_user_id;

            $newId = DB::table('staff_requests')->insertGetId([
                'employee_id' => $old->employee_id,
                'request_type' => 'leave',
                'leave_category' => $old->leave_type === 'medical' ? 'sick' : 'annual',
                'start_date' => $old->leave_date,
                'end_date' => $old->leave_date,
                'reason' => $old->reason,
                'input_channel' => 'ai_chat',
                'status' => $old->status === 'pending_review'
                    ? ($goesToManager ? 'pending_manager' : 'pending_hr_approval')
                    : $old->status,
                'reviewer_id' => $old->reviewed_by_user_id
                    ? DB::table('employees')->where('user_id', $old->reviewed_by_user_id)->value('id')
                    : null,
                'review_notes' => $old->review_comment,
                'reviewed_at' => $old->reviewed_at,
                'created_at' => $old->created_at,
                'updated_at' => $old->updated_at,
            ]);

            DB::table('email_logs')->where('leave_request_id', $old->id)->update(['staff_request_id' => $newId]);
        }
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_request_id');
        });
        Schema::dropIfExists('staff_requests');
        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn('ot_eligible'));
        Schema::table('shifts', fn (Blueprint $table) => $table->dropColumn('is_rest_day'));
    }
};
