<?php

namespace App\Http\Controllers\App\Profile;

use App\Http\Controllers\Controller;
use App\Models\UserProfileModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $profile = UserProfileModel::where('user_id', $user->id)->first();

        $isDosen = in_array(
            'dosen',
            array_map('strtolower', explode(',', $profile->role ?? ''))
        );

        return Inertia::render('app/profile/index', [
            'user' => $user,
            'profile' => $profile,
            'isDosen' => $isDosen,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // ✅ FIX: simpan ke variabel $profile
        $profile = UserProfileModel::where('user_id', $user->id)->first();

        $isDosen = in_array(
            'dosen',
            array_map('strtolower', explode(',', $profile->role ?? ''))
        );

        $rules = [
            'nama' => 'required|string|max:255',
            'prodi' => 'nullable|string|max:255',
            'nidn' => 'nullable|string|max:50',
            'no_hp' => 'nullable|string|max:30',
            'gelar' => 'nullable|string|max:50',
        ];

        if ($isDosen) {
            $rules['scopus_id'] = 'nullable|string|max:50';
            $rules['sinta_id'] = 'nullable|string|max:50';
        }

        $validated = $request->validate($rules);

        $data = collect($validated)->only([
            'nama',
            'prodi',
            'nidn',
            'no_hp',
            'gelar',
            'scopus_id',
            'sinta_id',
        ])->toArray();

        UserProfileModel::updateOrCreate(
            ['user_id' => $user->id],
            $data
        );

        return back()->with('success', 'Profil berhasil diperbarui!');
    }
}
