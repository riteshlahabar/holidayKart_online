<?php

namespace App\Http\Controllers;

use App\Mail\PackageRequestInquiryMail;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\TransferRoute;
use App\Models\TravelPackage;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Services\BookingService;
use App\Support\IndianStates;
use App\Support\PageSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class FrontendController extends Controller
{
    protected $packageRepo;

    protected $destinationRepo;

    protected $hotelRepo;

    protected $bookingService;

    public function __construct(
        PackageRepositoryInterface $packageRepo,
        DestinationRepositoryInterface $destinationRepo,
        HotelRepositoryInterface $hotelRepo,
        BookingService $bookingService
    ) {
        $this->packageRepo = $packageRepo;
        $this->destinationRepo = $destinationRepo;
        $this->hotelRepo = $hotelRepo;
        $this->bookingService = $bookingService;
    }

    public function index()
    {
        $limit = PageSettings::featuredPackagesLimit();
        $featuredPackages = $this->packageRepo->getFeatured()->take($limit);

        if (! PageSettings::featuredPackagesOnly() && $featuredPackages->count() < $limit) {
            $extraPackages = $this->packageRepo->getActive()
                ->whereNotIn('id', $featuredPackages->pluck('id'))
                ->take($limit - $featuredPackages->count());
            $featuredPackages = $featuredPackages->concat($extraPackages);
        }

        $recentPackages = $this->packageRepo->getActive()->take(6);
        $destinations = $this->destinationRepo->getActive()->take(8)->map(function ($dest) {
            $dest->packages_count = TravelPackage::where('status', 'published')
                ->where(function ($q) use ($dest) {
                    $q->where('location', 'like', '%'.$dest->name.'%')
                        ->orWhere('country', $dest->country);
                })
                ->count();

            return $dest;
        });
        $hotels = $this->hotelRepo->getActive()->take(3);
        $featuredSections = PageSettings::featuredSectionsForHome();

        $recentPosts = BlogPost::where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            })
            ->latest()
            ->take(3)
            ->get();

        $homeTransferRoutes = collect();
        if (Schema::hasTable('transfer_routes')) {
            $homeTransferRoutes = TransferRoute::with('tradingCountry')
                ->active()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->take(PageSettings::homeTransfersLimit())
                ->get();
        }

        $homeActivities = TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('type', 'activity')
            ->orderBy('sort_order')
            ->latest()
            ->take(PageSettings::homeActivitiesLimit())
            ->get();

        return view(\App\Support\FrontendTheme::homeView(), compact(
            'featuredPackages',
            'featuredSections',
            'recentPackages',
            'destinations',
            'hotels',
            'recentPosts',
            'homeTransferRoutes',
            'homeActivities'
        ));
    }

    public function packages(Request $request)
    {
        if ($request->routeIs('activities')) {
            $type = 'activity';
            $pageTitle = 'Activities';
        } else {
            $tab = $request->get('tab');
            $type = $tab === 'activities' ? 'activity' : 'package';
            $pageTitle = $type === 'activity' ? 'Activities' : 'Travel Packages';
        }

        $query = TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('type', $type);

        if ($request->filled('keyword')) {
            $tokens = preg_split('/\s+/u', trim((string) $request->keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($tokens as $token) {
                $like = '%' . $token . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('location', 'like', $like)
                        ->orWhere('country', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('short_description', 'like', $like);
                });
            }
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', '%' . $request->location . '%');
        }

        if ($type === 'activity') {
            $packages = $query->orderBy('sort_order')->latest()->paginate(9);
        } else {
            $packages = $query->latest()->paginate(9);
        }

        return view('frontend.packages', compact('packages', 'pageTitle'));
    }

    /**
     * Packages hub: Ready Packages (book as-is) | Customize Package (day-wise builder).
     */
    public function packagesHub(Request $request)
    {
        $tab = $request->get('tab', 'ready') === 'customize' ? 'customize' : 'ready';

        $query = TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('type', 'package')
            ->where('slug', '!=', 'custom-package');

        if ($request->filled('keyword')) {
            $tokens = preg_split('/\s+/u', trim((string) $request->keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($tokens as $token) {
                $like = '%'.$token.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('location', 'like', $like)
                        ->orWhere('country', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('short_description', 'like', $like);
                });
            }
        }

        $packages = $query->orderBy('sort_order')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $builderData = null;
        if ($tab === 'customize') {
            $builderData = app(CustomPackageController::class)->builderPayload();
        }

        $pageTitle = 'Packages';

        return view('frontend.packages-hub', compact('packages', 'pageTitle', 'tab', 'builderData'));
    }

    public function packageRequest()
    {
        $activities = TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('type', 'activity')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $transferRoutes = collect();
        if (Schema::hasTable('transfer_routes')) {
            $transferRoutes = TransferRoute::with('tradingCountry')
                ->active()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get();
        }

        $customer = Auth::guard('customer')->user();

        return view('frontend.package-request', compact('activities', 'transferRoutes', 'customer'));
    }

    public function submitPackageRequest(Request $request)
    {
        $transferTableExists = Schema::hasTable('transfer_routes');

        $rules = [
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30',
            'infants' => 'nullable|integer|min:0|max:30',
            'passengers' => 'nullable|integer|min:1|max:99',
            'notes' => 'nullable|string|max:2000',
            'activity_ids' => 'nullable|array',
            'activity_ids.*' => [
                'integer',
                Rule::exists('travel_packages', 'id')->where(function ($query) {
                    $query->where('status', 'published')->where('type', 'activity');
                }),
            ],
            'transfer_route_ids' => 'nullable|array',
        ];

        if ($transferTableExists) {
            $rules['transfer_route_ids.*'] = [
                'integer',
                Rule::exists('transfer_routes', 'id')->where('is_active', true),
            ];
        } else {
            $rules['transfer_route_ids.*'] = 'integer';
        }

        $validated = $request->validate($rules);

        $adults = (int) ($validated['adults'] ?? 1);
        $children = (int) ($validated['children'] ?? 0);
        $infants = (int) ($validated['infants'] ?? 0);
        $passengers = $adults + $children + $infants;

        if ($passengers < 1) {
            return back()
                ->withInput()
                ->withErrors(['passengers' => 'Please select at least one passenger.']);
        }

        $activityIds = array_values(array_filter($validated['activity_ids'] ?? []));
        $transferIds = array_values(array_filter($validated['transfer_route_ids'] ?? []));

        if (empty($activityIds) && empty($transferIds)) {
            return back()
                ->withInput()
                ->withErrors(['selection' => 'Please select at least one activity or transfer.']);
        }

        $activities = TravelPackage::whereIn('id', $activityIds)->get();
        $transfers = $transferTableExists
            ? TransferRoute::with('tradingCountry')->whereIn('id', $transferIds)->get()
            : collect();

        $customerData = [
            'customer_name' => $validated['customer_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'passengers' => $passengers,
            'notes' => $validated['notes'] ?? null,
        ];

        $meta = [
            'submitted_at' => now(),
            'page_url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $adminEmail = Setting::get('contact_email', config('mail.from.address'));

        Mail::to($adminEmail)->send(new PackageRequestInquiryMail($customerData, $activities, $transfers, $meta));

        $messageLines = [
            'Package inquiry submitted from the website.',
            'Passengers: '.$adults.' Adult(s), '.$children.' Child(ren), '.$infants.' Infant(s) (Total: '.$passengers.')',
        ];

        if ($activities->isNotEmpty()) {
            $messageLines[] = 'Activities: '.$activities->pluck('title')->implode(', ');
        }

        if ($transfers->isNotEmpty()) {
            $messageLines[] = 'Transfers: '.$transfers->pluck('title')->implode(', ');
        }

        if (! empty($customerData['notes'])) {
            $messageLines[] = 'Notes: '.$customerData['notes'];
        }

        Inquiry::create([
            'name' => $customerData['customer_name'],
            'email' => $customerData['email'],
            'phone' => $customerData['phone'],
            'subject' => 'Package Request Inquiry',
            'message' => implode("\n", $messageLines),
            'status' => 'unread',
        ]);

        return back()->with('success', 'Your package request has been submitted successfully! Our team will contact you shortly.');
    }

    public function packageDetails($slug)
    {
        $package = $this->packageRepo->findBySlug($slug);
        $package->load(['tradingCountry', 'taxes']);
        $relatedPackages = TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('id', '!=', $package->id)
            ->where('type', $package->type)
            ->where(function ($q) use ($package) {
                $q->where('country', $package->country);
                if ($package->trading_country_id) {
                    $q->orWhere('trading_country_id', $package->trading_country_id);
                }
            });

        if ($package->type === 'activity') {
            $relatedPackages->orderBy('sort_order');
        }

        $relatedPackages = $relatedPackages->latest()->take(3)->get();

        return view('frontend.package-details', compact('package', 'relatedPackages'));
    }

    public function destinations(Request $request)
    {
        $destinations = $this->destinationRepo->getActive();

        return view('frontend.destinations', compact('destinations'));
    }

    public function destinationDetails($slug)
    {
        $destination = $this->destinationRepo->findBySlug($slug);
        $packages = TravelPackage::where('status', 'published')
            ->where('location', 'like', "%{$destination->name}%")
            ->orWhere('country', $destination->country)
            ->latest()
            ->take(6)
            ->get();

        return view('frontend.destination-details', compact('destination', 'packages'));
    }

    public function hotels(Request $request)
    {
        $hotels = $this->hotelRepo->getActive();

        return view('frontend.hotels', compact('hotels'));
    }

    public function hotelDetails($slug)
    {
        $hotel = $this->hotelRepo->findBySlug($slug);
        $relatedHotels = Hotel::where('status', 'published')
            ->where('id', '!=', $hotel->id)
            ->where('location', 'like', '%'.explode(',', $hotel->location)[0].'%')
            ->take(3)
            ->get();

        return view('frontend.hotel-details', compact('hotel', 'relatedHotels'));
    }

    public function blog(Request $request)
    {
        $query = BlogPost::where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            });

        if ($request->filled('category')) {
            $category = BlogCategory::where('slug', $request->category)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        if ($request->filled('keyword')) {
            $query->where('title', 'like', "%{$request->keyword}%")
                ->orWhere('content', 'like', "%{$request->keyword}%");
        }

        $posts = $query->latest()->paginate(6);
        $categories = BlogCategory::withCount(['posts' => function ($q) {
            $q->where('status', 'published');
        }])->get();

        $recentPosts = BlogPost::where('status', 'published')->latest()->take(5)->get();

        return view('frontend.blog', compact('posts', 'categories', 'recentPosts'));
    }

    public function blogDetails($slug)
    {
        $post = BlogPost::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $categories = BlogCategory::withCount(['posts' => function ($q) {
            $q->where('status', 'published');
        }])->get();
        $recentPosts = BlogPost::where('status', 'published')->where('id', '!=', $post->id)->latest()->take(5)->get();

        return view('frontend.blog-details', compact('post', 'categories', 'recentPosts'));
    }

    public function about()
    {
        return view('frontend.about');
    }

    public function contact()
    {
        $contactEmail = Setting::get('contact_email', 'info@holidaykart.com');
        $contactPhone = Setting::get('contact_phone', '+916289684135');
        $contactAddress = Setting::get('contact_address', 'Jaipur, Rajasthan, India');

        return view('frontend.contact', compact('contactEmail', 'contactPhone', 'contactAddress'));
    }

    public function submitContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string',
        ]);

        $data['status'] = 'unread';
        Inquiry::create($data);

        return back()->with('success', 'Thank you for your message. We will get back to you shortly.');
    }

    public function bookPackage(Request $request)
    {
        $loggedInCustomer = Auth::guard('customer')->user();
        $bookingForOther = $request->boolean('booking_for_other');
        $needsContactFields = ! $loggedInCustomer || $bookingForOther;

        $rules = [
            'package_id' => 'required|exists:travel_packages,id',
            'travel_date' => 'required|date|after_or_equal:today',
            'persons' => 'required|integer|min:1',
            'adults' => 'nullable|integer|min:0',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'booking_for_other' => 'nullable|boolean',
            'activity_route_index' => 'nullable|integer|min:0',
            'activity_spots' => 'nullable',
            'activity_service_mode' => 'nullable|in:sic,pvt',
            'activity_booking_type' => 'nullable|in:full,ticket_only',
            'activity_vehicle_id' => 'nullable|exists:transfer_vehicles,id',
            'display_currency_code' => 'nullable|string|max:10',
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ];

        if ($needsContactFields) {
            $rules['customer_name'] = 'required|string|max:255';
            $rules['email'] = 'required|email|max:255';
            $rules['phone'] = 'required|string|max:255';
        } else {
            $rules['customer_name'] = 'nullable|string|max:255';
            $rules['email'] = 'nullable|email|max:255';
            $rules['phone'] = 'required|string|max:255';
        }

        $data = $request->validate($rules);
        $data['billing_state'] = IndianStates::normalize($data['billing_state'] ?? null);

        $package = TravelPackage::findOrFail($data['package_id']);

        $adults = (int) ($data['adults'] ?? $request->input('adults', 0));
        $children = (int) ($data['children'] ?? $request->input('children', 0));
        $infants = (int) ($data['infants'] ?? $request->input('infants', 0));

        if ($adults || $children || $infants) {
            $data['persons'] = $adults + $children + $infants;
            $data['adults'] = $adults;
            $data['children'] = $children;
            $data['infants'] = $infants;
        } else {
            $data['adults'] = (int) ($data['persons'] ?? 1);
            $data['children'] = 0;
            $data['infants'] = 0;
        }

        if (! $package->isActivity()) {
            if ($data['persons'] > 9) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'persons' => 'Online booking is available for up to 9 travelers. For groups of 10 or more, please connect with us on WhatsApp.',
                    ]);
            }
        }

        if ($loggedInCustomer) {
            $data['customer_id'] = $loggedInCustomer->id;
            if (! $bookingForOther) {
                $data['customer_name'] = $loggedInCustomer->name;
                $data['email'] = $loggedInCustomer->email;
                $phone = trim((string) ($request->input('phone', '')));
                if ($phone === '') {
                    $phone = trim((string) ($loggedInCustomer->phone ?? ''));
                }
                $data['phone'] = $phone;
            }
        }

        if ($loggedInCustomer && ! $bookingForOther && ! empty($data['phone'])) {
            $loggedInCustomer->phone = $data['phone'];
            $loggedInCustomer->save();
        }

        unset($data['booking_for_other']);

        $booking = $this->bookingService->createBooking($data);

        return redirect()->route('booking.success', ['id' => $booking->booking_id])
            ->with('success', 'Booking initiated successfully!');
    }

    public function bookingSuccess($bookingId)
    {
        $booking = Booking::with('package.tradingCountry')->where('booking_id', $bookingId)->firstOrFail();

        return view('frontend.booking-success', compact('booking'));
    }

    public function bookingPdf($bookingId)
    {
        $booking = Booking::with('package')->where('booking_id', $bookingId)->firstOrFail();

        $logo = Setting::get('site_logo');
        $siteName = Setting::get('site_name', 'HolidayKart');
        $email = Setting::get('contact_email', 'info@holidaykart.com');
        $phone = Setting::get('contact_phone', '+916289684135');
        $address = Setting::get('contact_address', 'Jaipur, Rajasthan, India');

        $pdf = Pdf::loadView('pdf.booking-ticket', compact('booking', 'logo', 'siteName', 'email', 'phone', 'address'));

        return $pdf->stream($booking->booking_id.'.pdf');
    }
}
