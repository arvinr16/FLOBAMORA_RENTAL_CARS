<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::orderByDesc('is_featured')->orderBy('name')->get();

        return view('admin.vehicles', compact('vehicles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['required', 'string', 'max:60'],
            'category' => ['required', 'string', 'max:60'],
            'segment_tag' => ['required', 'in:semua,wisatawan,instansi,mahasiswa'],
            'badge_label' => ['nullable', 'string', 'max:80'],
            'transmission' => ['required', 'string', 'max:60'],
            'seats' => ['required', 'integer', 'min:2', 'max:30'],
            'fuel_type' => ['required', 'string', 'max:40'],
            'year' => ['required', 'integer', 'min:2015', 'max:2030'],
            'total_units' => ['required', 'integer', 'min:1', 'max:50'],
            'available_units' => ['required', 'integer', 'min:0', 'max:50'],
            'daily_price' => ['required', 'integer', 'min:50000'],
            'driver_daily_fee' => ['required', 'integer', 'min:0'],
            'weekly_price' => ['required', 'integer', 'min:100000'],
            'monthly_price' => ['required', 'integer', 'min:500000'],
            'tour_package_price' => ['required', 'integer', 'min:0'],
            'requires_driver' => ['nullable', 'boolean'],
            'delivery_note' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'features_text' => ['nullable', 'string'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $imagePath = 'images/fleet/toyota-avanza.jpg';
        if ($request->hasFile('image_file')) {
            $filename = Str::slug($validated['name']) . '-' . time() . '.' . $request->file('image_file')->extension();
            $request->file('image_file')->move(public_path('images/fleet'), $filename);
            $imagePath = 'images/fleet/' . $filename;
        }

        $features = collect(explode(',', (string) ($validated['features_text'] ?? '')))
            ->map(fn ($f) => trim($f))
            ->filter()
            ->values()
            ->all();

        $slug = Str::slug($validated['name']);
        if (Vehicle::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        Vehicle::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'brand' => $validated['brand'],
            'category' => $validated['category'],
            'segment_tag' => $validated['segment_tag'],
            'badge_label' => $validated['badge_label'] ?? null,
            'transmission' => $validated['transmission'],
            'seats' => $validated['seats'],
            'fuel_type' => $validated['fuel_type'],
            'year' => $validated['year'],
            'total_units' => $validated['total_units'],
            'available_units' => min($validated['available_units'], $validated['total_units']),
            'daily_price' => $validated['daily_price'],
            'driver_daily_fee' => $validated['driver_daily_fee'],
            'weekly_price' => $validated['weekly_price'],
            'monthly_price' => $validated['monthly_price'],
            'tour_package_price' => $validated['tour_package_price'],
            'requires_driver' => $request->boolean('requires_driver'),
            'delivery_note' => $validated['delivery_note'] ?? null,
            'description' => $validated['description'],
            'features' => $features ?: ['AC Dingin', 'Unit Terawat', 'Servis Berkala'],
            'image_path' => $imagePath,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
        ]);

        return back()->with('success', "Unit armada {$validated['name']} berhasil ditambahkan ke katalog real-time.");
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'segment_tag' => ['required', 'in:semua,wisatawan,instansi,mahasiswa'],
            'total_units' => ['required', 'integer', 'min:1', 'max:50'],
            'available_units' => ['required', 'integer', 'min:0', 'max:50'],
            'daily_price' => ['required', 'integer', 'min:50000'],
            'weekly_price' => ['required', 'integer', 'min:100000'],
            'driver_daily_fee' => ['required', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $vehicle->update([
            'name' => $validated['name'],
            'segment_tag' => $validated['segment_tag'],
            'total_units' => $validated['total_units'],
            'available_units' => min($validated['available_units'], $validated['total_units']),
            'daily_price' => $validated['daily_price'],
            'weekly_price' => $validated['weekly_price'],
            'driver_daily_fee' => $validated['driver_daily_fee'],
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Ketersediaan dan tarif {$vehicle->name} berhasil diperbarui secara real-time.");
    }

    public function destroy(Vehicle $vehicle)
    {
        $name = $vehicle->name;
        $vehicle->delete();

        return back()->with('success', "Unit {$name} telah dihapus dari katalog.");
    }
}
