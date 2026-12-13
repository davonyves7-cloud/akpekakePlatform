<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $r)
    {
        $q = Customer::query()->withCount('orders')->latest('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        return $q->paginate(20);
    }

    public function show(int $id) { return Customer::with(['orders' => fn ($q) => $q->latest('id')->limit(50)])->findOrFail($id); }

    private function rules(): array
    {
        return ['name' => 'required|string|max:120', 'phone' => 'required|string|max:32', 'address' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:120', 'landmark' => 'nullable|string|max:190', 'notes' => 'nullable|string|max:2000'];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $d['phone'] = Phone::normalize($d['phone']);
        if (Customer::where('phone', $d['phone'])->exists()) return response()->json(['message' => 'Un client avec ce numéro existe déjà.'], 422);
        return response()->json(Customer::create($d), 201);
    }

    public function update(Request $r, int $id)
    {
        $c = Customer::findOrFail($id);
        $d = $r->validate(array_map(fn ($v) => 'sometimes|'.$v, $this->rules()));
        if (isset($d['phone'])) $d['phone'] = Phone::normalize($d['phone']);
        $c->update($d);
        return $c;
    }

    public function destroy(int $id)
    {
        Customer::findOrFail($id)->delete();
        return response()->noContent();
    }
}
