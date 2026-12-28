<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionSetting;
use App\Services\Admin\AdminAudit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function edit(): View
    {
        return view('admin.commission', ['bps' => (int) $this->global()->rate_bps]);
    }

    public function update(Request $request, AdminAudit $audit): RedirectResponse
    {
        $data = $request->validate(['percent' => ['required', 'regex:/^\d{1,2}(\.\d{1,2})?$/', 'numeric', 'max:50']]);
        $setting = $this->global();
        // Percent with two decimals is exactly basis points: "12.5" → 1250.
        $setting->fill(['rate_bps' => Money::toMinor($data['percent'])])->save();
        $audit->log('commission.updated', $setting, "{$data['percent']}%");

        return back()->with('status', 'Commission saved. It applies to jobs funded from now on.');
    }

    private function global(): CommissionSetting
    {
        return CommissionSetting::firstOrNew(['category_id' => null, 'currency_code' => null], ['rate_bps' => 1000]);
    }
}
