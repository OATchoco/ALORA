<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Public answers to the questions staff ask most: [title, category, keywords, English, Malay].
     *
     * Legal figures follow the Employment Act 1955 as at 1 January 2023, P.U. (A) 206/2026 for PERKESO Form 34, and the LHDN
     * 2027 filing programme. Everything the Act leaves to the company is marked as a demo policy for HR Admin to edit.
     */
    private const POLICIES = [
        'FAQ-PAYDAY' => [
            'Pay Day & Late Salary', 'payroll', 'pay day salary date late tarikh gaji masuk lambat',
            'Salaries are paid on the 28th of each month (demo policy). By law, wages must be paid no later than the 7th day after the wage period ends (Employment Act 1955, section 19). If a colleague has been paid and you have not, ask HR Admin to check your payroll status and bank account details.',
            'Gaji dibayar pada 28 hari bulan setiap bulan (polisi demo). Mengikut undang-undang, gaji mesti dibayar selewat-lewatnya pada hari ke-7 selepas tempoh gaji berakhir (Akta Kerja 1955, seksyen 19). Kalau rakan sekerja sudah dibayar tetapi anda belum, minta HR Admin semak status payroll dan maklumat akaun bank anda.',
        ],
        'FAQ-OT-RATE' => [
            'Overtime, Rest Day & Public Holiday Pay', 'payroll', 'overtime ot rate calculation rest day public holiday kiraan kadar kerja lebih masa hari rehat cuti umum',
            "For monthly-paid staff covered by the overtime rules (monthly wages up to RM4,000, or manual work):\n- Normal day: 1.5 x the hourly rate for every overtime hour.\n- Rest day: half a day's pay for work up to half the normal hours, one day's pay for more than half up to the full normal hours, then 2 x the hourly rate.\n- Public holiday: two days' pay on top of the holiday pay, then 3 x the hourly rate beyond normal hours.\nIn ALORA the daily rate is (base salary + fixed allowance) / 26, and the hourly rate is the daily rate / 8. HR Admin works out rest day and public holiday claims. (Employment Act 1955, sections 60, 60A and 60D.)",
            "Untuk staf bergaji bulanan yang dilindungi peraturan OT (gaji bulanan sehingga RM4,000, atau kerja manual):\n- Hari biasa: 1.5 x kadar sejam bagi setiap jam OT.\n- Hari rehat: setengah hari gaji jika bekerja sehingga separuh waktu kerja biasa, satu hari gaji jika lebih separuh sehingga cukup waktu kerja biasa, kemudian 2 x kadar sejam.\n- Cuti umum: dua hari gaji sebagai tambahan kepada gaji cuti umum, kemudian 3 x kadar sejam selepas waktu kerja biasa.\nDalam ALORA, kadar sehari ialah (gaji pokok + elaun tetap) / 26, dan kadar sejam ialah kadar sehari / 8. HR Admin mengira tuntutan hari rehat dan cuti umum. (Akta Kerja 1955, seksyen 60, 60A dan 60D.)",
        ],
        'FAQ-PAYSLIP' => [
            'Payslip Does Not Match Overtime or Allowance', 'payroll', 'payslip wrong overtime allowance short slip gaji kurang salah ralat',
            'The payslip only includes overtime that was claimed in ALORA and approved before the payroll was drafted. A claim approved later is paid in the next payroll. Overtime must be claimed within 31 days after the work. Compare your claims under Requests with the payslip on your dashboard, then give HR Admin the date and hours that are missing.',
            'Slip gaji hanya memasukkan OT yang dituntut dalam ALORA dan diluluskan sebelum payroll disediakan. Tuntutan yang lulus selepas itu dibayar dalam payroll berikutnya. OT perlu dituntut dalam masa 31 hari selepas kerja itu. Bandingkan tuntutan di menu Requests dengan slip gaji di dashboard, kemudian beritahu HR Admin tarikh dan jam yang tertinggal.',
        ],
        'FAQ-DEDUCTION' => [
            'Why EPF, SOCSO, EIS or PCB Changes', 'payroll', 'deduction epf socso eis pcb tax change potongan kwsp perkeso sip cukai berubah',
            'EPF (KWSP), SOCSO (PERKESO) and EIS (SIP) follow the wages of that month, so they change with unpaid leave, a new salary or a new official rate. Overtime counts for SOCSO and EIS but not for EPF. PCB is income tax under LHDN rules and can change with the monthly pay, a bonus or your tax reliefs. ALORA does not calculate PCB yet, so ask HR Admin about that amount.',
            'KWSP, PERKESO dan SIP dikira daripada gaji bulan itu, jadi jumlahnya berubah apabila ada cuti tanpa gaji, gaji baharu atau kadar rasmi baharu. OT dikira untuk PERKESO dan SIP tetapi tidak untuk KWSP. PCB ialah cukai pendapatan di bawah peraturan LHDN dan boleh berubah mengikut gaji bulanan, bonus atau pelepasan cukai. ALORA belum mengira PCB, jadi tanya HR Admin tentang jumlah itu.',
        ],
        'FAQ-ALLOWANCE' => [
            'Allowances', 'compensation', 'allowance night shift attendance meal elaun syif malam kehadiran makan',
            'ALORA pays one fixed monthly allowance, as written in your employment record. There is no separate night shift, attendance or meal allowance in the demo policy, so taking MC does not reduce the allowance. If your offer letter promises another allowance, show it to HR Admin.',
            'ALORA membayar satu elaun tetap bulanan seperti dalam rekod pekerjaan anda. Dalam polisi demo ini tiada elaun syif malam, elaun kehadiran atau elaun makan yang berasingan, jadi mengambil MC tidak mengurangkan elaun. Kalau surat tawaran anda menjanjikan elaun lain, tunjukkan kepada HR Admin.',
        ],
        'FAQ-PAY-DOCS' => [
            'Payslip Copies & EA Form', 'payroll', 'payslip copy ea form salinan slip gaji borang ea',
            'Your approved payslips are on your dashboard under My Payslips. For older or stamped copies, ask HR Admin. Employers must give the EA form for the year by the end of February of the next year, so the 2026 form is due by 28 February 2027 (LHDN). ALORA does not produce the EA form, so HR Admin gives it to you.',
            'Slip gaji yang sudah diluluskan ada di dashboard anda, bahagian My Payslips. Untuk salinan lama atau yang bercop, minta daripada HR Admin. Majikan mesti memberi Borang EA selewat-lewatnya pada akhir Februari tahun berikutnya, jadi borang tahun 2026 perlu diberi sebelum atau pada 28 Februari 2027 (LHDN). ALORA tidak menghasilkan Borang EA, jadi HR Admin yang akan memberikannya.',
        ],
        'FAQ-LEAVE-APPLY' => [
            'Leave Balance & How Early to Apply', 'leave', 'leave balance apply notice early baki cuti mohon awal',
            'Apply at least 3 working days before annual leave so the team can be planned (demo policy). ALORA still accepts a request from today onwards, and your manager decides. Use the Requests menu, or type the date and reason in this chat.',
            'Mohon cuti tahunan sekurang-kurangnya 3 hari bekerja lebih awal supaya jadual team boleh diatur (polisi demo). ALORA masih menerima permohonan bermula hari ini, dan manager yang membuat keputusan. Guna menu Requests, atau taip tarikh dan sebab dalam chat ini.',
        ],
        'FAQ-MC' => [
            'Medical Leave: Clinics & Hospitalisation', 'leave', 'medical leave mc panel clinic hospital ward cuti sakit klinik wad hospitalisasi',
            'Use the clinic appointed by the company first. An MC from another registered doctor is accepted when no clinic is appointed, or when the appointed clinic cannot be reached in reasonable time or distance. Inform the company within 48 hours. Hospital leave is separate from ordinary MC: up to 60 days a year when a doctor certifies that hospitalisation is needed. Ordinary MC is 14 days a year (under 2 years of service), 18 days (2 to under 5 years) or 22 days (5 years or more). (Employment Act 1955, section 60F.) ALORA has no separate hospital leave type, so send the hospital letter to HR Admin.',
            'Guna klinik yang dilantik syarikat dahulu. MC daripada doktor berdaftar yang lain diterima jika tiada klinik dilantik, atau klinik itu tidak dapat dihubungi dalam masa atau jarak yang munasabah. Maklumkan syarikat dalam masa 48 jam. Cuti hospitalisasi berasingan daripada MC biasa: sehingga 60 hari setahun apabila doktor mengesahkan perlu masuk wad. MC biasa ialah 14 hari setahun (bawah 2 tahun khidmat), 18 hari (2 hingga bawah 5 tahun) atau 22 hari (5 tahun ke atas). (Akta Kerja 1955, seksyen 60F.) ALORA belum ada jenis cuti hospitalisasi, jadi hantar surat hospital kepada HR Admin.',
        ],
        'FAQ-EMERGENCY' => [
            'Emergency & Unpaid Leave', 'leave', 'emergency leave unpaid upl el cuti kecemasan tanpa gaji borang dokumen',
            'Tell your manager first, then submit a leave request in ALORA for today. Choose annual leave if you have a balance, or unpaid leave if you do not. Write "family emergency" as the reason. Give any supporting document, such as a hospital letter or police report, to your manager or HR Admin within 3 working days (demo policy). Unpaid leave reduces that month\'s salary.',
            'Beritahu manager dahulu, kemudian hantar permohonan cuti dalam ALORA untuk hari ini. Pilih cuti tahunan jika masih ada baki, atau cuti tanpa gaji jika tiada. Tulis "kecemasan keluarga" sebagai sebab. Beri dokumen sokongan seperti surat hospital atau laporan polis kepada manager atau HR Admin dalam masa 3 hari bekerja (polisi demo). Cuti tanpa gaji akan mengurangkan gaji bulan itu.',
        ],
        'FAQ-SPECIAL-LEAVE' => [
            'Maternity, Paternity, Marriage & Compassionate Leave', 'leave', 'maternity paternity marriage compassionate leave bersalin paterniti kahwin ihsan kematian',
            "- Maternity: 98 consecutive days for each birth (Employment Act 1955, section 37).\n- Paternity: 7 consecutive paid days for a married father, up to 5 births, after 12 months of service and with 30 days' notice or as early as possible after the birth (section 60FA).\n- Marriage: 3 days for the first marriage (demo policy).\n- Compassionate: 3 days when a spouse, child, parent or sibling dies (demo policy).\nThe Act does not set marriage or compassionate leave. ALORA has no form for these types yet, so apply through HR Admin.",
            "- Bersalin: 98 hari berturut-turut bagi setiap kelahiran (Akta Kerja 1955, seksyen 37).\n- Paterniti: 7 hari berbayar berturut-turut untuk bapa yang berkahwin, sehingga 5 kelahiran, selepas 12 bulan khidmat dan dengan notis 30 hari atau seawal mungkin selepas kelahiran (seksyen 60FA).\n- Kahwin: 3 hari untuk perkahwinan pertama (polisi demo).\n- Ihsan: 3 hari apabila pasangan, anak, ibu bapa atau adik-beradik meninggal dunia (polisi demo).\nAkta tidak menetapkan cuti kahwin atau cuti ihsan. ALORA belum ada borang untuk jenis cuti ini, jadi mohon melalui HR Admin.",
        ],
        'FAQ-PUNCH' => [
            'Forgotten Clock-In or Clock-Out', 'attendance', 'forgot punch clock in out correction terlupa punch masuk keluar betulkan',
            'Tell HR Admin as soon as possible with the date, the real time and a witness such as your supervisor. Only HR Admin can correct an attendance record, and every correction is logged. A forgotten punch does not cut your pay by itself. ALORA deducts pay only when the recorded lateness reaches 60 minutes or more in a month.',
            'Beritahu HR Admin secepat mungkin dengan tarikh, masa sebenar dan saksi seperti penyelia anda. Hanya HR Admin boleh membetulkan rekod kehadiran, dan setiap pembetulan direkodkan. Terlupa punch sahaja tidak memotong gaji. ALORA memotong gaji hanya apabila jumlah lewat yang direkodkan mencapai 60 minit atau lebih dalam sebulan.',
        ],
        'FAQ-SWAP' => [
            'Swapping Shifts', 'attendance', 'swap shift colleague approval tukar syif rakan kelulusan',
            'Yes. Agree with your colleague first, then submit a Shift Swap under Requests, or type "Swap my shift on [date] with [name]" here. Your manager approves it. ALORA refuses a swap that gives anyone a double shift or breaks the limits on working hours and rest days.',
            'Boleh. Setuju dengan rakan sekerja dahulu, kemudian hantar Shift Swap di menu Requests, atau taip "Tukar syif saya pada [tarikh] dengan [nama]" di sini. Manager anda yang meluluskannya. ALORA menolak pertukaran yang menyebabkan syif bertindih atau melanggar had waktu kerja dan hari rehat.',
        ],
        'FAQ-REPLACEMENT' => [
            'Public Holiday on a Rest Day', 'leave', 'replacement leave public holiday sunday rest day cuti ganti cuti umum ahad hari rehat',
            'The next working day is a paid holiday in place of a public holiday that falls on your rest day or on another public holiday. If the public holiday falls during your annual or sick leave, the company must give you another day. The company displays its list of public holidays before each year starts, so ask HR Admin for the dates. (Employment Act 1955, section 60D.)',
            'Hari bekerja yang berikutnya menjadi cuti berbayar sebagai ganti apabila cuti umum jatuh pada hari rehat anda atau pada cuti umum yang lain. Kalau cuti umum jatuh semasa anda bercuti tahunan atau cuti sakit, syarikat mesti memberi hari lain. Syarikat memaparkan senarai cuti umum sebelum tahun baharu bermula, jadi tanya HR Admin untuk tarikhnya. (Akta Kerja 1955, seksyen 60D.)',
        ],
        'FAQ-OT-LIMIT' => [
            'Is Overtime Compulsory & the Monthly Limit', 'attendance', 'overtime compulsory maximum limit month weekend ot wajib maksimum had jam sebulan hujung minggu',
            'Work on a rest day is generally not compulsory. Exceptions are shift work that must run continuously, and cases such as an accident, urgent machinery work, an interruption nobody could foresee, or essential services (Employment Act 1955, sections 60 and 60A(2)). The limit is 104 overtime hours a month unless the Director General of Labour allows more. ALORA sends any claim above 104 hours to HR Admin.',
            'Kerja pada hari rehat secara umumnya tidak wajib. Pengecualian ialah kerja syif yang mesti berjalan berterusan, dan keadaan seperti kemalangan, kerja segera pada mesin, gangguan kerja yang tidak dijangka, atau perkhidmatan penting (Akta Kerja 1955, seksyen 60 dan 60A(2)). Had OT ialah 104 jam sebulan kecuali dengan kebenaran Ketua Pengarah Tenaga Kerja. ALORA menghantar tuntutan melebihi 104 jam kepada HR Admin.',
        ],
        'FAQ-CLINIC' => [
            'Panel Clinics & Medical Limit', 'compensation', 'panel clinic list medical claim limit balance klinik panel senarai had perubatan baki tuntutan',
            'Outpatient medical claims are covered up to RM1,200 a year. ALORA does not keep the panel clinic list or record how much of the limit you have used, so ask HR Admin for the nearest clinic and your remaining amount.',
            'Tuntutan perubatan pesakit luar dilindungi sehingga RM1,200 setahun. ALORA tidak menyimpan senarai klinik panel atau rekod jumlah yang sudah digunakan, jadi tanya HR Admin untuk klinik terdekat dan baki had anda.',
        ],
        'FAQ-ACCIDENT' => [
            'Work Accident & PERKESO Claim', 'compensation', 'accident injury work commuting perkeso socso claim form 34 kemalangan cedera tempat kerja perjalanan tuntutan',
            "1. Get treatment and keep the MC and medical records.\n2. Tell your supervisor and HR Admin immediately. The employer must report a work accident to PERKESO within 48 hours of knowing about it.\n3. For an accident on the way to or from work, make a police report and note the place, time and purpose of the trip.\n4. The claim uses PERKESO Form 34 with the supporting documents. HR Admin completes the employer's part.\nPERKESO does not charge for claims, so do not pay an agent.",
            "1. Dapatkan rawatan dan simpan MC serta rekod perubatan.\n2. Beritahu penyelia dan HR Admin segera. Majikan mesti melaporkan kemalangan kerja kepada PERKESO dalam masa 48 jam selepas mengetahuinya.\n3. Untuk kemalangan dalam perjalanan pergi atau balik kerja, buat laporan polis dan catat tempat, masa serta tujuan perjalanan.\n4. Tuntutan menggunakan Borang 34 PERKESO bersama dokumen sokongan. HR Admin melengkapkan bahagian majikan.\nPERKESO tidak mengenakan bayaran untuk tuntutan, jadi jangan bayar ejen.",
        ],
        'FAQ-UNIFORM' => [
            'Uniform & Safety Boots', 'conduct', 'uniform safety boots ppe replacement kasut keselamatan tukar baru kelengkapan',
            'Uniforms and safety boots are replaced once a year, or immediately when they are damaged or unsafe (demo policy). Show the damaged item to your supervisor and ask HR Admin for a replacement. Do not work with unsafe equipment while you wait.',
            'Uniform dan kasut keselamatan diganti setahun sekali, atau segera apabila rosak atau tidak selamat (polisi demo). Tunjukkan barang yang rosak kepada penyelia dan minta gantian daripada HR Admin. Jangan bekerja dengan kelengkapan yang tidak selamat sementara menunggu.',
        ],
        'FAQ-PROBATION' => [
            'Probation, Bonus & Increment', 'conduct', 'probation confirmation bonus increment new staff percubaan pengesahan jawatan kenaikan gaji staf baharu',
            'Probation is 3 months from the joining date, and HR Admin confirms the result in writing (demo policy). Bonus and yearly increments are not guaranteed: they depend on your contract, performance and management approval (demo policy). The Employment Act 1955 does not require a bonus. Ask HR Admin whether new staff are included this year.',
            'Tempoh percubaan ialah 3 bulan dari tarikh mula kerja, dan HR Admin mengesahkan keputusannya secara bertulis (polisi demo). Bonus dan kenaikan gaji tahunan tidak dijamin: ia bergantung pada kontrak, prestasi dan kelulusan pengurusan (polisi demo). Akta Kerja 1955 tidak mewajibkan bonus. Tanya HR Admin sama ada staf baharu termasuk pada tahun ini.',
        ],
        'FAQ-LETTER' => [
            'Employment Verification Letter', 'conduct', 'employment verification letter bank loan rent hospital surat pengesahan kerja pinjaman sewa',
            'Yes. Ask HR Admin for the letter and state who it is for, such as a bank, landlord or hospital, and whether your salary must be shown. It is ready within 3 working days (demo policy). ALORA does not produce this letter.',
            'Boleh. Minta surat itu daripada HR Admin dan nyatakan untuk siapa, contohnya bank, tuan rumah atau hospital, dan sama ada gaji perlu ditunjukkan. Surat siap dalam masa 3 hari bekerja (polisi demo). ALORA tidak menghasilkan surat ini.',
        ],
        'FAQ-PROFILE' => [
            'Updating Personal Details', 'conduct', 'update bank account address emergency contact tukar kemas kini akaun bank alamat nombor kecemasan',
            'Only HR Admin can change your details. Meet or write to HR Admin with proof, such as a bank statement header for a new account. Do it before the 20th so the next salary uses the new account (demo policy). Do not type your bank account or IC number in this chat.',
            'Hanya HR Admin boleh menukar maklumat anda. Jumpa atau tulis kepada HR Admin dengan bukti, contohnya kepala penyata bank untuk akaun baharu. Buat sebelum 20 hari bulan supaya gaji berikutnya masuk ke akaun baharu (polisi demo). Jangan taip nombor akaun bank atau nombor IC dalam chat ini.',
        ],
        'FAQ-RESIGN' => [
            'Resignation, Notice & Unused Leave', 'conduct', 'resign notice period unused leave encash berhenti kerja notis tempoh baki cuti tebus tunai',
            'Follow the notice in your contract. If the contract does not state one, the minimum is 4 weeks (under 2 years of service), 6 weeks (2 to under 5 years) or 8 weeks (5 years or more). You may take your earned annual leave before the last day, and leave that is not taken is paid in cash, except after dismissal for misconduct. A shorter notice needs the company\'s agreement or payment in place of the notice. (Employment Act 1955, sections 12, 13 and 60E.)',
            'Ikut notis dalam kontrak anda. Kalau kontrak tidak menyatakannya, tempoh minimum ialah 4 minggu (bawah 2 tahun khidmat), 6 minggu (2 hingga bawah 5 tahun) atau 8 minggu (5 tahun ke atas). Anda boleh mengambil cuti tahunan yang sudah layak sebelum hari terakhir, dan cuti yang tidak diambil dibayar tunai, kecuali jika dibuang kerja kerana salah laku. Notis yang lebih pendek perlukan persetujuan syarikat atau bayaran ganti notis. (Akta Kerja 1955, seksyen 12, 13 dan 60E.)',
        ],
        'FAQ-LATE' => [
            'Lateness & Warning Letters', 'conduct', 'late warning letter 15 minutes lewat surat amaran',
            'No, one late arrival does not bring a warning letter. HR reviews a case when somebody is more than 15 minutes late 2 times or more within 14 days. Two times leads to a verbal reminder and three or more to formal coaching. HR Admin always reviews it first, and the company must hold an inquiry before punishing misconduct (Employment Act 1955, section 14).',
            'Tidak, lewat sekali tidak terus mendapat surat amaran. HR menyemak kes apabila seseorang lewat lebih 15 minit sebanyak 2 kali atau lebih dalam 14 hari. Dua kali membawa kepada peringatan lisan, dan tiga kali atau lebih kepada sesi bimbingan rasmi. HR Admin sentiasa menyemaknya dahulu, dan syarikat mesti membuat siasatan sebelum menghukum salah laku (Akta Kerja 1955, seksyen 14).',
        ],
        'FAQ-COMPLAINT' => [
            'Complaints About a Colleague or Supervisor', 'conduct', 'complaint grievance harassment colleague supervisor aduan rakan sekerja penyelia gangguan',
            'Write to HR Admin directly with what happened, the date, the place and any witness. You do not need to go through your supervisor when the complaint is about them. HR Admin keeps it confidential and replies within 5 working days (demo policy). Do not write the details in this chat, because messages are kept in the audit log. You can also contact the Department of Labour (JTKSM).',
            'Tulis terus kepada HR Admin dengan apa yang berlaku, tarikh, tempat dan saksi jika ada. Anda tidak perlu melalui penyelia kalau aduan itu tentang penyelia tersebut. HR Admin merahsiakannya dan membalas dalam masa 5 hari bekerja (polisi demo). Jangan tulis butiran aduan dalam chat ini, kerana mesej disimpan dalam audit log. Anda juga boleh menghubungi Jabatan Tenaga Kerja (JTKSM).',
        ],
    ];

    private const OLD_MC = 'plus 14 days of paid Medical Leave (MC) per calendar year in accordance with the Employment Act 1955.';

    private const NEW_MC = 'plus paid Medical Leave (MC) of 14 days (under 2 years), 18 days (2 to under 5 years) or 22 days (5+ years) per calendar year, and up to 60 days when hospitalisation is needed, in accordance with the Employment Act 1955.';

    private const OLD_KEYWORDS = 'annual leave medical mc entitlement carry forward holiday vacation';

    private const NEW_KEYWORDS = 'annual leave medical mc entitlement carry forward holiday vacation cuti tahunan cuti sakit kelayakan';

    public function up(): void
    {
        foreach (self::POLICIES as $code => [$title, $category, $keywords, $english, $malay]) {
            DB::table('policy_documents')->insertOrIgnore([
                'code' => $code,
                'title' => $title,
                'category' => $category,
                'access_scope' => 'public',
                'keywords' => $keywords,
                'content' => "{$english}\n\nBahasa Melayu:\n{$malay}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->replaceMedicalLeave(self::OLD_MC, self::NEW_MC);
        DB::table('policy_documents')->where('code', 'POL-AL-01')->where('keywords', self::OLD_KEYWORDS)->update(['keywords' => self::NEW_KEYWORDS]);
    }

    public function down(): void
    {
        DB::table('policy_documents')->whereIn('code', array_keys(self::POLICIES))->delete();
        $this->replaceMedicalLeave(self::NEW_MC, self::OLD_MC);
        DB::table('policy_documents')->where('code', 'POL-AL-01')->where('keywords', self::NEW_KEYWORDS)->update(['keywords' => self::OLD_KEYWORDS]);
    }

    private function replaceMedicalLeave(string $from, string $to): void
    {
        foreach (DB::table('policy_documents')->where('code', 'POL-AL-01')->get() as $policy) {
            DB::table('policy_documents')->where('id', $policy->id)->update(['content' => str_replace($from, $to, $policy->content)]);
        }
    }
};
