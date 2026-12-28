<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MicroJob;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * LOCAL ONLY: active sample jobs so the Browse page can be tried. They are not funded;
 * real jobs become active only after the wallet step moves money into escrow.
 */
class DemoJobsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Demo jobs are only for APP_ENV=local.');

            return;
        }

        $client = User::where('email', 'client@example.test')->first()
            ?? User::factory()->create(['email' => 'client@example.test', 'name' => 'Demo Client']);
        $client->assignRole('client');

        // title, category slug, reward in paisa, total, taken, days, countries
        $jobs = [
            ['অ্যাপটি ইনস্টল করে একটি সমস্যা জানান', 'app-testing', 1500, 100, 58, 6, []],
            ['Type 20 product names into a sheet', 'data-entry', 800, 130, 102, 3, ['BD']],
            ['৩ মিনিটের একটি জরিপ পূরণ করুন', 'surveys-research', 500, 200, 41, 14, ['BD']],
            ['Check our website on your phone', 'website-testing', 1200, 25, 1, 23, []],
            ['Translate 10 short sentences to Bangla', 'writing-translation', 2000, 40, 12, 7, ['BD', 'IN']],
            ['Label 50 road photos', 'image-labelling', 2500, 60, 55, 2, []],
        ];

        foreach ($jobs as [$title, $slug, $reward, $total, $taken, $days, $countries]) {
            if ($client->postedJobs()->where('title', $title)->exists()) {
                continue;
            }

            $job = MicroJob::forceCreate([
                'client_id' => $client->id,
                'category_id' => Category::where('slug', $slug)->value('id'),
                'title' => $title,
                'slug' => 'demo-job',
                'instructions' => "ডেমো কাজ।\n\n1. Open https://example.com\n2. Follow the steps.\n3. Send your proof.",
                'currency_code' => 'BDT',
                'reward_minor' => $reward,
                'slots_total' => $total,
                'slots_taken' => $taken,
                'status' => 'active',
                'expires_at' => now()->addDays($days),
            ]);
            $job->countries()->sync($countries);
            $job->requirements()->create(['type' => 'text', 'label' => 'What you did']);
            $job->requirements()->create(['type' => 'screenshot', 'label' => 'Screenshot of the last step']);
        }
    }
}
