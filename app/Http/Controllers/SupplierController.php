<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('pemasok.index', ['suppliers' => Supplier::withCount('purchases')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('pemasok.form', ['supplier' => new Supplier()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validated($request));

        return redirect()->route('pemasok.index')->with('ok', 'Pemasok tersimpan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('pemasok.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        return redirect()->route('pemasok.index')->with('ok', 'Pemasok tersimpan.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->withErrors(['name' => "{$supplier->name} sudah punya riwayat pembelian, jadi tidak bisa dihapus."]);
        }
        $supplier->delete();

        return back()->with('ok', 'Pemasok dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
