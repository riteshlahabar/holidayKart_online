<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\HotelRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HotelController extends Controller
{
    protected $hotelRepo;

    public function __construct(HotelRepositoryInterface $hotelRepo)
    {
        $this->hotelRepo = $hotelRepo;
    }

    public function index()
    {
        $hotels = $this->hotelRepo->all();

        return view('admin.hotels.index', compact('hotels'));
    }

    public function create()
    {
        return view('admin.hotels.create');
    }

    public function store(Request $request)
    {
        $request->merge(['images' => $this->decodeImagesJson($request)]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:hotels,slug',
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'rating' => 'required|numeric|min:0|max:5',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'featured_image' => 'nullable|string',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
        ]);

        $data = $this->normalizeHotelImages($data);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $this->hotelRepo->create($data);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel created successfully.');
    }

    public function edit($id)
    {
        $hotel = $this->hotelRepo->find($id);

        return view('admin.hotels.edit', compact('hotel'));
    }

    public function update(Request $request, $id)
    {
        $hotel = $this->hotelRepo->find($id);

        $request->merge(['images' => $this->decodeImagesJson($request)]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:hotels,slug,'.$hotel->id,
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'rating' => 'required|numeric|min:0|max:5',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'featured_image' => 'nullable|string',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
        ]);

        $data = $this->normalizeHotelImages($data);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $this->hotelRepo->update($id, $data);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel updated successfully.');
    }

    public function destroy($id)
    {
        $this->hotelRepo->delete($id);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel deleted successfully.');
    }

    private function decodeImagesJson(Request $request): array
    {
        if (! $request->filled('images_json')) {
            return $request->input('images', []) ?? [];
        }

        $decoded = json_decode($request->input('images_json'), true);

        return is_array($decoded) ? array_values(array_filter($decoded)) : [];
    }

    private function normalizeHotelImages(array $data): array
    {
        $images = $data['images'] ?? [];

        if (! empty($data['featured_image']) && ! in_array($data['featured_image'], $images, true)) {
            array_unshift($images, $data['featured_image']);
        }

        if (empty($data['featured_image']) && ! empty($images)) {
            $data['featured_image'] = $images[0];
        }

        $data['images'] = array_values(array_unique($images));

        return $data;
    }
}
