<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $q = Product::query()->orderBy('name');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%"));
        return $r->boolean('all') ? $q->limit(500)->get() : $q->paginate(20);
    }

    private function rules(?int $id = null): array
    {
        return ['name' => 'required|string|max:190',
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->where('business_id', Tenant::id())->ignore($id)],
            'description' => 'nullable|string|max:2000', 'price' => 'required|integer|min:0', 'stock' => 'nullable|integer|min:0',
            'is_available' => 'nullable|boolean', 'image' => 'nullable|image|max:2048'];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        if ($r->hasFile('image')) $d['image_path'] = $r->file('image')->store('products/'.Tenant::id(), 'public');
        unset($d['image']);
        return response()->json(Product::create($d), 201);
    }

    public function show(int $id) { return Product::findOrFail($id); }

    public function update(Request $r, int $id)
    {
        $p = Product::findOrFail($id);
        $d = $r->validate(array_map(fn ($v) => is_array($v) ? $v : 'sometimes|'.$v, $this->rules($id)));
        if ($r->hasFile('image')) {
            if ($p->image_path) Storage::disk('public')->delete($p->image_path);
            $d['image_path'] = $r->file('image')->store('products/'.Tenant::id(), 'public');
        }
        unset($d['image']);
        $p->update($d);
        return $p;
    }

    public function destroy(int $id)
    {
        $p = Product::findOrFail($id);
        if ($p->image_path) Storage::disk('public')->delete($p->image_path);
        $p->delete();
        return response()->noContent();
    }
}
