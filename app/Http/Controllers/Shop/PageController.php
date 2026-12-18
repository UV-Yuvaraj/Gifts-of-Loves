<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Setting;
use App\Support\IndianPhone;
use App\Support\ShopCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        abort_unless($page->is_active, 404);

        return view('shop.page', ['page' => $page]);
    }

    public function faq(): View
    {
        return view('shop.faq', ['faqs' => ShopCache::faqs()]);
    }

    public function contact(): View
    {
        return view('shop.contact');
    }

    public function sendContact(Request $request): RedirectResponse
    {
        if ($request->filled('phone')) {
            $request->merge(['phone' => IndianPhone::tenDigits($request->input('phone'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'regex:'.IndianPhone::PATTERN],
            'order_number' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'website' => ['prohibited'], // honeypot
        ], ['phone.regex' => IndianPhone::MESSAGE]);

        $to = Setting::get('order_alert_email') ?: Setting::get('store_email');

        try {
            Mail::raw(
                "New message from the website\n\nName: {$data['name']}\nEmail: {$data['email']}\nPhone: ".($data['phone'] ?? '-')
                ."\nOrder: ".($data['order_number'] ?? '-')."\n\n{$data['message']}",
                fn ($mail) => $mail->to($to)->replyTo($data['email'], $data['name'])->subject('Website message from '.$data['name'])
            );
        } catch (\Throwable $e) {
            Log::warning('Contact form mail failed: '.$e->getMessage());
        }

        return back()->with('status', 'Thank you, '.$data['name'].'! We’ll reply within a day.');
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:120']]);
        NewsletterSubscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        return back()->with('status', 'You’re on the list! Expect little surprises in your inbox. 💌');
    }
}
