<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmenityController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger)
    {
    }

    public function index(): View
    {
        return view('admin.amenities.index', [
            'amenities' => Amenity::query()->orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'ikon' => ['required', 'string', 'max:80'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $amenity = Amenity::query()->create([
            'nama' => trim($data['nama']),
            'ikon' => trim($data['ikon']),
            'urutan' => (int) ($data['urutan'] ?? 0),
        ]);

        $this->logger->log(
            aksi: 'create_amenity',
            entitas: 'amenity',
            entitasId: $amenity->id,
            after: ['nama' => $amenity->nama, 'ikon' => $amenity->ikon],
            actor: $request->user(),
        );

        return back()->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function update(Request $request, Amenity $amenity): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'ikon' => ['required', 'string', 'max:80'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $before = ['nama' => $amenity->nama, 'ikon' => $amenity->ikon];

        $amenity->update([
            'nama' => trim($data['nama']),
            'ikon' => trim($data['ikon']),
            'urutan' => (int) ($data['urutan'] ?? 0),
        ]);

        $this->logger->log(
            aksi: 'update_amenity',
            entitas: 'amenity',
            entitasId: $amenity->id,
            before: $before,
            after: ['nama' => $amenity->nama, 'ikon' => $amenity->ikon],
            actor: $request->user(),
        );

        return back()->with('success', 'Fasilitas diperbarui.');
    }

    public function destroy(Request $request, Amenity $amenity): RedirectResponse
    {
        $before = ['nama' => $amenity->nama, 'ikon' => $amenity->ikon];
        $id = $amenity->id;
        $amenity->delete();

        $this->logger->log(
            aksi: 'delete_amenity',
            entitas: 'amenity',
            entitasId: $id,
            before: $before,
            actor: $request->user(),
        );

        return back()->with('success', 'Fasilitas dihapus.');
    }
}
