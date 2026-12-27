<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ContactSettingsRequest;
use App\Http\Requests\Admin\SiteIconRequest;
use App\Models\Setting;
use App\Support\SiteIcon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/** The settings screen. For now it holds the site icon; contact details and the rest come in a later phase. */
class SettingsController extends AdminController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Settings', [
            'contact' => [
                'whatsapp_number' => (string) Setting::get('contact', 'whatsapp_number', ''),
                'whatsapp_message' => (string) Setting::get('contact', 'whatsapp_message', ''),
                'whatsapp_label' => (string) Setting::get('contact', 'whatsapp_label', ''),
                'email' => (string) Setting::get('contact', 'email', ''),
                'recipient_email' => (string) Setting::get('contact', 'recipient_email', ''),
                'address' => array_values((array) Setting::get('contact', 'address', [])),
                'socials' => collect((array) Setting::get('social', 'items', []))
                    ->map(fn (array $i) => ['icon' => $i['icon'], 'label' => $i['label'], 'url' => $i['url'] ?? ''])->all(),
            ],
            'icon' => [
                'url' => SiteIcon::url(192),
                'custom' => SiteIcon::isCustom(),
                'min' => SiteIcon::MIN_SIDE,
            ],
        ]);
    }

    /** WhatsApp number and message, the public email, the address and the social links (PRD section 6). */
    public function updateContact(ContactSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $plain = fn (string $v) => trim(strip_tags($v));

        // wa.me wants digits only: +966501234567 becomes 966501234567.
        Setting::put('contact', 'whatsapp_number', ltrim($data['whatsapp_number'], '+'));
        Setting::put('contact', 'whatsapp_message', $plain($data['whatsapp_message']));
        Setting::put('contact', 'whatsapp_label', $plain($data['whatsapp_label']));
        Setting::put('contact', 'email', $data['email']);
        Setting::put('contact', 'recipient_email', $data['recipient_email'] ?? null);
        Setting::put('contact', 'address', array_map($plain, $data['address']));

        Setting::put('social', 'items', array_map(
            fn (array $item) => [...$item, 'url' => $data['socials'][$item['icon']] ?? null],
            (array) Setting::get('social', 'items', []),
        ));

        $this->flash(__('admin.settings.contact_saved'));

        return back();
    }

    public function updateIcon(SiteIconRequest $request, SiteIcon $icon): RedirectResponse
    {
        try {
            $icon->store($request->file('icon'));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['icon' => __('admin.settings.icon_errors.'.$e->getMessage())]);
        }

        $this->flash(__('admin.settings.icon_saved'));

        return back();
    }

    public function destroyIcon(SiteIcon $icon): RedirectResponse
    {
        $icon->remove();
        $this->flash(__('admin.settings.icon_removed'));

        return back();
    }
}
