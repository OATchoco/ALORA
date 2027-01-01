<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Every workflow email belongs to the HR inbox, so older rows should not show the personal address used before it.
     */
    public function up(): void
    {
        $inbox = (string) config('mail.alora_notify_email');

        foreach (DB::table('email_logs')->where('recipient_email', '<>', $inbox)->get() as $email) {
            DB::table('email_logs')->where('id', $email->id)->update([
                'recipient_email' => $inbox,
                'body_html' => str_replace($email->recipient_email, $inbox, $email->body_html),
                'body_text' => str_replace($email->recipient_email, $inbox, $email->body_text),
            ]);
        }
    }

    /**
     * The earlier address is deliberately not kept, so there is nothing to put back.
     */
    public function down(): void {}
};
