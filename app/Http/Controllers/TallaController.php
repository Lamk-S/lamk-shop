<?php

namespace App\Http\Controllers;

use App\Enums\TipoTalla;
use App\Http\Requests\StoreTallaRequest;
use App\Http\Requests\UpdateTallaRequest;
use App\Models\Talla;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class TallaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:gestionar_tallas', only: ['index', 'create', 'store', 'edit', 'update', 'destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request)
    {
        $query = Talla::query()
            ->withTrashed()
            ->latest('id');

        $query->when($request->filled('q'), function ($q) use ($request) {
            $search = trim((string) $request->input('q'));
            $q->where(fn($sub) => $sub->where('codigo', 'like', "%{$search}%")->orWhere('nombre', 'like', "%{$search}%"));
        })
        ->when($request->filled('tipo_talla'), fn($q) => $q->where('tipo_talla', $request->tipo_talla))
        ->when($request->filled('estado'), function ($q) use ($request) {
            match ($request->input('estado')) {
                'activa' => $q->where('estado', 1)->whereNull('deleted_at'),
                'inactiva' => $q->where('estado', 0)->whereNull('deleted_at'),
                'eliminada' => $q->onlyTrashed(),
                default => $q,
            };
        });

        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50], true) ? $perPage : 15;

        $tallas = $query->paginate($perPage)->withQueryString();

        return view('talla.index', compact('tallas', 'perPage'));
    }

    public function create()
    {
        $optionsTipoTalla = TipoTalla::opciones();

        return view('talla.create', compact('optionsTipoTalla'));
    }

    public function store(StoreTallaRequest $request)
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data) {
                Talla::create([
                    'codigo' => $data['codigo'],
                    'nombre' => $data['nombre'],
                    'tipo_talla' => $data['tipo_talla'],
                    'orden' => $data['orden'] ?? 0,
                    'estado' => $data['estado'] ?? 1,
                ]);
            });

            return redirect()
                ->route('tallas.index')
                ->with('success', 'Talla registrada correctamente');
        } catch (Exception $e) {
            return back()
                ->withErrors(['error' => 'Error al registrar la talla: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function edit(Talla $talla)
    {
        $optionsTipoTalla = TipoTalla::opciones();

        return view('talla.edit', compact('talla', 'optionsTipoTalla'));
    }

    public function update(UpdateTallaRequest $request, Talla $talla)
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data, $talla) {
                $talla->update([
                    'codigo' => $data['codigo'],
                    'nombre' => $data['nombre'],
                    'tipo_talla' => $data['tipo_talla'],
                    'orden' => $data['orden'] ?? 0,
                    'estado' => $data['estado'] ?? 1,
                ]);
            });

            return redirect()
                ->route('tallas.index')
                ->with('success', 'Talla editada correctamente');
        } catch (Exception $e) {
            return back()
                ->withErrors(['error' => 'Error al editar la talla: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function destroy(Talla $talla)
    {
        try {
            $talla->delete();
            return back()->with('success', 'Talla eliminada correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error al eliminar la talla.');
        }
    }

    public function restore(Talla $talla)
    {
        try {
            $talla->restore();
            return back()->with('success', 'Talla restaurada correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error al restaurar la talla.');
        }
    }

    public function forceDelete(Talla $talla)
    {
        try {
            $talla->forceDelete();
            return back()->with('success', 'Talla eliminada permanentemente.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar: ' . $e->getMessage());
        }
    }
}