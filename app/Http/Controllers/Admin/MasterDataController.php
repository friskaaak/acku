<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\Technician;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.master.index', [
            'tab' => $request->query('tab', 'layanan'),
            'services' => Service::orderBy('sort_order')->orderBy('id')->get(),
            'areas' => ServiceArea::orderBy('name')->get(),
            'technicians' => Technician::orderBy('name')->get(),
        ]);
    }

    // ---------- LAYANAN ----------
    public function storeService(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'base_price' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $slugBase = Str::slug($data['name']) ?: 'layanan';
        $slug = $slugBase;
        $n = 2;
        while (Service::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $n++;
        }

        Service::create([
            'slug' => $slug,
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'base_price' => $this->parsePrice($data['base_price'] ?? null),
            'sort_order' => $data['sort_order'] ?? (Service::max('sort_order') + 1),
            'is_active' => true,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'layanan'])
            ->with('success', 'Layanan baru berhasil ditambahkan.');
    }

    public function updateService(Request $request, Service $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'base_price' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $service->update([
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'base_price' => $this->parsePrice($data['base_price'] ?? null),
            'sort_order' => $data['sort_order'] ?? $service->sort_order,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'layanan'])
            ->with('success', 'Data layanan ' . $service->name . ' diperbarui.');
    }

    public function toggleService(Service $service)
    {
        $service->forceFill(['is_active' => ! $service->is_active])->save();

        return redirect()->route('admin.master.index', ['tab' => 'layanan'])
            ->with('success', 'Status layanan ' . $service->name . ' diubah.');
    }

    // ---------- AREA LAYANAN ----------
    public function storeArea(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:service_areas,name'],
        ], [
            'name.unique' => 'Area dengan nama tersebut sudah ada.',
        ]);

        ServiceArea::create([
            'name' => trim($data['name']),
            'is_active' => true,
            'is_sample' => false,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'area'])
            ->with('success', 'Area layanan berhasil ditambahkan.');
    }

    public function updateArea(Request $request, ServiceArea $area)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_areas', 'name')->ignore($area->id)],
        ], [
            'name.unique' => 'Area dengan nama tersebut sudah ada.',
        ]);

        $area->update([
            'name' => trim($data['name']),
            'is_sample' => false,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'area'])
            ->with('success', 'Area layanan diperbarui.');
    }

    public function toggleArea(ServiceArea $area)
    {
        $area->forceFill(['is_active' => ! $area->is_active])->save();

        return redirect()->route('admin.master.index', ['tab' => 'area'])
            ->with('success', 'Status area ' . $area->name . ' diubah.');
    }

    // ---------- TEKNISI ----------
    public function storeTechnician(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (WhatsApp::normalize($value) === null) {
                    $fail('Nomor WhatsApp teknisi tidak valid. Contoh: 081234567890.');
                }
            }],
            'show_phone' => ['nullable', 'boolean'],
        ]);

        Technician::create([
            'name' => trim($data['name']),
            'phone' => WhatsApp::normalize($data['phone']),
            'show_phone' => (bool) ($data['show_phone'] ?? false),
            'is_active' => true,
            'is_sample' => false,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'teknisi'])
            ->with('success', 'Teknisi baru berhasil ditambahkan.');
    }

    public function updateTechnician(Request $request, Technician $technician)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (WhatsApp::normalize($value) === null) {
                    $fail('Nomor WhatsApp teknisi tidak valid. Contoh: 081234567890.');
                }
            }],
            'show_phone' => ['nullable', 'boolean'],
        ]);

        $technician->update([
            'name' => trim($data['name']),
            'phone' => WhatsApp::normalize($data['phone']),
            'show_phone' => (bool) ($data['show_phone'] ?? false),
            'is_sample' => false,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'teknisi'])
            ->with('success', 'Data teknisi ' . $technician->name . ' diperbarui.');
    }

    public function toggleTechnician(Technician $technician)
    {
        $technician->forceFill(['is_active' => ! $technician->is_active])->save();

        return redirect()->route('admin.master.index', ['tab' => 'teknisi'])
            ->with('success', 'Status teknisi ' . $technician->name . ' diubah.');
    }

    private function parsePrice(?string $raw): ?int
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }
        $digits = str_replace(['.', ','], '', $clean);

        return ctype_digit($digits) ? (int) $digits : null;
    }
}