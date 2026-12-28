<?php

namespace App\Models\Concerns;

/** Display helpers for job lists and details. */
trait PresentsJob
{
    public const ICONS = ['keyboard', 'smartphone', 'monitor-check', 'clipboard-list', 'languages', 'pen-tool', 'tags', 'briefcase'];

    public function iconName(): string
    {
        return in_array($this->category->icon, self::ICONS, true) ? $this->category->icon : 'briefcase';
    }

    public function slotsLeft(): int
    {
        return max(0, $this->slots_total - $this->slots_taken);
    }

    public function progress(): int
    {
        return intdiv($this->slots_taken * 100, max(1, $this->slots_total));
    }

    public function timeLeft(): string
    {
        if (! $this->expires_at) {
            return 'No deadline';
        }

        $seconds = max(0, $this->expires_at->getTimestamp() - time());
        [$value, $unit] = $seconds >= 86400 ? [(int) ceil($seconds / 86400), 'day'] : [(int) ceil($seconds / 3600), 'hour'];

        return $value.' '.$unit.($value === 1 ? '' : 's');
    }

    public function countriesLabel(): string
    {
        $codes = [];
        foreach ($this->countries as $country) {
            $codes[] = $country->iso2;
        }

        if (! $codes) {
            return 'Worldwide';
        }

        return implode(', ', array_slice($codes, 0, 3)).(count($codes) > 3 ? ' +'.(count($codes) - 3) : '');
    }
}
