<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMovimientoTesoreriaRequest;
use App\Models\MovimientoTesoreria;
use App\Models\Tesoreria;
use App\Services\TesoreriaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use RuntimeException;

class TesoreriaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:gestionar_tesoreria', only: ['index', 'store']),
        ];
    }

    public function store(StoreMovimientoTesoreriaRequest $request, TesoreriaService $tesoreriaService)
    {
        try {
            $tesoreriaService->registrarMovimientoManual($request->validated(), $request->user());
        } catch (DomainException $e) {
            // Envío repetido: se vuelve sin los datos para que no pueda registrarse otra vez.
            return redirect()->route('tesorerias.index')->with('error', $e->getMessage());
        } catch (QueryException $e) {
            // QueryException hereda de RuntimeException: su mensaje no debe llegar a la pantalla.
            throw $e;
        } catch (RuntimeException $e) {
            return back()->withInput($request->except('token'))->with('error', $e->getMessage());
        }

        return redirect()
            ->route('tesorerias.index')
            ->with('success', 'Movimiento de tesorería registrado.');
    }

    public function index(Request $request)
    {
        $tesorerias = Tesoreria::withTrashed()
            ->orderBy('tipo_cuenta')
            ->orderBy('nombre')
            ->get();

        if ($tesorerias->isEmpty()) {
            return redirect()
                ->route('panel')
                ->with('warning', 'No existe ninguna tesorería registrada.');
        }

        $tesoreriaEfectivo = $tesorerias->firstWhere('tipo_cuenta', 'EFECTIVO');
        $tesoreriaBanco = $tesorerias->firstWhere('tipo_cuenta', 'BANCO');

        $query = MovimientoTesoreria::with([
                'tesoreria',
                'user:id,name',
                'venta:id,serie,correlativo',
                'compra:id,correlativo',
                'sesionCaja.caja:id,nombre',
            ])
            ->latest('id');

        $query->when($request->filled('tesoreria_id'), fn($q) => $q->where('tesoreria_id', $request->tesoreria_id))
              ->when($request->filled('tipo'), fn($q) => $q->where('tipo', $request->tipo))
              ->when($request->filled('medio'), fn($q) => $q->where('medio', $request->medio))
              ->when($request->filled('origen'), fn($q) => $q->where('origen', $request->origen));

        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [5, 10, 15, 25, 50], true) ? $perPage : 15;

        $movimientos = $query->paginate($perPage)->withQueryString();

        return view('tesoreria.index', compact(
            'tesorerias',
            'tesoreriaEfectivo',
            'tesoreriaBanco',
            'movimientos',
            'perPage'
        ));
    }
}