<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'q.max' => 'Kata kunci pencarian kategori maksimal 100 karakter.',
        ]);

        $search = trim((string) ($validated['q'] ?? ''));

        $query = Category::withCount([
            'products',
            'products as total_products_count' => fn ($q) => $q->withTrashed(),
        ])->orderBy('name');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($sub) use ($escaped) {
                $sub->where('name', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        $categories = $query->get();

        return view('admin.categories.index', compact('categories', 'search'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori ini sudah terdaftar.',
            'description.max' => 'Keterangan kategori maksimal 255 karakter.',
        ]);

        Category::create([
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Kategori {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori ini sudah terdaftar.',
            'description.max' => 'Keterangan kategori maksimal 255 karakter.',
        ]);

        $slug = $validated['name'] !== $category->name
            ? $this->generateUniqueSlug($validated['name'], $category->id)
            : $category->slug;

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category)
    {
        $deletedName = DB::transaction(function () use ($category) {
            $locked = Category::where('id', $category->id)->lockForUpdate()->first();
            if (!$locked) {
                return null;
            }

            if ($locked->products()->withTrashed()->exists()) {
                return false;
            }

            $name = $locked->name;
            $locked->delete();
            return $name;
        });

        if ($deletedName === false) {
            return back()->with('error', "Kategori {$category->name} tidak dapat dihapus karena masih memiliki produk (aktif maupun diarsipkan).");
        }

        if ($deletedName === null) {
            return back()->with('error', 'Kategori tidak ditemukan.');
        }

        return back()->with('success', "Kategori {$deletedName} berhasil dihapus.");
    }

    /**
     * Generate a unique URL slug for a category name.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 2;

        while (Category::where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
