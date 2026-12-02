<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DestinationController extends Controller
{
    protected $destinationRepo;

    public function __construct(DestinationRepositoryInterface $destinationRepo)
    {
        $this->destinationRepo = $destinationRepo;
    }

    public function index()
    {
        $destinations = $this->destinationRepo->all();

        return view('admin.destinations.index', compact('destinations'));
    }

    public function create()
    {
        return view('admin.destinations.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:destinations,slug',
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'gallery' => 'nullable|array',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $this->destinationRepo->create($data);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination created successfully.');
    }

    public function edit($id)
    {
        $destination = $this->destinationRepo->find($id);

        return view('admin.destinations.edit', compact('destination'));
    }

    public function update(Request $request, $id)
    {
        $destination = $this->destinationRepo->find($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:destinations,slug,'.$destination->id,
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'gallery' => 'nullable|array',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $this->destinationRepo->update($id, $data);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination updated successfully.');
    }

    public function destroy($id)
    {
        $this->destinationRepo->delete($id);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination deleted successfully.');
    }
}
