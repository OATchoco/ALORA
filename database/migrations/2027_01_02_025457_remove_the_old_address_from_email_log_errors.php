<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The first delivery notes named the personal address. The note used today says the same without an address.
     */
    public function up(): void
    {
        DB::table('email_logs')->where('error_message', 'like', '%to deliver live to %@%')->update([
            'error_message' => 'Saved to Email Outbox only. MAIL_USERNAME and MAIL_PASSWORD (Gmail App Password) are not set.',
        ]);
    }

    public function down(): void {}
};
