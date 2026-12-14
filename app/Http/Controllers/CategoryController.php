<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\History;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    private function authorizeParent(User $user): void
    {
        if ($user->role !== 'parent') {
            abort(403, 'Hanya akun Parent yang dapat menambah, mengubah, atau menghapus kategori.');
        }
    }

    public function index(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        $query = Category::accessibleBy($user);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('type') && in_array($request->type, ['income', 'expense'])) {
            $query->where('type', $request->type);
        }

        $categories = $query->orderBy('type')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('category.index', compact('categories', 'user'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);
        return view('category.add');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['income', 'expense'])],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $category = Category::create([
                'user_id' => $user->id,
                'name'    => trim($validated['name']),
                'type'    => $validated['type'],
            ]);

            $catCode   = '#CAT-' . str_pad($category->id, 4, '0', STR_PAD_LEFT);
            $typeLabel = $category->type === 'income' ? 'Income' : 'Outcome';

            History::record(
                'created',
                'Category',
                "Menambahkan kategori {$typeLabel} baru {$catCode}: \"{$category->name}\"",
                $category->id,
                $user
            );
        });

        return redirect()->route('categories.index')
            ->with('status', 'Kategori baru berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $category = Category::accessibleBy($user)
            ->findOrFail($id);

        return view('category.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $category = Category::accessibleBy($user)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['income', 'expense'])],
        ]);

        DB::transaction(function () use ($user, $category, $validated) {
            $oldName = $category->name;
            $oldType = $category->type;

            $category->update([
                'name' => trim($validated['name']),
                'type' => $validated['type'],
            ]);

            $catCode   = '#CAT-' . str_pad($category->id, 4, '0', STR_PAD_LEFT);
            $newLabel  = $category->type === 'income' ? 'Income' : 'Outcome';
            $oldLabel  = $oldType === 'income' ? 'Income' : 'Outcome';

            $detail = $oldName !== $category->name
                ? "dari \"{$oldName}\" menjadi \"{$category->name}\""
                : "\"{$category->name}\"";

            $typeDetail = $oldType !== $category->type
                ? " (tipe diubah dari {$oldLabel} ke {$newLabel})"
                : " ({$newLabel})";

            History::record(
                'updated',
                'Category',
                "Memperbarui kategori {$catCode} {$detail}{$typeDetail}",
                $category->id,
                $user
            );
        });

        return redirect()->route('categories.index')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail(Auth::id());
        $this->authorizeParent($user);

        $category = Category::accessibleBy($user)->findOrFail($id);

        try {
            DB::transaction(function () use ($user, $category) {
                $categoryId   = $category->id;
                $categoryName = $category->name;
                $catCode      = '#CAT-' . str_pad($categoryId, 4, '0', STR_PAD_LEFT);
                $typeLabel    = $category->type === 'income' ? 'Income' : 'Outcome';

                $category->delete();

                History::record(
                    'deleted',
                    'Category',
                    "Menghapus kategori {$typeLabel} {$catCode}: \"{$categoryName}\"",
                    $categoryId,
                    $user
                );
            });
        } catch (\Throwable $e) {
            return redirect()->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan pada data transaksi atau target bulanan.');
        }

        return redirect()->route('categories.index')
            ->with('status', 'Kategori berhasil dihapus.');
    }
}
