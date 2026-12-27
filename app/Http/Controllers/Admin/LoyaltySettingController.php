<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client\Loyalty\LoyaltySetting;
use Illuminate\Http\Request;

class LoyaltySettingController extends Controller
{
    public function edit()
    {
        return view('admin.users.loyalty', ['settings' => LoyaltySetting::current()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'points_per_100' => 'required|numeric|min:0|max:1000',
            'sar_per_point' => 'required|numeric|min:0.01|max:100',
            'max_redeem_percent' => 'required|integer|min:0|max:100',
        ]);
        $data['enabled'] = $request->boolean('enabled');

        LoyaltySetting::current()->fill($data)->save();

        return back()->with('success', 'تم حفظ إعدادات النقاط.');
    }
}