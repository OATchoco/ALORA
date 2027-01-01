<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\PayrollDraft;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Recognises the questions staff ask most, in English or Malay, and adds the asker's own records to the answer.
 */
class HrQuestionService
{
    private const PROBATION_MONTHS = 3;

    /**
     * Policy code => what the question looks like. The first match is the main topic.
     */
    private const TOPICS = [
        'FAQ-PAY-DOCS' => '/\b(salinan|copy|copies|dapatkan|download|muat turun)\b.*\b(slip|payslips?)\b|\bborang ea\b|\bea form\b/',
        'FAQ-PAYDAY' => '/\b(bila|when|tarikh|kenapa|why|date)\b.*\b(gaji|salary|salaries|paid|pay ?day)\b.*\b(masuk|dibayar|bayar|dapat|received|paid|credited|in)\b|\bgaji\b.*\b(belum|tak|lambat|lewat) (lagi )?(masuk|dapat|bayar)\b|\b(tarikh gaji|pay ?day|hari gaji)\b|\bbila\b.*\bgaji\b|\bgaji\b.*\bbila\b/',
        'FAQ-RESIGN' => '/\b(berhenti (kerja)?|resign\w*|letak jawatan|notice period|tempoh notis|pendekkan notis|tebus tunai)\b/',
        'FAQ-OT-LIMIT' => '/\b(ot|overtime|kerja lebih masa)\b.*\b(wajib|maksimum|maximum|max|had|limit|compulsory|mandatory|paksa|dibenarkan|allowed)\b|\b(maksimum|maximum|had|limit)\b.*\b(ot|overtime|kerja lebih masa)\b/',
        'FAQ-PAYSLIP' => '/\b(ot|overtime|elaun|allowance|slip gaji|payslip)\b.*\b(kurang|salah|tak sama|less|short|wrong|missing|tertinggal)\b|\b(berapa|how much|what|show|tunjuk\w*|semak|check)\b.*\b(gaji (saya|aku)|slip gaji|my (salary|pay|payslip))\b/',
        'FAQ-OT-RATE' => '/\b(kira\w*|kadar|rates?|calculat\w*|bayaran|berapa|how much)\b.*\b(ot|overtime|kerja lebih masa)\b|\b(ot|overtime|kerja lebih masa)\b.*\b(kira\w*|kadar|rates?|calculat\w*)\b/',
        'FAQ-DEDUCTION' => '/\b(potongan|deductions?|potong|kwsp|epf|perkeso|socso|sip|eis|pcb)\b.*\b(berubah|naik|turun|tinggi|changed?|increase\w*|higher|different|lain)\b|\b(kenapa|why)\b.*\b(kwsp|epf|perkeso|socso|sip|eis|pcb)\b/',
        'FAQ-ALLOWANCE' => '/\b(elaun|allowances?)\b/',
        'FAQ-SPECIAL-LEAVE' => '/\b(bersalin|maternity|paterniti|paternity|kahwin|marriage|wedding|ihsan|compassionate|bereavement|meninggal)\b/',
        'FAQ-ACCIDENT' => '/\b(kemalangan|accident|cedera|injur\w*)\b/',
        'FAQ-CLINIC' => '/\b(senarai|list|mana|where|terdekat|nearest)\b.*\b(klinik|clinics?)\b|\b(had|limit|baki)\b.*\b(perubatan|medical (limit|claim|benefit))\b|\bmedical (limit|claim)\b/',
        'FAQ-MC' => '/\b(mc|cuti sakit|sick leave|medical leave)\b.*\b(panel|klinik|clinic|wad|ward|hospital\w*)\b|\b(wad|warded|hospitali[sz]a\w*)\b/',
        'FAQ-REPLACEMENT' => '/\b(cuti ganti\w*|gantinya|replacement (leave|day|holiday)|substitut\w*)\b|\b(bila|senarai|when|list)\b.*\b(cuti umum|public holidays?)\b|\b(cuti umum|public holiday)\b.*\b(jatuh|falls?|ahad|sunday|hari rehat|rest day)\b/',
        'FAQ-EMERGENCY' => '/\b(kecemasan|emergency)\b.*\b(borang|form|dokumen|documents?|macam mana|how|cuti|leave)\b|\b(el|upl)\b.*\b(borang|dokumen|macam mana|apa|how|form)\b|\b(borang|form|macam mana|how)\b.*\b(cuti kecemasan|emergency leave|cuti tanpa gaji|unpaid leave)\b/',
        'FAQ-PUNCH' => '/\b(lupa|terlupa|forgot|forget|missed)\b.*\b(punch\w*|clock\w*|thumbprint|kad perakam)\b/',
        'FAQ-SWAP' => '/\b(tukar|swap|exchange)\w*\b.*\b(syif|shifts?)\b/',
        'FAQ-UNIFORM' => '/\b(uniform|kasut|safety (boots?|shoes?)|ppe)\b/',
        'FAQ-PROBATION' => '/\b(percubaan|probation|bonus|kenaikan gaji|increment|pengesahan jawatan)\b/',
        'FAQ-LETTER' => '/\b(surat pengesahan|verification letter|employment letter|confirmation letter|surat kerja)\b/',
        'FAQ-PROFILE' => '/\b(tukar|kemas ?kini|update|change)\b.*\b(akaun|account|alamat|address|nombor|number|telefon|phone|kecemasan|emergency contact)\b/',
        'FAQ-LATE' => '/\b(lewat|lambat|late)\b.*\b(amaran|warning|disiplin|disciplin\w*)\b/',
        'FAQ-COMPLAINT' => '/\b(aduan|mengadu|complain\w*|grievance|gangguan|harass\w*|buli|bully\w*)\b/',
        'FAQ-LEAVE-APPLY' => '/\b(baki|balance|tinggal|remaining|left)\b.*\b(cuti|leave|mc)\b|\b(cuti|leave|mc)\b.*\b(baki|balance|tinggal|remaining|left)\b|\b(berapa hari awal|how (early|many days before|far in advance)|berapa awal)\b|\b(siapa|who)\b.*\b(lulus\w*|approves?)\b.*\b(cuti|leave)\b/',
        'POL-AL-01' => '/\b(berapa hari|how many)\b.*\b(cuti tahunan|annual leave|mc|cuti sakit|sick (leave|days?)|medical leave)\b|\bcarry forward\b/',
        'POL-SHIFT-01' => '/\b(waktu|masa|tempoh) rehat\b|\b(break time|rest break|lunch break)\b/',
    ];

    public function __construct(private readonly StaffRequestPromptParser $parser) {}

    /**
     * The topics of a general question, or nothing when the message is a command, names a date or asks about a colleague.
     *
     * @return list<string>
     */
    public function topics(User $user, string $prompt, string $searchTerms = ''): array
    {
        $text = mb_strtolower($prompt);

        if (($searchTerms === '' && ! $this->isQuestion($text)) || $this->parser->hasExactDate($text) || $this->parser->findEmployee($text, $user->employee?->id)) {
            return [];
        }

        $matches = $this->match($text) ?: $this->match(mb_strtolower($searchTerms));

        return array_slice($matches, 0, 3);
    }

    public function isMalay(string $text): bool
    {
        return preg_match('/\b(saya|aku|apa|bila|berapa|kenapa|mengapa|macam|mana|bagaimana|boleh|nak|cuti|gaji|syif|kalau|tak|untuk|adakah|siapa|ke|elaun|surat|potongan|dan|yang|baki|lupa|terlupa|semalam|rehat|lewat|kena|masa|aduan|waktu)\b/', mb_strtolower($text)) === 1;
    }

    /**
     * A policy may hold an English and a Malay part. Without Gemini, only the part in the asker's language is shown.
     */
    public function inLanguageOf(string $prompt, string $content): string
    {
        $parts = explode("\n\nBahasa Melayu:\n", str_replace("\r\n", "\n", $content), 2);

        return trim(isset($parts[1]) && $this->isMalay($prompt) ? $parts[1] : $parts[0]);
    }

    /**
     * The asker's own figures. They are added by code and are never sent to Gemini.
     *
     * @param  list<string>  $topics
     */
    public function ownRecords(User $user, array $topics, string $prompt): string
    {
        $employee = $user->employee?->fresh();

        if (! $employee) {
            return '';
        }

        $malay = $this->isMalay($prompt);
        $lines = collect($topics)->flatMap(fn (string $topic) => match ($topic) {
            'FAQ-PAYDAY' => $this->payrollStatus($employee, $malay),
            'FAQ-PAYSLIP', 'FAQ-DEDUCTION' => $this->payslips($employee, $malay),
            'FAQ-PAY-DOCS' => $this->payslipCount($employee, $malay),
            'FAQ-OT-RATE' => $this->overtimeEligibility($employee, $malay),
            'FAQ-OT-LIMIT' => $this->overtimeHours($employee, $malay),
            'FAQ-ALLOWANCE' => [($malay ? 'Elaun tetap bulanan anda: ' : 'Your fixed monthly allowance: ').$this->money($employee->allowance_rm)],
            'FAQ-LEAVE-APPLY', 'FAQ-MC', 'FAQ-EMERGENCY', 'POL-AL-01' => $this->leaveBalance($employee, $malay),
            'FAQ-PROBATION' => $this->probation($employee, $malay),
            'FAQ-RESIGN' => [...$this->service($employee, $malay), ...$this->leaveBalance($employee, $malay)],
            'FAQ-PUNCH', 'FAQ-LATE' => $this->recentAttendance($employee, $malay),
            default => [],
        })->unique();

        return $lines->isEmpty() ? '' : ($malay ? 'Rekod anda:' : 'Your records:')."\n- ".$lines->implode("\n- ");
    }

    private function isQuestion(string $text): bool
    {
        return str_contains($text, '?') || preg_match('/\b(apa|apakah|bila|berapa|macam mana|bagaimana|kenapa|mengapa|siapa|mana|boleh|perlu|layak|adakah|nak tahu|nak tanya|what|how|when|why|who|where|can|do|does|is|am|are|should|will|baki|balance|lupa|terlupa|forgot|aduan|tell me|show|tunjuk\w*|semak|check)\b/', $text) === 1;
    }

    /**
     * @return list<string>
     */
    private function match(string $text): array
    {
        $codes = $text === '' ? [] : array_keys(array_filter(self::TOPICS, fn (string $pattern) => preg_match($pattern, $text) === 1));

        // "Nombor kecemasan" is a contact number, and a question on payslips or notice already covers its other words
        return match (true) {
            in_array('FAQ-PROFILE', $codes, true) => ['FAQ-PROFILE'],
            in_array('FAQ-PAY-DOCS', $codes, true) => ['FAQ-PAY-DOCS'],
            in_array('FAQ-RESIGN', $codes, true) => ['FAQ-RESIGN'],
            in_array('FAQ-PAYSLIP', $codes, true) => ['FAQ-PAYSLIP'],
            in_array('FAQ-OT-LIMIT', $codes, true) => ['FAQ-OT-LIMIT'],
            default => $codes,
        };
    }

    /**
     * @return list<string>
     */
    private function leaveBalance(Employee $employee, bool $malay): array
    {
        $waiting = StaffRequest::where('employee_id', $employee->id)->where('request_type', StaffRequest::TYPE_LEAVE)->whereIn('status', StaffRequest::OPEN_STATUSES)->count();
        $line = $malay
            ? "Baki cuti tahunan {$employee->annual_leave_balance} hari, baki MC {$employee->medical_leave_balance} hari"
            : "Annual leave left {$employee->annual_leave_balance} day(s), MC left {$employee->medical_leave_balance} day(s)";

        return [$line, ...($waiting ? [$malay ? "{$waiting} permohonan cuti masih menunggu kelulusan" : "{$waiting} leave request(s) still waiting for approval"] : [])];
    }

    /**
     * @return list<string>
     */
    private function payrollStatus(Employee $employee, bool $malay): array
    {
        $status = PayrollDraft::where('employee_id', $employee->id)->where('pay_period', today()->format('Y-m'))->where('status', '!=', PayrollDraft::REJECTED)->latest('id')->value('status');
        $month = today()->format('m/Y');
        $last = $this->approvedPayslips($employee)->value('pay_period');

        return [match (true) {
            $status === PayrollDraft::APPROVED => $malay ? "Payroll {$month} anda sudah diluluskan" : "Your {$month} payroll is approved",
            $status !== null => $malay ? "Payroll {$month} anda menunggu kelulusan HR Admin" : "Your {$month} payroll is waiting for HR Admin approval",
            default => $malay ? "Payroll {$month} anda belum disediakan" : "Your {$month} payroll has not been prepared yet",
        }, ...($last ? [($malay ? 'Slip gaji terakhir yang diluluskan: ' : 'Last approved payslip: ').$last] : [])];
    }

    /**
     * @return list<string>
     */
    private function payslips(Employee $employee, bool $malay): array
    {
        $slips = $this->approvedPayslips($employee)->take(2)->get();
        $claims = StaffRequest::where('employee_id', $employee->id)->where('request_type', StaffRequest::TYPE_OVERTIME);
        $waiting = (clone $claims)->whereIn('status', StaffRequest::OPEN_STATUSES)->sum('overtime_hours');
        $next = (clone $claims)->where('status', StaffRequest::APPROVED)->whereNull('payroll_draft_id')->sum('overtime_hours');

        $lines = $slips->map(fn (PayrollDraft $slip) => ($malay ? 'Slip' : 'Payslip')." {$slip->pay_period}: "
            .($malay ? 'gaji pokok ' : 'base ').$this->money($slip->base_salary_rm)
            .($malay ? ', elaun ' : ', allowance ').$this->money($slip->allowance_rm)
            .', OT '.$this->money($slip->overtime_rm)
            .($malay ? ', KWSP ' : ', EPF ').$this->money($slip->epf_deduction_rm)
            .($malay ? ', PERKESO ' : ', SOCSO ').$this->money($slip->socso_deduction_rm)
            .($malay ? ', SIP ' : ', EIS ').$this->money($slip->eis_deduction_rm)
            .($malay ? ', gaji bersih ' : ', net ').$this->money($slip->net_salary_rm))->all();

        if ($lines === []) {
            $lines[] = $malay ? 'Belum ada slip gaji yang diluluskan' : 'There is no approved payslip yet';
        }

        if ($waiting > 0) {
            $lines[] = $malay ? "{$waiting} jam OT masih menunggu kelulusan" : "{$waiting} overtime hour(s) still waiting for approval";
        }

        if ($next > 0) {
            $lines[] = $malay ? "{$next} jam OT sudah lulus dan akan masuk payroll berikutnya" : "{$next} approved overtime hour(s) go into the next payroll";
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function payslipCount(Employee $employee, bool $malay): array
    {
        $periods = $this->approvedPayslips($employee)->take(3)->pluck('pay_period')->join(', ');

        return [match (true) {
            $periods === '' => $malay ? 'Belum ada slip gaji yang diluluskan' : 'There is no approved payslip yet',
            default => ($malay ? 'Slip gaji terkini di dashboard: ' : 'Latest payslips on your dashboard: ').$periods,
        }];
    }

    /**
     * @return list<string>
     */
    private function overtimeEligibility(Employee $employee, bool $malay): array
    {
        if (! $employee->ot_eligible) {
            return [$malay ? 'Anda tidak layak bayaran OT kerana gaji bulanan melebihi RM4,000' : 'You are not eligible for overtime pay because your monthly wages are above RM4,000'];
        }

        $hourly = $employee->monthlyWages() / 26 / 8;

        return [$malay
            ? 'Anda layak OT. Kadar sejam '.$this->money($hourly).', jadi OT hari biasa '.$this->money($hourly * 1.5).' sejam'
            : 'You are eligible. Hourly rate '.$this->money($hourly).', so normal-day overtime is '.$this->money($hourly * 1.5).' an hour'];
    }

    /**
     * @return list<string>
     */
    private function overtimeHours(Employee $employee, bool $malay): array
    {
        $hours = (float) StaffRequest::where('employee_id', $employee->id)
            ->where('request_type', StaffRequest::TYPE_OVERTIME)
            ->whereIn('status', [...StaffRequest::OPEN_STATUSES, StaffRequest::APPROVED])
            ->whereBetween('start_date', [today()->startOfMonth(), today()->endOfMonth()])
            ->sum('overtime_hours');

        return [($malay ? 'OT anda bulan ini: ' : 'Your overtime this month: ').$hours.($malay ? ' daripada ' : ' of ').StaffRequest::MAX_OVERTIME_HOURS_PER_MONTH.($malay ? ' jam' : ' hours')];
    }

    /**
     * @return list<string>
     */
    private function probation(Employee $employee, bool $malay): array
    {
        $joined = $employee->hired_at->format('d/m/Y');

        if ($employee->employment_status !== 'probation') {
            return [$malay ? "Mula kerja {$joined}, tidak lagi dalam tempoh percubaan" : "Joined {$joined}, no longer on probation"];
        }

        $ends = $employee->hired_at->copy()->addMonths(self::PROBATION_MONTHS)->format('d/m/Y');

        return [$malay ? "Mula kerja {$joined}, tempoh percubaan dijangka tamat {$ends}" : "Joined {$joined}, probation is due to end {$ends}"];
    }

    /**
     * @return list<string>
     */
    private function service(Employee $employee, bool $malay): array
    {
        $years = (int) $employee->hired_at->diffInYears(today());
        $weeks = match (true) {
            $years < 2 => 4,
            $years < 5 => 6,
            default => 8,
        };

        return [$malay
            ? "Tempoh khidmat {$years} tahun, jadi notis minimum {$weeks} minggu jika kontrak tidak menyatakannya"
            : "{$years} full year(s) of service, so the minimum notice is {$weeks} weeks if your contract does not state one"];
    }

    /**
     * @return list<string>
     */
    private function recentAttendance(Employee $employee, bool $malay): array
    {
        $logs = AttendanceLog::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '>', today()->subDays(AloraAgentService::LATE_WINDOW_DAYS))
            ->whereDate('attendance_date', '<=', today())
            ->get();
        $late = $logs->where('late_minutes', '>', 15)->count();
        $missing = $logs->filter(fn (AttendanceLog $log) => $log->actual_in !== null && $log->actual_out === null && $log->attendance_date->lt(today()))
            ->map(fn (AttendanceLog $log) => $log->attendance_date->format('d/m/Y'))->join(', ');

        return [
            $malay ? "Lewat lebih 15 minit dalam 14 hari lepas: {$late} kali" : "More than 15 minutes late in the last 14 days: {$late} time(s)",
            ...($missing !== '' ? [($malay ? 'Tiada rekod punch keluar pada ' : 'No clock-out recorded on ').$missing] : []),
        ];
    }

    /**
     * @return Builder<PayrollDraft>
     */
    private function approvedPayslips(Employee $employee): Builder
    {
        return PayrollDraft::where('employee_id', $employee->id)->where('status', PayrollDraft::APPROVED)->orderByDesc('pay_period');
    }

    private function money(float|string|null $amount): string
    {
        return 'RM'.number_format((float) $amount, 2);
    }
}
