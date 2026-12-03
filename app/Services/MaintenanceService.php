<?php

namespace App\Services;

use App\Jobs\SendMaintenanceAnnouncement;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;


class MaintenanceService
{
    public function isActive(): bool
    {
        if ((string) (Cache::get('setting')->maintenance_mode ?? '0') !== '1') {
            return false;
        }

        $until = $this->until();

        return $until && $until->isPast() ? $this->transition(false, onlyIfExpired: true) : true;
    }

    public function until(): ?Carbon
    {
        return $this->parseUntil(Cache::get('setting')->maintenance_until ?? '');
    }

    public function start(?Carbon $until): void
    {
        $this->transition(true, $until);
    }

    public function stop(): void
    {
        $this->transition(false);
    }

    public function toggle(): void
    {
        $this->transition(null);
    }

    private function transition(?bool $enabled, ?Carbon $until = null, bool $onlyIfExpired = false): bool
    {
        return DB::transaction(function () use ($enabled, $until, $onlyIfExpired) {
            $settings = DB::table('settings');
            $wasEnabled = (string) ((clone $settings)->where('key', 'maintenance_mode')->lockForUpdate()->value('value') ?? '0') === '1';

            if ($onlyIfExpired) {
                $currentUntil = $this->parseUntil((clone $settings)->where('key', 'maintenance_until')->value('value') ?? '');
                if (!$wasEnabled || !$currentUntil?->isPast()) {
                    return $wasEnabled;
                }
            }

            $enabled ??= !$wasEnabled;
            (clone $settings)->updateOrInsert(['key' => 'maintenance_mode'], ['value' => $enabled ? '1' : '0', 'updated_at' => now()]);
            (clone $settings)->updateOrInsert(['key' => 'maintenance_until'], ['value' => $until?->toDateTimeString() ?? '', 'updated_at' => now()]);

            DB::afterCommit(function () use ($enabled, $wasEnabled) {
                Cache::forget('setting');
                Cache::rememberForever('setting', fn () => (object) DB::table('settings')->pluck('value', 'key')->all());

                if ($enabled !== $wasEnabled) {
                    SendMaintenanceAnnouncement::dispatch($enabled);
                }
            });

            return $enabled;
        }, 3);
    }

    private function parseUntil(string $value): ?Carbon
    {
        $value = trim($value);

        return $value === '' ? null : Carbon::parse($value);
    }
}
