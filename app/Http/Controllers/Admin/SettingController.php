<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use App\Services\WhatsappService;
use App\Support\PageSettings;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $packageOptions = TravelPackage::where('status', 'published')
            ->orderBy('title')
            ->get(['id', 'title', 'location']);

        $hotelOptions = Hotel::where('status', 'published')
            ->orderBy('name')
            ->get(['id', 'name', 'location']);

        return view('admin.settings.index', [
            'packageOptions' => $packageOptions,
            'hotelOptions' => $hotelOptions,
            'featuredSectionsRaw' => PageSettings::featuredSectionsRaw(),
            'heroSlidesRaw' => PageSettings::heroSlidesRaw(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:255',
            'contact_address' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:255',
            'frontend_theme' => 'nullable|in:modern,classic',
            'site_logo' => 'nullable|string|max:255',
            'hero_bg' => 'nullable|string|max:255',
            'hero_video' => 'nullable|string|max:255',
            'hero_banner_mode' => 'nullable|in:static,slider',
            'hero_slides' => 'nullable|array',
            'hero_slides.*.type' => 'nullable|in:image,video',
            'hero_slides.*.media' => 'nullable|string|max:500',
            'hero_title' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:500',
            'hero_tagline' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'social_facebook' => 'nullable|url|max:255',
            'social_twitter' => 'nullable|url|max:255',
            'social_instagram' => 'nullable|url|max:255',
            'social_youtube' => 'nullable|url|max:255',
            'about_us' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string|max:255',
            'home_destinations_title' => 'nullable|string|max:255',
            'home_destinations_subtitle' => 'nullable|string|max:500',
            'home_services_title' => 'nullable|string|max:255',
            'home_services_discount_text' => 'nullable|string|max:255',
            'home_services_discount_link' => 'nullable|string|max:255',
            'home_packages_title' => 'nullable|string|max:255',
            'home_packages_subtitle' => 'nullable|string|max:500',
            'home_offer_banner_tagline' => 'nullable|string|max:255',
            'home_offer_banner_title' => 'nullable|string|max:255',
            'home_offer_banner_btn_text' => 'nullable|string|max:255',
            'home_offer_banner_btn_link' => 'nullable|string|max:255',
            'home_offer_banner_bg' => 'nullable|string|max:255',
            'home_offer_packages_title' => 'nullable|string|max:255',
            'home_offer_packages_subtitle' => 'nullable|string|max:500',
            'home_trip_title' => 'nullable|string|max:255',
            'home_trip_subtitle' => 'nullable|string|max:500',
            'home_blog_title' => 'nullable|string|max:255',
            'home_blog_subtitle' => 'nullable|string|max:500',
            'home_testimonials_title' => 'nullable|string|max:255',
            'home_testimonials_subtitle' => 'nullable|string|max:500',
            'home_faq_title' => 'nullable|string|max:255',
            'home_faq_subtitle' => 'nullable|string|max:500',
            'home_testimonials_title' => 'nullable|string|max:255',
            'home_testimonials_subtitle' => 'nullable|string|max:500',
            'homepage_services_json' => 'nullable|string',
            'homepage_faqs_json' => 'nullable|string',
            'homepage_counters_json' => 'nullable|string',
            'home_featured_packages_limit' => 'nullable|integer|min:1|max:12',
            'home_hotels_title' => 'nullable|string|max:255',
            'home_hotels_subtitle' => 'nullable|string|max:500',
            'testimonials' => 'nullable|array',
            'testimonials.*.name' => 'nullable|string|max:255',
            'testimonials.*.role' => 'nullable|string|max:255',
            'testimonials.*.headline' => 'nullable|string|max:255',
            'testimonials.*.text' => 'nullable|string|max:2000',
            'testimonials.*.rating' => 'nullable|integer|min:1|max:5',
            'testimonials.*.image' => 'nullable|string|max:500',
            // Points System Settings
            'points_enabled' => 'nullable|boolean',
            'points_signup_bonus' => 'nullable|integer|min:0',
            'points_value' => 'nullable|numeric|min:0',
            'points_earn_packages_type' => 'nullable|in:flat,percent',
            'points_earn_packages_val' => 'nullable|numeric|min:0',
            'points_earn_transfers_type' => 'nullable|in:flat,percent',
            'points_earn_transfers_val' => 'nullable|numeric|min:0',
            'points_display_offer' => 'nullable|boolean',
            'points_offer_banner_text' => 'nullable|string',
            'points_offer_bg' => 'nullable|string',
            'transfer_time_label' => 'nullable|string|max:255',
            'transfer_cancel_policy_1' => 'nullable|string|max:255',
            'transfer_cancel_policy_2' => 'nullable|string|max:255',
            'transfer_sidebar_cancel_title' => 'nullable|string|max:255',
            'transfer_sidebar_cancel_desc' => 'nullable|string|max:255',
            'transfer_sidebar_reserve_title' => 'nullable|string|max:255',
            'transfer_sidebar_reserve_desc' => 'nullable|string|max:255',
            'transfer_page_title' => 'nullable|string|max:255',
            'transfer_page_subtitle' => 'nullable|string|max:500',
            'transfer_options_title' => 'nullable|string|max:255',
            'transfer_details_title' => 'nullable|string|max:255',
            'transfer_price_markup_percent' => 'nullable|integer|min:0|max:100',
            'transfer_default_gallery_1' => 'nullable|string|max:255',
            'transfer_default_gallery_2' => 'nullable|string|max:255',
            'transfer_default_gallery_3' => 'nullable|string|max:255',
            'transfer_default_gallery_4' => 'nullable|string|max:255',
            'transfer_default_gallery_5' => 'nullable|string|max:255',
            'transfer_fallback_image_sedan' => 'nullable|string|max:255',
            'transfer_fallback_image_muv' => 'nullable|string|max:255',
            'transfer_fallback_image_van' => 'nullable|string|max:255',
            'transfer_fallback_image_default' => 'nullable|string|max:255',
            'whatsapp_enabled' => 'nullable|boolean',
            'whatsapp_base_url' => 'nullable|url|max:255',
            'whatsapp_client_id' => 'nullable|string|max:255',
            'whatsapp_api_key' => 'nullable|string|max:255',
            'razorpay_enabled' => 'nullable|boolean',
            'razorpay_mode' => 'nullable|in:test,live',
            'razorpay_test_key' => 'nullable|string|max:255',
            'razorpay_test_secret' => 'nullable|string|max:255',
            'razorpay_live_key' => 'nullable|string|max:255',
            'razorpay_live_secret' => 'nullable|string|max:255',
            'cart_terms_enabled' => 'nullable|boolean',
            'cart_terms_label' => 'nullable|string|max:255',
            'cart_terms_text' => 'nullable|string|max:50000',
        ]);

        $jsonFields = [
            'homepage_services_json' => 'homepage_services',
            'homepage_faqs_json' => 'homepage_faqs',
            'homepage_counters_json' => 'homepage_counters',
        ];

        foreach ($jsonFields as $input => $key) {
            if ($request->has($input)) {
                $this->saveJsonSetting($request->input($input), $key);
            }
            unset($data[$input]);
        }

        unset($data['hero_banner_mode'], $data['hero_slides'], $data['testimonials']);

        // Handle points and whatsapp checkboxes separately if they are missing (browsers don't submit unchecked checkboxes)
        Setting::set('points_enabled', $request->boolean('points_enabled'));
        Setting::set('points_display_offer', $request->boolean('points_display_offer'));
        Setting::set('whatsapp_enabled', $request->boolean('whatsapp_enabled'));
        Setting::set('razorpay_enabled', $request->boolean('razorpay_enabled'));
        Setting::set('cart_terms_enabled', $request->boolean('cart_terms_enabled'));

        if ($request->filled('frontend_theme')) {
            Setting::set('frontend_theme', $request->input('frontend_theme') === 'classic' ? 'classic' : 'modern');
        } elseif ($request->filled('admin_theme')) {
            // Back-compat if old field name is still posted
            Setting::set('frontend_theme', $request->input('admin_theme') === 'classic' ? 'classic' : 'modern');
        }

        if ($request->boolean('razorpay_enabled')) {
            $mode = $request->input('razorpay_mode', 'test') === 'live' ? 'live' : 'test';
            $key = $mode === 'live'
                ? trim((string) $request->input('razorpay_live_key', ''))
                : trim((string) $request->input('razorpay_test_key', ''));
            $secret = $mode === 'live'
                ? trim((string) $request->input('razorpay_live_secret', ''))
                : trim((string) $request->input('razorpay_test_secret', ''));
            if ($key === '' || $secret === '') {
                return back()->withInput()->withErrors([
                    'razorpay_enabled' => 'Razorpay Key ID and Secret are required for the selected mode when enabling the gateway.',
                ])->with('settings_active_tab', 'razorpay');
            }
        }

        if ($request->filled('whatsapp_base_url')) {
            $normalizedUrl = preg_replace('#/send-text$#i', '', rtrim(trim($request->input('whatsapp_base_url')), '/'));
            if (str_starts_with(strtolower($normalizedUrl), 'http://')) {
                $normalizedUrl = 'https://'.substr($normalizedUrl, 7);
            }
            $data['whatsapp_base_url'] = $normalizedUrl;
        }

        foreach ($data as $key => $value) {
            if ($key === 'home_offer_banner_bg' && trim((string) ($value ?? '')) === '') {
                Setting::set($key, 'assets/img/home1/home1-offer-banner-bg.jpg');

                continue;
            }
            if (in_array($key, ['points_enabled', 'points_display_offer', 'whatsapp_enabled', 'razorpay_enabled', 'cart_terms_enabled', 'frontend_theme', 'admin_theme'], true)) {
                continue; // Handled explicitly above
            }
            Setting::set($key, $value ?? '');
        }

        Setting::set('hero_banner_mode', $request->input('hero_banner_mode') === 'slider' ? 'slider' : 'static');
        $this->saveHeroSlides($request->input('hero_slides', []));
        $this->saveTestimonials($request->input('testimonials', []));

        $sections = [];
        foreach (array_keys(PageSettings::defaultSections()) as $sectionKey) {
            $sections[$sectionKey] = $request->boolean('home_section_'.$sectionKey);
        }
        Setting::set('homepage_sections', $sections);
        Setting::set('home_featured_packages_only', $request->boolean('home_featured_packages_only'));
        Setting::set('home_featured_packages_limit', $request->input('home_featured_packages_limit', 4));
        $this->saveFeaturedSections($request->input('featured_sections', []));
        Setting::set('transfer_advance_booking_restriction', $request->boolean('transfer_advance_booking_restriction'));

        return back()->with('success', 'Settings updated successfully.');
    }

    private function saveFeaturedSections($rows): void
    {
        if (! is_array($rows)) {
            Setting::set('homepage_featured_sections', []);

            return;
        }

        $sections = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ids = $row['ids'] ?? [];
            if (! is_array($ids)) {
                $ids = array_filter(array_map('trim', explode(',', (string) $ids)));
            }

            $sections[] = [
                'enabled' => ! empty($row['enabled']),
                'type' => ($row['type'] ?? 'package') === 'hotel' ? 'hotel' : 'package',
                'title' => trim($row['title'] ?? ''),
                'subtitle' => trim($row['subtitle'] ?? ''),
                'ids' => array_values(array_unique(array_filter(array_map('intval', $ids)))),
                'show_hot_badge' => ! empty($row['show_hot_badge']),
                'cta_text' => trim($row['cta_text'] ?? ''),
                'cta_link' => trim($row['cta_link'] ?? ''),
            ];
        }

        Setting::set('homepage_featured_sections', $sections);
    }

    private function saveHeroSlides($rows): void
    {
        if (! is_array($rows)) {
            Setting::set('homepage_hero_slides', []);

            return;
        }

        $slides = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $media = trim((string) ($row['media'] ?? ''));
            if ($media === '') {
                continue;
            }
            $slides[] = [
                'type' => ($row['type'] ?? 'image') === 'video' ? 'video' : 'image',
                'media' => $media,
            ];
        }

        Setting::set('homepage_hero_slides', $slides);

        $first = $slides[0] ?? null;
        if ($first) {
            if ($first['type'] === 'video') {
                Setting::set('hero_video', $first['media']);
                Setting::set('hero_bg', '');
            } else {
                Setting::set('hero_bg', $first['media']);
                Setting::set('hero_video', '');
            }
        }
    }

    private function saveTestimonials($rows): void
    {
        if (! is_array($rows)) {
            Setting::set('homepage_testimonials', []);

            return;
        }

        $items = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            if ($name === '' || $text === '') {
                continue;
            }

            $rating = (int) ($row['rating'] ?? 5);
            if ($rating < 1 || $rating > 5) {
                $rating = 5;
            }

            $item = [
                'name' => $name,
                'text' => $text,
                'rating' => $rating,
            ];

            $role = trim((string) ($row['role'] ?? ''));
            if ($role !== '') {
                $item['role'] = $role;
            }

            $headline = trim((string) ($row['headline'] ?? ''));
            if ($headline !== '') {
                $item['headline'] = $headline;
            }

            $image = trim((string) ($row['image'] ?? ''));
            if ($image !== '') {
                $item['image'] = $image;
            }

            $items[] = $item;
        }

        Setting::set('homepage_testimonials', $items);
    }

    private function saveJsonSetting(?string $raw, string $key): void
    {
        if ($raw === null || trim($raw) === '') {
            Setting::set($key, []);

            return;
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            Setting::set($key, $decoded);
        }
    }

    public function testWhatsapp(Request $request)
    {
        $request->validate([
            'test_phone' => 'required|string|max:50',
            'include_pdf' => 'nullable|boolean',
        ]);

        $pdfUrl = null;
        if ($request->boolean('include_pdf', true)) {
            $latestBooking = TransferBooking::query()->latest('id')->first();
            if ($latestBooking) {
                $pdfUrl = url(route('transfer.pdf', ['booking_ref' => $latestBooking->booking_ref], false));
            }
        }

        $result = WhatsappService::sendTestBill($request->test_phone, $pdfUrl);

        if (! $result['success']) {
            $error = $result['error'] ?? 'WhatsApp test failed. Check API settings and try again.';
            $health = WhatsappService::checkApiHealth();

            if (! empty($health['base_url'])) {
                $error .= ' (API: '.$health['base_url'];
                if (! empty($health['client_id'])) {
                    $error .= ', Client ID: '.$health['client_id'];
                }
                $error .= ')';
            }

            if (! $health['ok'] && empty($result['error'])) {
                $error = ($health['error'] ?? $error);
            }

            return back()
                ->with('error', $error)
                ->with('settings_active_tab', 'whatsapp')
                ->withInput();
        }

        $phone = $result['phone'];
        $message = "Test WhatsApp sent to {$phone}.";
        if ($result['text_sent']) {
            $message .= ' Confirmation message delivered.';
        }
        if ($result['pdf_sent']) {
            $message .= ' Test PDF bill delivered.';
        } elseif ($request->boolean('include_pdf', true) && ! $pdfUrl) {
            $message .= ' No transfer booking found for PDF test (text only).';
        } elseif (! empty($result['error'])) {
            $message .= ' '.$result['error'];
        }

        return back()->with('success', $message)->with('settings_active_tab', 'whatsapp');
    }
}
