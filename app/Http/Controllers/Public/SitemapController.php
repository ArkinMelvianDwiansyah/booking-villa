<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Villa;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $villas = Villa::query()
            ->aktif()
            ->select(['slug', 'updated_at'])
            ->orderBy('urutan')
            ->get();

        $xml = view('public.sitemap', ['villas' => $villas])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
