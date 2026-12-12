<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminSocialController extends Controller
{
    public function edit()
    {
        return Inertia::render('Admin/Settings/Social', [
            'values' => collect(Setting::SOCIALS)->mapWithKeys(fn ($label, $key) => [$key => Setting::get($key) ?? ''])->all(),
        ]);
    }

    public function update(Request $request)
    {
        // Keep only digits; an 8-digit Lesotho number gets the +266 country code
        $whatsapp = preg_replace('/\D/', '', (string) $request->input('whatsapp'));
        if (strlen($whatsapp) === 8) {
            $whatsapp = '266' . $whatsapp;
        }
        $request->merge(['whatsapp' => $whatsapp ?: null]);

        $links = collect(Setting::SOCIALS)->except('whatsapp')->keys();
        $data = $request->validate(
            ['whatsapp' => ['nullable', 'digits_between:8,15']]
                + $links->mapWithKeys(fn ($key) => [$key => ['nullable', 'url:https,http', 'max:255']])->all(),
            [
                'whatsapp.digits_between' => 'Enter the WhatsApp number with its country code, e.g. +266 5981 8064.',
                'url' => 'Paste the full link to the page, starting with https://',
            ]
        );

        foreach (array_keys(Setting::SOCIALS) as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        return back()->with('success', 'Contact & social links saved.');
    }
}
