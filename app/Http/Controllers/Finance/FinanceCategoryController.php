<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceCategoryRequest;
use App\Models\FinanceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

class FinanceCategoryController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', FinanceCategory::class);

        $categories = FinanceCategory::query()
            ->withCount('entries')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('type')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        if ($request->expectsJson() || ! View::exists('finance.categories.index')) {
            return response()->json([
                'categories' => $categories,
            ]);
        }

        return view('finance.categories.index', compact('categories'));
    }

    public function store(FinanceCategoryRequest $request)
    {
        Gate::authorize('create', FinanceCategory::class);

        $category = FinanceCategory::create($request->validated() + [
            'is_system' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kategori keuangan berhasil ditambahkan.',
                'data' => $category,
            ], 201);
        }

        return back()->with('success', 'Kategori keuangan berhasil ditambahkan.');
    }

    public function update(FinanceCategoryRequest $request, FinanceCategory $category)
    {
        Gate::authorize('update', $category);

        $data = $request->validated();

        if ($category->is_system && ($data['type'] !== $category->type || $data['code'] !== $category->code || $data['slug'] !== $category->slug)) {
            throw ValidationException::withMessages([
                'type' => 'Tipe, kode, dan slug kategori sistem tidak dapat diubah.',
            ]);
        }

        if ($data['type'] !== $category->type && $category->entries()->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Tipe kategori tidak dapat diubah karena sudah digunakan pada ledger.',
            ]);
        }

        $category->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kategori keuangan berhasil diperbarui.',
                'data' => $category->fresh(),
            ]);
        }

        return back()->with('success', 'Kategori keuangan berhasil diperbarui.');
    }

    public function toggle(Request $request, FinanceCategory $category)
    {
        Gate::authorize('update', $category);

        if ($category->is_system && $category->is_active) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat dinonaktifkan.',
            ]);
        }

        $category->update(['is_active' => ! $category->is_active]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status kategori diperbarui.',
                'data' => $category->fresh(),
            ]);
        }

        return back()->with('success', 'Status kategori diperbarui.');
    }

    public function destroy(Request $request, FinanceCategory $category)
    {
        Gate::authorize('delete', $category);

        if ($category->is_system) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat dihapus.',
            ]);
        }

        if ($category->entries()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori tidak dapat dihapus karena sudah dipakai pada transaksi ledger.',
            ]);
        }

        $category->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kategori keuangan berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Kategori keuangan berhasil dihapus.');
    }
}
