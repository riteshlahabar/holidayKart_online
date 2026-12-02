<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Setting;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Users
        User::updateOrCreate(
            ['email' => 'superadmin@holidaykart.com'],
            [
                'name' => 'Super Admin',
                'password' => 'Password@123',
                'role' => 'super_admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@holidaykart.com'],
            [
                'name' => 'Admin User',
                'password' => 'Password@123',
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'manager@holidaykart.com'],
            [
                'name' => 'Content Manager',
                'password' => 'Password@123',
                'role' => 'content_manager',
            ]
        );

        // 2. Seed Settings
        $settings = [
            'site_name' => 'HolidayKart',
            'contact_email' => 'info@holidaykart.com',
            'contact_phone' => '+916289684135',
            'contact_address' => 'Jaipur, Rajasthan, India',
            'facebook_url' => 'https://facebook.com/holidaykart',
            'twitter_url' => 'https://twitter.com/holidaykart',
            'instagram_url' => 'https://instagram.com/holidaykart',
            'youtube_url' => 'https://youtube.com/holidaykart',
            'about_us' => 'HolidayKart is your premier partner in exploring the world. We offer carefully curated packages, luxury hotel stays, and custom tour packages designed to give you memories that last a lifetime.',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }

        // 3. Seed Destinations
        $destinations = [
            [
                'name' => 'Bali',
                'slug' => 'bali',
                'description' => 'Bali is a tropical paradise renowned for its forested volcanic mountains, iconic rice paddies, beaches, and coral reefs.',
                'country' => 'Indonesia',
                'featured_image' => 'assets/images/destination-1.jpg',
                'gallery' => ['assets/images/destination-1-1.jpg', 'assets/images/destination-1-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m114.5118!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd141d12389e1b7%3A0xa1e43e2e8df457c1!2sBali%2C%20Indonesia!5e0!3m2!1sen!2sin!4v1621570000000!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Explore Bali - Tropical Paradise of Indonesia',
                'seo_description' => 'Book custom Bali tour packages. Discover iconic temples, pristine beaches, and cultural tours in Bali.',
                'seo_keywords' => 'bali, indonesia, tropical paradise, travel bali',
                'status' => 'published',
            ],
            [
                'name' => 'Maldives',
                'slug' => 'maldives',
                'description' => 'The Maldives is a nation of islands in the Indian Ocean, famous for its overwater bungalows, vibrant reefs, and luxury resorts.',
                'country' => 'Maldives',
                'featured_image' => 'assets/images/destination-2.jpg',
                'gallery' => ['assets/images/destination-2-1.jpg', 'assets/images/destination-2-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m73.5361!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b599bfaafb7b7d%3A0xcd998b5840d7a6e6!2sMaldives!5e0!3m2!1sen!2sin!4v1621570000001!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Luxury Maldives Holidays - Overwater Bungalows',
                'seo_description' => 'Experience absolute luxury in the Maldives. Overwater villas, scuba diving packages, and honeymoon retreats.',
                'seo_keywords' => 'maldives, luxury vacation, overwater bungalow, indian ocean',
                'status' => 'published',
            ],
            [
                'name' => 'Paris',
                'slug' => 'paris',
                'description' => 'Paris, France’s capital, is a major European city and a global center for art, fashion, gastronomy, and culture.',
                'country' => 'France',
                'featured_image' => 'assets/images/destination-3.jpg',
                'gallery' => ['assets/images/destination-3-1.jpg', 'assets/images/destination-3-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3522!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e1f06e2b70f%3A0x40b82c3688c9460!2sParis%2C%20France!5e0!3m2!1sen!2sin!4v1621570000002!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Romantic Paris Tour - The City of Lights',
                'seo_description' => 'Plan the perfect trip to Paris. Visit Eiffel Tower, Louvre Museum, and enjoy Seine River cruises.',
                'seo_keywords' => 'paris, france, eiffel tower, city of lights, travel paris',
                'status' => 'published',
            ],
        ];

        foreach ($destinations as $dest) {
            Destination::updateOrCreate(['slug' => $dest['slug']], $dest);
        }

        // 4. Seed Hotels
        $hotels = [
            [
                'name' => 'Grand Hyatt Bali',
                'slug' => 'grand-hyatt-bali',
                'location' => 'Nusa Dua, Bali',
                'description' => 'Grand Hyatt Bali hotel is the crown jewel of resorts in Nusa Dua, Bali, with 5 pools, a luxury spa, and a white sand beach.',
                'price' => 150.00,
                'rating' => 4.8,
                'amenities' => ['Free WiFi', 'Swimming Pool', 'Spa', 'Beachfront', 'Fitness Center', 'Bar'],
                'images' => ['assets/images/hotel-1-1.jpg', 'assets/images/hotel-1-2.jpg'],
                'featured_image' => 'assets/images/hotel-1.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m115.2289!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd243cd6251b681%3A0xe5a3c9be0ab7183e!2sGrand%20Hyatt%20Bali!5e0!3m2!1sen!2sin!4v1621570000003!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
            [
                'name' => 'Conrad Maldives Rangali Island',
                'slug' => 'conrad-maldives-rangali-island',
                'location' => 'Rangali Island, Maldives',
                'description' => 'An exceptional resort in the Maldives spread across two private islands, Conrad Maldives offers the world’s first undersea residence.',
                'price' => 550.00,
                'rating' => 4.9,
                'amenities' => ['Undersea Restaurant', 'Free WiFi', 'Infinity Pool', 'Private Beach', 'Water Sports', 'Spa'],
                'images' => ['assets/images/hotel-2-1.jpg', 'assets/images/hotel-2-2.jpg'],
                'featured_image' => 'assets/images/hotel-2.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m72.7161!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b5952fdfd88819%3A0x6bfa33f99e4b3ab5!2sConrad%20Maldives%20Rangali%20Island!5e0!3m2!1sen!2sin!4v1621570000004!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
            [
                'name' => 'Hotel Ritz Paris',
                'slug' => 'hotel-ritz-paris',
                'location' => 'Place Vendôme, Paris',
                'description' => 'Located in the heart of Paris, the Ritz Paris is an iconic palace hotel featuring Michelin-starred restaurants, historic bars, and private spa gardens.',
                'price' => 800.00,
                'rating' => 5.0,
                'amenities' => ['Michelin Star Dining', 'Indoor Pool', 'Luxury Spa', 'Fitness Center', 'Historic Bar', '24-hour Room Service'],
                'images' => ['assets/images/hotel-3-1.jpg', 'assets/images/hotel-3-2.jpg'],
                'featured_image' => 'assets/images/hotel-3.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3292!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e3b0bc8be5b%3A0x2a0bf209214713c7!2sRitz%20Paris!5e0!3m2!1sen!2sin!4v1621570000005!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
        ];

        foreach ($hotels as $hot) {
            Hotel::updateOrCreate(['slug' => $hot['slug']], $hot);
        }

        // 5. Seed Travel Packages
        $packages = [
            [
                'title' => 'Beautiful Bali Getaway',
                'slug' => 'beautiful-bali-getaway',
                'short_description' => 'Discover the temples, beaches, and rich culture of Bali over 5 days.',
                'description' => 'This comprehensive package guides you through the best of Bali, from the beaches of Nusa Dua to the spiritual temples of Ubud. Perfect for couples, families, and solo travellers.',
                'price' => 799.00,
                'discount_price' => 599.00,
                'duration' => '5 Days / 4 Nights',
                'location' => 'Bali',
                'country' => 'Indonesia',
                'featured_image' => 'assets/images/package-1.jpg',
                'gallery_images' => ['assets/images/package-1-1.jpg', 'assets/images/package-1-2.jpg'],
                'included_services' => ['4 Nights Stay in 4-Star Resort', 'Daily Breakfast', 'Airport Transfers', 'Guided Ubud Tour', 'Tanah Lot Sunset Entry Tickets'],
                'excluded_services' => ['International Flight Tickets', 'Personal Expenses', 'Lunch and Dinner', 'Travel Insurance'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Arrival & Hotel Transfer', 'description' => 'Land in Denpasar Airport. Meet our guide and transfer to your Nusa Dua beach resort. Day at leisure.'],
                    ['day' => 2, 'title' => 'Ubud Cultural Excursion', 'description' => 'Explore the Sacred Monkey Forest, Ubud Royal Palace, and Tegallalang Rice Terraces.'],
                    ['day' => 3, 'title' => 'Water Sports & Tanah Lot Temple', 'description' => 'Morning watersports at Tanjung Benoa. Afternoon visit to the spectacular sea temple Tanah Lot for sunset.'],
                    ['day' => 4, 'title' => 'Nusa Penida Day Trip', 'description' => 'Fast boat ride to Nusa Penida. Visit Kelingking Beach, Broken Beach, and Angel Billabong.'],
                    ['day' => 5, 'title' => 'Souvenir Shopping & Departure', 'description' => 'Free time for local shopping. Transfer to airport for your flight back home.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m114.5118!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd141d12389e1b7%3A0xa1e43e2e8df457c1!2sBali%2C%20Indonesia!5e0!3m2!1sen!2sin!4v1621570000000!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => '5-Day Beautiful Bali Getaway Tour Package | HolidayKart',
                'seo_description' => 'Enjoy our bestseller 5-day Bali package. Includes beachfront resort, guided Ubud tours, Nusa Penida excursion, and transfers.',
                'seo_keywords' => 'bali tour package, bali travel deal, ubud tour, nusa penida',
                'status' => 'published',
                'featured' => true,
            ],
            [
                'title' => 'Luxurious Maldives Escape',
                'slug' => 'luxurious-maldives-escape',
                'short_description' => 'Escape to the ultimate luxury overwater bungalow retreat in the Maldives.',
                'description' => 'Indulge in an exquisite 4-day vacation on a private island. Enjoy world-class dining, house reef snorkeling, and unlimited ocean views from your overwater deck.',
                'price' => 1599.00,
                'discount_price' => 1299.00,
                'duration' => '4 Days / 3 Nights',
                'location' => 'Rangali Island',
                'country' => 'Maldives',
                'featured_image' => 'assets/images/package-2.jpg',
                'gallery_images' => ['assets/images/package-2-1.jpg', 'assets/images/package-2-2.jpg'],
                'included_services' => ['3 Nights in Water Villa', 'All-Inclusive Meals (Breakfast, Lunch, Dinner)', 'Seaplane Transfers from Male', 'Snorkeling Gear Rental', 'Sunset Dolphin Cruise'],
                'excluded_services' => ['Spa Treatments', 'Premium Alcoholic Drinks', 'Scuba Diving Certification Courses'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Seaplane Arrival & Overwater Check-in', 'description' => 'Arrive in Male. Fly via seaplane to Rangali Island resort. Check into your private water villa with steps leading directly into the lagoon.'],
                    ['day' => 2, 'title' => 'Coral Reef Snorkeling & Dining', 'description' => 'Guided snorkeling in the resort house reef. Dine at the underwater restaurant in the evening.'],
                    ['day' => 3, 'title' => 'Sunset Dolphin Cruise & Beach BBQ', 'description' => 'Day spent relaxing. Evening dolphin cruise with champagne, followed by a private beachside BBQ dinner.'],
                    ['day' => 4, 'title' => 'Spa Session & Seaplane Transfer', 'description' => 'Morning spa message. Fly back to Male in the afternoon for international departure.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m72.7161!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b5952fdfd88819%3A0x6bfa33f99e4b3ab5!2sConrad%20Maldives%20Rangali%20Island!5e0!3m2!1sen!2sin!4v1621570000004!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Luxury 4-Day Maldives Escape Tour | HolidayKart',
                'seo_description' => 'Relax in an overwater villa in the Maldives. 4-day all-inclusive package with seaplane transfers, undersea dining, and excursions.',
                'seo_keywords' => 'maldives package, overwater villa deal, luxury travel maldives',
                'status' => 'published',
                'featured' => true,
            ],
            [
                'title' => 'Romantic Paris Getaway',
                'slug' => 'romantic-paris-getaway',
                'short_description' => 'Experience the magic of Paris with Eiffel Tower tours and Seine River cruises.',
                'description' => 'Discover the city of love. Stroll along the Champs-Élysées, view masterpieces at the Louvre, and experience a candlelit dinner on the River Seine.',
                'price' => 1499.00,
                'discount_price' => null,
                'duration' => '6 Days / 5 Nights',
                'location' => 'Paris',
                'country' => 'France',
                'featured_image' => 'assets/images/package-3.jpg',
                'gallery_images' => ['assets/images/package-3-1.jpg', 'assets/images/package-3-2.jpg'],
                'included_services' => ['5 Nights in Palace Hotel', 'Daily French Breakfast', 'Eiffel Tower Skip-the-Line Priority Pass', 'Seine River Dinner Cruise', 'Louvre Museum Tour Guide'],
                'excluded_services' => ['Airfares', 'Tips & Gratuities', 'Visa Fees'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Bonjour Paris - Hotel Check-In', 'description' => 'Transfer from CDG Airport to your hotel. Evening walk around Place Vendôme.'],
                    ['day' => 2, 'title' => 'Eiffel Tower & Seine Cruise', 'description' => 'Skip the line at Eiffel Tower to reach the summit. Romantic dinner cruise on the Seine River in the evening.'],
                    ['day' => 3, 'title' => 'Louvre Museum & Notre-Dame', 'description' => 'Guided tour of the Louvre to see Mona Lisa. Visit the Latin Quarter and Notre-Dame Cathedral.'],
                    ['day' => 4, 'title' => 'Palace of Versailles Tour', 'description' => 'Day excursion to the historic Palace of Versailles. Guided tour of the Hall of Mirrors and royal gardens.'],
                    ['day' => 5, 'title' => 'Champs-Élysées & Shopping', 'description' => 'Shopping at Galeries Lafayette and walks down Champs-Élysées. Farewell French gourmet dinner.'],
                    ['day' => 6, 'title' => 'Au Revoir Paris', 'description' => 'Transfer to CDG Airport for your return flight.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3522!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e1f06e2b70f%3A0x40b82c3688c9460!2sParis%2C%20France!5e0!3m2!1sen!2sin!4v1621570000002!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Romantic 6-Day Paris Vacation Package | HolidayKart',
                'seo_description' => 'Plan a romantic Paris trip. 6-day package with Palace hotel, Eiffel Tower priority entry, Seine dinner cruise, and Louvre tour.',
                'seo_keywords' => 'paris tour, romantic paris vacation, eiffel tower package, travel to paris',
                'status' => 'published',
                'featured' => false,
            ],
        ];

        foreach ($packages as $pkg) {
            TravelPackage::updateOrCreate(['slug' => $pkg['slug']], $pkg);
        }

        // 6. Seed Blog Categories & Posts
        $cat1 = BlogCategory::updateOrCreate(['slug' => 'travel-tips'], ['name' => 'Travel Tips']);
        $cat2 = BlogCategory::updateOrCreate(['slug' => 'destinations'], ['name' => 'Destinations']);
        $cat3 = BlogCategory::updateOrCreate(['slug' => 'hotel-reviews'], ['name' => 'Hotel Reviews']);

        $posts = [
            [
                'title' => '10 Essential Things to Pack for Your Bali Vacation',
                'slug' => '10-essential-things-to-pack-for-your-bali-vacation',
                'content' => '<p>Packing for Bali is simple if you focus on light, breathable fabrics and proper footwear. Here is our list of the top 10 essentials:</p>
                <ol>
                    <li>Light cotton clothes for hot tropical afternoons.</li>
                    <li>Sturdy walking shoes for Ubud hiking and rice terrace climbs.</li>
                    <li>Modest temple wear (sarongs) though they can be rented locally.</li>
                    <li>Reef-safe sunscreen to protect marine life.</li>
                    <li>Universal adapter for charging electronics.</li>
                    <li>A dry bag for boating day trips.</li>
                    <li>Insect repellent for Ubud evenings.</li>
                    <li>Reusable water bottle to stay hydrated.</li>
                    <li>First-aid kit with basic medication.</li>
                    <li>Swimwear and rash guards.</li>
                </ol>
                <p>Ensure you have copies of your travel documents saved offline!</p>',
                'featured_image' => 'assets/images/blog-1.jpg',
                'category_id' => $cat1->id,
                'tags' => ['Bali', 'Packing Guide', 'Travel Tips'],
                'seo_title' => '10 Things to Pack for Bali: Packing Checklist | HolidayKart',
                'seo_description' => 'What to pack for your tropical holiday in Bali. Comprehensive packing list including temple sarongs, reef sunscreen, and footwear.',
                'seo_keywords' => 'pack for bali, bali checklist, travel tips bali',
                'status' => 'published',
                'publish_at' => now(),
            ],
            [
                'title' => 'Why Maldives is the Ultimate Honeymoon Destination',
                'slug' => 'why-maldives-is-the-ultimate-honeymoon-destination',
                'content' => '<p>The Maldives is a dream destination for newlyweds. The separation of resorts onto private islands creates an atmosphere of unparalleled seclusion and romance.</p>
                <p>Imagine waking up in an overwater villa, stepping directly into warm sapphire waters, and spending your evenings watching the sunset from a private catamaran cruise. Resorts like Conrad Rangali Island provide personal hosts, private chef dinners on sandbanks, and luxury spa treatments designed for couples.</p>
                <p>It is the quintessential beach paradise where you can truly focus on each other.</p>',
                'featured_image' => 'assets/images/blog-2.jpg',
                'category_id' => $cat2->id,
                'tags' => ['Maldives', 'Honeymoon', 'Luxury Travel'],
                'seo_title' => 'Maldives Honeymoon Guide: Why It’s the Best | HolidayKart',
                'seo_description' => 'Plan your dream honeymoon in the Maldives. Explore overwater villas, romantic sandbank dinners, and private dolphin cruises.',
                'seo_keywords' => 'maldives honeymoon, romantic vacation, private island resort',
                'status' => 'published',
                'publish_at' => now(),
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::updateOrCreate(['slug' => $post['slug']], $post);
        }

        $this->call([
            TradingCountrySeeder::class,
            TransferSeeder::class,
        ]);
    }
}
