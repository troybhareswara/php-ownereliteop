<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $usdRate = Setting::usdRate();
        $usdSetting = Setting::query()->where('key_name', 'usd_rate')->first();
        $appTimezone = (string) config('app.timezone', 'Asia/Makassar');
        $serverNow = now()->format('D, d M Y · H:i');

        return view('admin.settings.index', compact(
            'usdRate',
            'usdSetting',
            'appTimezone',
            'serverNow'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'usd_rate' => ['required', 'integer', 'min:1000', 'max:1000000'],
        ], [
            'usd_rate.required' => 'USD exchange rate is required.',
            'usd_rate.integer' => 'USD exchange rate must be a whole number (IDR).',
            'usd_rate.min' => 'USD exchange rate must be at least Rp 1.000.',
            'usd_rate.max' => 'USD exchange rate cannot exceed Rp 1.000.000.',
        ]);

        Setting::setValue('usd_rate', (string) $validated['usd_rate']);

        return redirect()
            ->route('admin.settings.index')
            ->with('toast', ['type' => 'success', 'message' => 'USD exchange rate updated successfully']);
    }
}
