<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    // ── 1. Fetch Client List API ──
    public function index()
    {
        $clients = Client::latest()->get()->map(function ($client) {
            $imageUrl = '';
            if ($client->src) {
                // DB-এর 'src' ফিল্ডের পাথকে পূর্ণাঙ্গ URL-এ রূপান্তর করা
                $cleanPath = ltrim($client->src, '/');
                $imageUrl = asset($cleanPath);
            }

            return [
                'id' => $client->id,
                'alt' => $client->alt ?? '',
                'category' => $client->category,
                'src' => $imageUrl,
            ];
        });

        return response()->json($clients);
    }

    // ── 2. Add New Client API ──
    public function store(Request $request)
    {
        $request->validate([
            'alt' => 'required|string',
            'category' => 'required|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:4096',
        ]);

        if ($request->hasFile('image')) {
            // storage/app/public/clientlogos ফোল্ডারে ইমেজ সেভ হবে
            $path = $request->file('image')->store('clientlogos', 'public');

            $client = Client::create([
                'alt' => $request->alt,
                'category' => $request->category,
                'src' => '/storage/' . $path, // ডাটাবেজের 'src' কলামে সেভ করা
            ]);

            return response()->json([
                'message' => 'Client added successfully',
                'data' => [
                    'id' => $client->id,
                    'alt' => $client->alt,
                    'category' => $client->category,
                    'src' => asset(ltrim($client->src, '/')),
                ]
            ], 201);
        }

        return response()->json(['message' => 'Image upload failed'], 400);
    }

    // ── 3. Delete Client API ──
    public function destroy($id)
    {
        $client = Client::findOrFail($id);

        if ($client->src) {
            $relativePath = str_replace('/storage/', '', $client->src);
            Storage::disk('public')->delete($relativePath);
        }

        $client->delete();

        return response()->json(['message' => 'Client deleted successfully']);
    }
}