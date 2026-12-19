<?php

namespace App\Http\Controllers;

use App\Models\Design;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DesignController extends Controller
{
    /**
     * Display a listing of designs.
     */
    public function index(Request $request)
    {
        $query = Design::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('gender', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
              ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->gender));

        $categories = Design::query()->select('category')->distinct()->orderBy('category')->pluck('category');
        $genders = Design::query()->select('gender')->distinct()->orderBy('gender')->pluck('gender');
        $designs = $query->latest()->paginate(12)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('designs._results', compact('designs', 'categories', 'genders'));
        }

        return view('designs.index', compact('designs', 'categories', 'genders'));
    }

    /**
     * Show the form for creating a new design.
     */
    public function create()
    {
        return view('designs.create');
    }

    /**
     * Store a newly created design in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('designs', 'name')
                    ->where(fn ($q) => $q->where('tenant_id', auth()->user()->tenant_id))],
            'category' => 'required|string',
            'gender' => 'required|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = [
            'branch_id' => \App\Services\BranchContext::active()?->id,
            'name' => $request->name,
            'slug' => $this->uniqueSlug($request->name),
            'description' => $request->description,
            'category' => $request->category,
            'gender' => $request->gender,
            'price' => $request->price,
            'is_active' => $request->has('is_active'),
            'display_order' => $request->display_order ?? 0,
        ];

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            // Generated name from the validated MIME type — client filenames
            // can carry path tricks or executable extensions.
            $filename = 'design_' . time() . '_' . \Illuminate\Support\Str::random(6) . '.' . $image->extension();
            $image->move(public_path('uploads/designs'), $filename);
            $data['image'] = $filename;
        }

        Design::create($data);

        return redirect()->route('designs.index')
            ->with('success', 'Design created successfully!');
    }

    /** Slugs are unique per tenant; collisions get a numeric suffix instead of a 500. */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'design';
        $slug = $base;
        $i = 2;
        while (Design::withoutGlobalScopes()
            ->where('slug', $slug)
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /**
     * Display the specified design.
     */
    public function show(Design $design)
    {
        return view('designs.show', compact('design'));
    }

    /**
     * Show the form for editing the specified design.
     */
    public function edit(Design $design)
    {
        return view('designs.edit', compact('design'));
    }

    /**
     * Update the specified design in storage.
     */
    public function update(Request $request, Design $design)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255',
                \Illuminate\Validation\Rule::unique('designs', 'name')
                    ->where(fn ($q) => $q->where('tenant_id', auth()->user()->tenant_id))],
            'category' => 'required|string',
            'gender' => 'required|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = [
            'branch_id' => \App\Services\BranchContext::active()?->id,
            'name' => $request->name,
            'slug' => $this->uniqueSlug($request->name),
            'description' => $request->description,
            'category' => $request->category,
            'gender' => $request->gender,
            'price' => $request->price,
            'is_active' => $request->has('is_active'),
            'display_order' => $request->display_order ?? 0,
        ];

        if ($request->hasFile('image')) {
            // Delete old image
            if ($design->image && file_exists(public_path('uploads/designs/' . $design->image))) {
                unlink(public_path('uploads/designs/' . $design->image));
            }
            
            $image = $request->file('image');
            $filename = 'design_' . time() . '_' . \Illuminate\Support\Str::random(6) . '.' . $image->extension();
            $image->move(public_path('uploads/designs'), $filename);
            $data['image'] = $filename;
        }

        $design->update($data);

        return redirect()->route('designs.index')
            ->with('success', 'Design updated successfully!');
    }

    /**
     * Remove the specified design from storage.
     */
    public function destroy(Design $design)
    {
        if ($design->orderItems()->count() > 0) {
            return redirect()->route('designs.index')
                ->with('error', 'Cannot delete design with existing orders!');
        }

        if ($design->image && file_exists(public_path('uploads/designs/' . $design->image))) {
            unlink(public_path('uploads/designs/' . $design->image));
        }

        $design->delete();

        return redirect()->route('designs.index')
            ->with('success', 'Design deleted successfully!');
    }
}