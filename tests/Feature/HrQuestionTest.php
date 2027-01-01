<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\PolicyDocument;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HrQuestionTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-20 10:00:00'));
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();

        $this->staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $this->admin = User::where('email', 'admin@alora.demo')->firstOrFail();
    }

    /**
     * @return list<array{string, string}>
     */
    public static function commonQuestions(): array
    {
        return [
            ['Bila gaji bulan ini masuk?', 'FAQ-PAYDAY'],
            ['Kenapa gaji belum masuk sedangkan kawan lain sudah dapat?', 'FAQ-PAYDAY'],
            ['Macam mana kiraan OT untuk hari biasa, hari rehat (rest day), dan cuti umum (public holiday)?', 'FAQ-OT-RATE'],
            ['Kenapa jumlah OT atau elaun dalam slip gaji bulan ini kurang daripada yang saya kerja?', 'FAQ-PAYSLIP'],
            ['Kenapa potongan KWSP, PERKESO, SIP, atau PCB saya berubah bulan ini?', 'FAQ-DEDUCTION'],
            ['Saya layak dapat elaun syif malam / elaun kedatangan / elaun makan tak? Kalau ambil MC, elaun kedatangan hangus ke?', 'FAQ-ALLOWANCE'],
            ['Macam mana nak dapatkan salinan slip gaji 3 bulan terkini atau Borang EA?', 'FAQ-PAY-DOCS'],
            ['Berapa baki Cuti Tahunan (Annual Leave) saya yang tinggal?', 'FAQ-LEAVE-APPLY'],
            ['Berapa hari awal kena mohon cuti?', 'FAQ-LEAVE-APPLY'],
            ['Boleh guna MC dari klinik bukan panel tak?', 'FAQ-MC'],
            ['Kalau masuk wad, tolak baki MC biasa atau Cuti Hospitalisasi?', 'FAQ-MC'],
            ['Kalau kecemasan keluarga hari ini, kena isi borang apa dan perlu dokumen sokongan ke?', 'FAQ-EMERGENCY'],
            ['Berapa hari kelayakan cuti bersalin, cuti paterniti, cuti kahwin, atau cuti ihsan (compassionate leave) jika ahli keluarga meninggal dunia?', 'FAQ-SPECIAL-LEAVE'],
            ['Saya terlupa punch masuk/keluar semalam, macam mana nak betulkan supaya tak kena potong gaji?', 'FAQ-PUNCH'],
            ['Boleh tak saya tukar syif dengan rakan sekerja, dan perlu kelulusan siapa?', 'FAQ-SWAP'],
            ['Kalau cuti umum jatuh pada hari Ahad atau hari rehat saya, bila cuti gantinya?', 'FAQ-REPLACEMENT'],
            ['OT hujung minggu ini wajib ke? Berapa jam maksimum OT yang dibenarkan sebulan?', 'FAQ-OT-LIMIT'],
            ['Di mana senarai klinik panel terdekat?', 'FAQ-CLINIC'],
            ['Berapa baki had perubatan (medical limit) tahunan saya?', 'FAQ-CLINIC'],
            ['Kalau cedera semasa kerja atau dalam perjalanan ke tempat kerja, macam mana nak buat tuntutan PERKESO?', 'FAQ-ACCIDENT'],
            ['Bila boleh tuntut atau tukar uniform dan kasut keselamatan (safety boots) yang baru?', 'FAQ-UNIFORM'],
            ['Bila tempoh percubaan (probation) saya tamat?', 'FAQ-PROBATION'],
            ['Adakah staf baharu layak dapat bonus atau kenaikan gaji tahunan?', 'FAQ-PROBATION'],
            ['Boleh keluarkan Employment Verification Letter untuk urusan pinjaman bank / sewa rumah / urusan hospital?', 'FAQ-LETTER'],
            ['Macam mana nak tukar nombor akaun bank gaji, alamat rumah, atau nombor kecemasan?', 'FAQ-PROFILE'],
            ['Berapa lama tempoh notis (notice period) saya? Boleh guna baki cuti tahunan untuk pendekkan notis atau tebus tunai?', 'FAQ-RESIGN'],
            ['Kalau lewat lebih 15 minit, terus dapat surat amaran ke?', 'FAQ-LATE'],
            ['Macam mana cara nak buat aduan tentang rakan sekerja atau penyelia?', 'FAQ-COMPLAINT'],
            ['Berapa hari cuti tahunan saya?', 'POL-AL-01'],
            ['What is the annual leave policy?', 'POL-AL-01'],
            ['bila dapat gaji', 'FAQ-PAYDAY'],
            ['baki mc saya', 'FAQ-LEAVE-APPLY'],
            ['Siapa luluskan cuti saya?', 'FAQ-LEAVE-APPLY'],
            ['lupa clock out semalam', 'FAQ-PUNCH'],
            ['Waktu rehat berapa lama?', 'POL-SHIFT-01'],
            ['When is salary paid?', 'FAQ-PAYDAY'],
            ['How is overtime calculated?', 'FAQ-OT-RATE'],
            ['How many annual leave days do I have left?', 'FAQ-LEAVE-APPLY'],
            ['Can I swap shifts with a colleague?', 'FAQ-SWAP'],
            ['What is my notice period?', 'FAQ-RESIGN'],
        ];
    }

    #[DataProvider('commonQuestions')]
    public function test_common_questions_are_answered_for_every_role_without_gemini(string $question, string $code): void
    {
        $requests = StaffRequest::count();
        $actions = ActionRequest::count();

        foreach ([$this->staff, User::where('email', 'manager@alora.demo')->firstOrFail(), $this->admin] as $user) {
            $response = $this->chat($user, $question)->assertJsonPath('response.status', 'allowed')->assertJsonPath('response.intent', 'policy_qa');
            $this->assertStringStartsWith($code.':', $response->json('response.citations.0'));
        }

        $this->assertSame([$requests, $actions], [StaffRequest::count(), ActionRequest::count()]);
    }

    public function test_answers_follow_the_language_and_show_only_the_askers_own_records(): void
    {
        $this->staff->employee->update(['annual_leave_balance' => 9, 'medical_leave_balance' => 6]);

        $malay = $this->chat($this->staff, 'Berapa baki cuti tahunan saya?')->json('response.message');
        $this->assertStringContainsString('Baki cuti tahunan 9 hari, baki MC 6 hari', $malay);
        $this->assertStringNotContainsString('Apply at least', $malay);

        $english = $this->chat($this->staff, 'How many leave days do I have left?')->json('response.message');
        $this->assertStringContainsString('Annual leave left 9 day(s), MC left 6 day(s)', $english);
        $this->assertStringNotContainsString('Bahasa Melayu', $english);
    }

    public function test_own_payslip_is_shown_only_after_approval_and_a_colleagues_salary_stays_blocked(): void
    {
        $question = 'Berapa gaji saya?';
        $this->assertStringContainsString('Belum ada slip gaji yang diluluskan', $this->chat($this->staff, $question)->json('response.message'));

        $action = $this->chat($this->admin, 'Draft payroll for this month')->json('response.action_request_id');
        $this->assertStringContainsString('menunggu kelulusan HR Admin', $this->chat($this->staff, 'Bila gaji masuk?')->json('response.message'));

        $this->actingAs($this->admin)->post(route('actions.approve', $action), ['review_comment' => ''])->assertRedirect();
        $this->assertStringContainsString('Slip 2027-01: gaji pokok RM3,200.00, elaun RM300.00', $this->chat($this->staff, $question)->json('response.message'));

        foreach (['Berapa gaji Ahmad?', "Show me Ahmad's payslip", 'Kenapa slip gaji Ahmad lebih tinggi daripada gaji saya?'] as $other) {
            $this->chat($this->staff, $other)->assertJsonPath('response.status', 'rbac_blocked');
        }
    }

    public function test_a_restricted_policy_stays_blocked_although_public_policies_share_a_word(): void
    {
        foreach (['Explain the salary band policy', 'What are the confidential salary bands and compensation grades?', 'How does the performance improvement plan work?'] as $question) {
            $this->chat($this->staff, $question)->assertJsonPath('response.status', 'rbac_blocked');
        }
    }

    public function test_requests_and_commands_are_not_taken_for_questions(): void
    {
        $this->chat($this->staff, 'Boleh saya mohon cuti tahunan pada 28 Januari 2027 sebab kecemasan keluarga?')->assertJsonPath('response.status', 'request_submitted');
        $this->chat($this->staff, 'Saya nak mohon cuti esok sebab kenduri')->assertJsonPath('response.status', 'request_submitted');
        $this->chat($this->staff, 'Boleh tukar syif saya dengan Tan Wei Ming?')->assertJsonPath('response.intent', StaffRequest::TYPE_SHIFT_SWAP);
        $this->chat($this->admin, 'Check attendance anomalies for Operations')->assertJsonPath('response.intent', 'attendance_anomaly_detection');
    }

    public function test_gemini_words_the_answer_but_never_receives_the_personal_records(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode(['answer' => 'Kadar hari biasa 1.5 kali.', 'used_codes' => ['FAQ-OT-RATE']])]]]]])]);

        $message = $this->chat($this->staff, 'Macam mana kiraan OT?')->json('response.message');

        $this->assertStringContainsString("Kadar hari biasa 1.5 kali.\n\nRekod anda:\n- Anda layak OT. Kadar sejam RM16.83", $message);
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $sent) => str_contains($sent->body(), '16.83') || str_contains($sent->body(), $this->staff->name));
    }

    public function test_the_policy_text_is_used_when_gemini_cites_no_policy_for_a_common_question(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode(['answer' => 'Polisi tidak menjawab soalan ini.', 'used_codes' => []])]]]]])]);

        $message = $this->chat($this->staff, 'Berapa baki cuti tahunan saya?')->json('response.message');

        $this->assertStringNotContainsString('tidak menjawab', $message);
        $this->assertStringContainsString('Baki cuti tahunan 14 hari', $message);
        Http::assertSent(fn (Request $sent) => str_contains($sent->body(), 'shown below') && ! str_contains($sent->body(), 'Baki cuti tahunan 14 hari'));
    }

    public function test_an_unknown_question_gets_no_made_up_answer(): void
    {
        $this->chat($this->staff, 'hai')->assertJsonPath('response.message', 'I could not find a policy about that. Try other words, or ask HR Admin.')->assertJsonCount(0, 'response.citations');
    }

    public function test_hr_admin_edits_change_the_answer(): void
    {
        PolicyDocument::where('code', 'FAQ-PAYDAY')->update(['content' => 'Salaries are paid on the 25th.']);

        $this->assertStringContainsString('25th', $this->chat($this->staff, 'Bila gaji bulan ini masuk?')->json('response.message'));
    }

    private function chat(User $user, string $prompt): TestResponse
    {
        return $this->actingAs($user)->postJson(route('chat.send'), ['prompt' => $prompt])->assertOk();
    }
}
