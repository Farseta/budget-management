<?php

namespace App\Http\Controllers;

use App\Models\History;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = History::with('user')
            ->accessibleBy($user);

        // 1. Pencarian global (#LOG-XXXX, nama pelaku, atau deskripsi aktivitas)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $numericId = preg_replace('/^#?LOG-0*/i', '', $search);

            $query->where(function ($q) use ($search, $numericId) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                if (ctype_digit($numericId) && (int) $numericId > 0) {
                    $q->orWhere('id', (int) $numericId);
                }
            });
        }

        // 2. Filter jenis aksi (created / updated / deleted)
        if ($request->filled('action') && in_array($request->action, ['created', 'updated', 'deleted'], true)) {
            $query->where('action', $request->action);
        }

        // 3. Filter modul
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        // 4. Filter tanggal kejadian
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $histories = $query->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('history.index', compact('histories', 'user'));
    }
}
