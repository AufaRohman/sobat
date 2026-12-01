<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $supplier = Supplier::withCount('penerimaan')->orderBy('nama_supplier')->get();

        return view('master.supplier.index', compact('supplier'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['nama_supplier' => ['required', 'string', 'max:150', 'unique:supplier,nama_supplier']], [], ['nama_supplier' => 'nama supplier']);
        Supplier::create($data);

        return back()->with('sukses', "Supplier {$data['nama_supplier']} ditambahkan.");
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate(['nama_supplier' => ['required', 'string', 'max:150', "unique:supplier,nama_supplier,{$supplier->id_supplier},id_supplier"]], [], ['nama_supplier' => 'nama supplier']);
        $supplier->update($data);

        return back()->with('sukses', 'Nama supplier diperbarui.');
    }
}
