<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Services\BookingService;
use App\Models\BlogPost;
use App\Models\BlogCategory;
use App\Models\Inquiry;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\TravelPackage;
use App\Support\PageSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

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

        if (!PageSettings::featuredPackagesOnly() && $featuredPackages->count() < $limit) {
            $extraPackages = $this->packageRepo->getActive()
                ->whereNotIn('id', $featuredPackages->pluck('id'))
                ->take($limit - $featuredPackages->count());
            $featuredPackages = $featuredPackages->concat($extraPackages);
        }

        $recentPackages = $this->packageRepo->getActive()->take(6);
        $destinations = $this->destinationRepo->getActive()->take(8)->map(function ($dest) {
            $dest->packages_count = \App\Models\TravelPackage::where('status', 'published')
                ->where(function ($q) use ($dest) {
                    $q->where('location', 'like', '%' . $dest->name . '%')
                        ->orWhere('country', $dest->country);
                })
                ->count();
            return $dest;
        });
        $hotels = $this->hotelRepo->getActive()->take(3);
        $featuredSections = PageSettings::featuredSectionsForHome();

        $recentPosts = BlogPost::where('status', 'published')
            ->where(function($query) {
                $query->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            })
            ->latest()
            ->take(3)
            ->get();

        return view('frontend.index', compact('featuredPackages', 'featuredSections', 'recentPackages', 'destinations', 'hotels', 'recentPosts'));
    }

    public function packages(Request $request)
    {
        $tab = $request->get('tab');
        $type = $tab === 'activities' ? 'activity' : 'package';
        $pageTitle = $type === 'activity' ? 'Activities' : 'Travel Packages';

        $query = \App\Models\TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('type', $type);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function($q) use($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('location', 'like', "%{$keyword}%")
                  ->orWhere('country', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('duration')) {
            $query->where('duration', 'like', "%{$request->duration}%");
        }

        if ($request->filled('price_range')) {
            $priceRange = explode('-', $request->price_range);
            if (count($priceRange) === 2) {
                $query->whereBetween('price', [floatval($priceRange[0]), floatval($priceRange[1])]);
            }
        }

        $packages = $query->latest()->paginate(9);
        return view('frontend.packages', compact('packages', 'pageTitle'));
    }

    public function packageDetails($slug)
    {
        $package = $this->packageRepo->findBySlug($slug);
        $package->load(['tradingCountry', 'taxes']);
        $relatedPackages = \App\Models\TravelPackage::with('tradingCountry')
            ->where('status', 'published')
            ->where('id', '!=', $package->id)
            ->where('type', $package->type)
            ->where(function ($q) use ($package) {
                $q->where('country', $package->country);
                if ($package->trading_country_id) {
                    $q->orWhere('trading_country_id', $package->trading_country_id);
                }
            })
            ->take(3)
            ->get();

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
        $packages = \App\Models\TravelPackage::where('status', 'published')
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
        $relatedHotels = \App\Models\Hotel::where('status', 'published')
            ->where('id', '!=', $hotel->id)
            ->where('location', 'like', "%" . explode(',', $hotel->location)[0] . "%")
            ->take(3)
            ->get();

        return view('frontend.hotel-details', compact('hotel', 'relatedHotels'));
    }

    public function blog(Request $request)
    {
        $query = BlogPost::where('status', 'published')
            ->where(function($q) {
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
        $categories = BlogCategory::withCount(['posts' => function($q) {
            $q->where('status', 'published');
        }])->get();
        
        $recentPosts = BlogPost::where('status', 'published')->latest()->take(5)->get();

        return view('frontend.blog', compact('posts', 'categories', 'recentPosts'));
    }

    public function blogDetails($slug)
    {
        $post = BlogPost::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $categories = BlogCategory::withCount(['posts' => function($q) {
            $q->where('status', 'published');
        }])->get();
        $recentPosts = BlogPost::where('status', 'published')->where('id', '!=', $post->id)->latest()->take(5)->get();

        return view('frontend.blog-details', compact('post', 'categories', 'recentPosts'));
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
        $needsContactFields = !$loggedInCustomer || $bookingForOther;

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
            if (!$bookingForOther) {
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
        $booking = Booking::with('package')->where('booking_id', $bookingId)->firstOrFail();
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
        return $pdf->stream($booking->booking_id . '.pdf');
    }
}
