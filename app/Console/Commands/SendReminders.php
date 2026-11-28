<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\SmsLog;
use App\Services\Sms;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'billing:remind {--days=3 : Due date er koyDin age theke reminder}';
    protected $description = 'Due ba overdue bill er jonno customer ke SMS pathay (din e ekbar)';

    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $until = now()->addDays($days)->toDateString();
        $company = config('sms.company');
        $sent = 0;

        Invoice::with('customer')
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereDate('due_date', '<=', $until)
            ->whereHas('customer', fn ($q) => $q->where('status', 'active'))
            ->chunkById(200, function ($invoices) use (&$sent, $company) {
                foreach ($invoices as $inv) {
                    $already = SmsLog::where('customer_id', $inv->customer_id)
                        ->where('type', 'reminder')
                        ->whereDate('created_at', today())
                        ->exists();
                    if ($already) {
                        continue;
                    }

                    $msg = sprintf(
                        'Dear %s, your internet bill Tk %s (%s) is due on %s. Please pay to avoid disconnection. - %s',
                        $inv->customer->name,
                        number_format($inv->due),
                        $inv->invoice_no,
                        $inv->due_date->format('d M'),
                        $company
                    );
                    Sms::send($inv->customer->phone, $msg, 'reminder', $inv->customer_id);
                    $sent++;
                }
            });

        $this->info("{$sent} ta reminder SMS toiri hoyeche.");
        return self::SUCCESS;
    }
}
