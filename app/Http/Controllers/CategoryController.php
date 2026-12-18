<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('kategori.index', ['categories' => Category::withCount('products')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:categories,name']]);
        Category::create($data);

        return back()->with('ok', 'Kategori tersimpan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category->id)]]);
        $category->update($data);

        return back()->with('ok', 'Kategori tersimpan.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['name' => "Kategori {$category->name} masih dipakai barang. Pindahkan barangnya dulu."]);
        }
        $category->delete();

        return back()->with('ok', 'Kategori dihapus.');
    }
}
