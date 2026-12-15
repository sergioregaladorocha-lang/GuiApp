<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\Viaje;
use App\Services\Notificador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GastoController extends Controller
{
    private function esMiembro(Viaje $viaje, int $userId): bool
    {
        return $viaje->miembros()->whereKey($userId)->exists();
    }

    // 1234 -> "12,34 €"
    private function euros(int $centimos): string
    {
        return number_format($centimos / 100, 2, ',', '.') . ' €';
    }

    // Reparte un importe a partes iguales; los céntimos que sobran van a los primeros
    // Ejemplo: 1000 entre 3 -> [334, 333, 333]
    private function repartir(int $total, int $personas): array
    {
        $base = intdiv($total, $personas);
        $resto = $total % $personas;
        $partes = [];
        for ($i = 0; $i < $personas; $i++) {
            $partes[] = $base + ($i < $resto ? 1 : 0);
        }

        return $partes;
    }

    // Pantalla de gastos del viaje
    public function index(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $miembros = $viaje->miembros()->orderBy('name')->get(['users.id', 'users.name']);
        $nombres = $miembros->pluck('name', 'id');

        $gastos = Gasto::where('viaje_id', $viaje->id)
            ->with(['participantes:id,name'])
            ->latest('id')
            ->get();

        // Saldo de cada miembro = lo que ha pagado - lo que le toca
        $saldos = $miembros->mapWithKeys(fn ($m) => [$m->id => 0])->all();
        foreach ($gastos as $g) {
            $saldos[$g->pagado_por] = ($saldos[$g->pagado_por] ?? 0) + $g->importe_centimos;
            foreach ($g->participantes as $p) {
                $saldos[$p->id] = ($saldos[$p->id] ?? 0) - $p->pivot->parte_centimos;
            }
        }

        // Pagos mínimos para quedar en paz: el que más debe paga al que más le deben, y así sucesivamente
        $acreedores = [];
        $deudores = [];
        foreach ($saldos as $id => $saldo) {
            if ($saldo > 0) $acreedores[] = ['id' => $id, 'cantidad' => $saldo];
            if ($saldo < 0) $deudores[] = ['id' => $id, 'cantidad' => -$saldo];
        }
        usort($acreedores, fn ($a, $b) => $b['cantidad'] <=> $a['cantidad']);
        usort($deudores, fn ($a, $b) => $b['cantidad'] <=> $a['cantidad']);

        $pagosPendientes = [];
        $i = $j = 0;
        while ($i < count($deudores) && $j < count($acreedores)) {
            $cantidad = min($deudores[$i]['cantidad'], $acreedores[$j]['cantidad']);
            $pagosPendientes[] = [
                'de_id' => $deudores[$i]['id'],
                'de' => $nombres[$deudores[$i]['id']] ?? '¿?',
                'a_id' => $acreedores[$j]['id'],
                'a' => $nombres[$acreedores[$j]['id']] ?? '¿?',
                'centimos' => $cantidad,
            ];
            $deudores[$i]['cantidad'] -= $cantidad;
            $acreedores[$j]['cantidad'] -= $cantidad;
            if ($deudores[$i]['cantidad'] === 0) $i++;
            if ($acreedores[$j]['cantidad'] === 0) $j++;
        }

        return Inertia::render('viajes/Gastos', [
            'viaje' => ['id' => $viaje->id, 'titulo' => $viaje->titulo],
            'yo' => $user->id,
            'miembros' => $miembros->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values(),
            'mi_saldo' => $saldos[$user->id] ?? 0,
            'total_gastado' => $gastos->where('tipo', 'gasto')->sum('importe_centimos'),
            'pagos_pendientes' => $pagosPendientes,
            'gastos' => $gastos->map(fn (Gasto $g) => [
                'id' => $g->id,
                'tipo' => $g->tipo,
                'concepto' => $g->concepto,
                'centimos' => $g->importe_centimos,
                'pagado_por' => $nombres[$g->pagado_por] ?? '¿?',
                'yo_pague' => $g->pagado_por === $user->id,
                'entre' => $g->participantes->count(),
                'para' => $g->participantes->first()?->name,
                'mi_parte' => $g->participantes->firstWhere('id', $user->id)?->pivot->parte_centimos ?? 0,
                'fecha' => $g->created_at->format('d/m/Y'),
                'puedo_borrar' => $g->creado_por === $user->id || $viaje->creador_id === $user->id,
            ]),
        ]);
    }

    // Añadir un gasto
    public function store(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $datos = $request->validate([
            'concepto' => ['required', 'string', 'max:150'],
            'importe_centimos' => ['required', 'integer', 'min:1', 'max:100000000'],
            'pagado_por' => ['required', 'integer'],
            'entre' => ['required', 'array', 'min:1'],
            'entre.*' => ['integer'],
        ], [
            'importe_centimos.min' => 'Escribe un importe mayor que 0.',
            'entre.required' => 'Elige al menos una persona.',
            'entre.min' => 'Elige al menos una persona.',
        ]);

        // Solo miembros del viaje (para quien paga y para el reparto)
        $miembros = $viaje->miembros()->pluck('users.id');
        abort_unless($miembros->contains($datos['pagado_por']), 422);
        $entre = collect($datos['entre'])->unique()->filter(fn ($id) => $miembros->contains($id))->values();
        abort_if($entre->isEmpty(), 422);

        $partes = $this->repartir($datos['importe_centimos'], $entre->count());

        $gasto = DB::transaction(function () use ($viaje, $user, $datos, $entre, $partes) {
            $gasto = Gasto::create([
                'viaje_id' => $viaje->id,
                'creado_por' => $user->id,
                'pagado_por' => $datos['pagado_por'],
                'concepto' => $datos['concepto'],
                'importe_centimos' => $datos['importe_centimos'],
                'tipo' => 'gasto',
            ]);
            foreach ($entre as $i => $id) {
                $gasto->participantes()->attach($id, ['parte_centimos' => $partes[$i], 'viaje_id' => $viaje->id]);
            }

            return $gasto;
        });

        // Avisar a cada participante (menos a quien lo añade) de lo que le toca
        foreach ($entre as $i => $id) {
            if ($id === $user->id) continue;
            app(Notificador::class)->enviarAUsuarios(
                [$id],
                $viaje->titulo,
                "{$user->name} ha añadido «{$gasto->concepto}» (" . $this->euros($gasto->importe_centimos) . '). Te tocan ' . $this->euros($partes[$i]) . '.',
                "/viajes/{$viaje->id}/gastos"
            );
        }

        return back();
    }

    // Marcar que he pagado a alguien (salda la deuda)
    public function pagar(Request $request, Viaje $viaje)
    {
        $user = $request->user();
        abort_unless($this->esMiembro($viaje, $user->id), 403);

        $datos = $request->validate([
            'a' => ['required', 'integer'],
            'centimos' => ['required', 'integer', 'min:1', 'max:100000000'],
        ]);
        abort_unless($this->esMiembro($viaje, $datos['a']), 422);
        abort_if($datos['a'] === $user->id, 422);

        $acreedor = $viaje->miembros()->whereKey($datos['a'])->first();

        DB::transaction(function () use ($viaje, $user, $datos, $acreedor) {
            // Un pago es como un "gasto" que pago yo y que le corresponde entero a quien recibe
            $pago = Gasto::create([
                'viaje_id' => $viaje->id,
                'creado_por' => $user->id,
                'pagado_por' => $user->id,
                'concepto' => "Pago a {$acreedor->name}",
                'importe_centimos' => $datos['centimos'],
                'tipo' => 'pago',
            ]);
            $pago->participantes()->attach($datos['a'], ['parte_centimos' => $datos['centimos'], 'viaje_id' => $viaje->id]);
        });

        app(Notificador::class)->enviarAUsuarios(
            [$datos['a']],
            $viaje->titulo,
            "{$user->name} te ha pagado " . $this->euros($datos['centimos']) . '.',
            "/viajes/{$viaje->id}/gastos"
        );

        return back();
    }

    // Borrar un gasto o un pago
    public function eliminar(Request $request, Gasto $gasto)
    {
        $user = $request->user();
        abort_unless($gasto->creado_por === $user->id || $gasto->viaje->creador_id === $user->id, 403);

        $gasto->delete();

        return back();
    }
}
