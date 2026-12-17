<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * توجيه المستخدم إلى صفحة تسجيل الدخول الخاصة بجوجل
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * استقبال بيانات المستخدم بعد موافقته في جوجل
     */
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login') // عدّل اسم راوت تسجيل الدخول عندك إن كان مختلفاً
                ->with('error', 'تعذر تسجيل الدخول عبر جوجل، يرجى المحاولة مرة أخرى.');
        }

        // البحث عن المستخدم عبر google_id أو البريد الإلكتروني
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            // إذا كان مسجلاً مسبقاً بالإيميل فقط، نربط حسابه بـ google_id
            $updates = [];
            if (!$user->google_id) {
                $updates['google_id'] = $googleUser->getId();
            }
            if (!$user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (!$user->avatar && $googleUser->getAvatar()) {
                $updates['avatar'] = $googleUser->getAvatar();
            }

            if (!empty($updates)) {
                $user->update($updates);
            }
        } else {
            // إنشاء مستخدم جديد
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'مستخدم عبور',
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(32)), // كلمة مرور عشوائية آمنة
            ]);
        }

        Auth::login($user, remember: true);

        return redirect()->intended('/dashboard'); // عدّل المسار لصفحة العميل الرئيسية لديك
    }
}