<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;

class SendMaintenanceAnnouncement implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public bool $enabled)
    {
    }

    public function handle(): void
    {
        $appName = config('app.name');
        $subject = $this->enabled
            ? __(':app is under maintenance', ['app' => $appName])
            : __(':app is back online', ['app' => $appName]);
        $message = $this->enabled
            ? __('The system is temporarily unavailable while maintenance is in progress. We will email you when access is restored.')
            : __('Maintenance is complete. You can sign in and use the system again.');
        $link = $this->enabled ? [] : [__('Visit the website') => url('/')];

        $emails = DB::table('users')->selectRaw('LOWER(TRIM(email)) AS email')->whereNotNull('email');
        foreach (['admins', 'doctors', 'clinics'] as $table) {
            $emails->union(DB::table($table)->selectRaw('LOWER(TRIM(email)) AS email')->whereNotNull('email'));
        }
        foreach (['healthcare_institutions', 'medical_suppliers'] as $table) {
            $emails->union(DB::table($table)
                ->selectRaw('LOWER(TRIM(official_email)) AS email')
                ->whereNotNull('official_email')
                ->whereNotNull('password'));
        }

        DB::query()->fromSub($emails, 'account_emails')->orderBy('email')->chunk(500, function ($recipients) use ($subject, $message, $link) {
            foreach ($recipients as $recipient) {
                if (filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) {
                    GlobalMailJob::dispatch($recipient->email, $subject, $message, $link);
                }
            }
        });
    }
}
