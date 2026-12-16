<?php

namespace App\Http\Controllers;

use App\Models\Bom;
use Illuminate\View\View;

class BomController extends Controller
{
    public function index(): View
    {
        return view('bom.index', [
            'boms' => Bom::with(['item', 'items'])->orderBy('id')->paginate(25),
        ]);
    }

    public function show(Bom $bom): View
    {
        $bom->load(['item', 'bomItems.partItem']);

        return view('bom.show', [
            'bom' => $bom,
        ]);
    }
}
