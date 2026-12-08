<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\CierreCaja;
use App\Models\User;
use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CierreCajaController extends Controller
{
    /**
     * Listado de cierres de caja con filtros por fecha y usuario (RF-022).
     * El vendedor ve solo sus cierres; el administrador ve todos.
     */
    public function index(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $userId = $request->input('user_id');
        $esAdmin = Auth::user()->esAdmin();

        // El vendedor no puede filtrar por otro usuario
        if (!$esAdmin) {
            $userId = Auth::id();
        }

        $cierres = CierreCaja::with('user')
            ->when($desde, function ($query) use ($desde) {
                $query->whereDate('fecha_cierre', '>=', $desde);
            })
            ->when($hasta, function ($query) use ($hasta) {
                $query->whereDate('fecha_cierre', '<=', $hasta);
            })
            ->when($userId, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->orderBy('fecha_cierre', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Para el filtro: usuarios que pueden vender
        $vendedores = User::whereIn('rol', [User::ROL_ADMIN, User::ROL_VENDEDOR])
            ->orderBy('name')
            ->get(['id', 'name']);

        // Ventas del usuario conectado que aun no tienen cierre
        $pendientes = Venta::pendientesDeCierre(Auth::id())->count();

        return view('cierres.index', compact('cierres', 'vendedores', 'desde', 'hasta', 'userId', 'esAdmin', 'pendientes'));
    }

    /**
     * Pantalla "Cerrar caja": totales por medio de pago de las ventas pagadas del usuario sin cierre.
     */
    public function create()
    {
        $ventas = Venta::pendientesDeCierre(Auth::id())->get();

        $totales = $this->calcularTotales($ventas);
        $mediosPago = Venta::MEDIOS_PAGO;

        return view('cierres.create', compact('totales', 'mediosPago'));
    }

    /**
     * Guarda el cierre. En una transaccion: vuelve a calcular los totales con las ventas bloqueadas,
     * crea el cierre, asigna el cierre a esas ventas y registra la bitacora.
     */
    public function store(Request $request)
    {
        $request->validate([
            'efectivo_contado' => 'required|integer|min:0|max:99999999',
            'observacion' => 'nullable|string|max:255',
        ], [], [
            'efectivo_contado' => 'efectivo contado',
            'observacion' => 'observación',
        ]);

        $contado = (int) $request->efectivo_contado;
        $observacion = trim((string) $request->observacion);

        $cierre = DB::transaction(function () use ($contado, $observacion) {
            // Se bloquean las ventas para que no entren en dos cierres ni se anulen a medio cierre
            $ventas = Venta::pendientesDeCierre(Auth::id())
                ->lockForUpdate()
                ->get();

            if ($ventas->isEmpty()) {
                return null;
            }

            $totales = $this->calcularTotales($ventas);
            $diferencia = $contado - $totales['total_efectivo'];

            if ($diferencia != 0 && $observacion == '') {
                throw ValidationException::withMessages([
                    'observacion' => 'La observación es obligatoria cuando hay diferencia entre el efectivo contado y el esperado.',
                ]);
            }

            $cierre = CierreCaja::create(array_merge($totales, [
                'user_id' => Auth::id(),
                'fecha_cierre' => now(),
                'efectivo_contado' => $contado,
                'diferencia' => $diferencia,
                'observacion' => $observacion ?: null,
            ]));

            Venta::whereIn('id', $ventas->pluck('id'))
                ->update(['cierre_caja_id' => $cierre->id]);

            Bitacora::registrar('cierre_caja', 'Cierre N° ' . $cierre->id . ' con ' . $cierre->cantidad_ventas . ' ventas por $'
                . number_format($cierre->total_general, 0, ',', '.') . '. Efectivo esperado $'
                . number_format($cierre->total_efectivo, 0, ',', '.') . ', contado $'
                . number_format($contado, 0, ',', '.') . ', diferencia $'
                . number_format($diferencia, 0, ',', '.')
                . ($cierre->observacion ? '. Observación: ' . $cierre->observacion : ''));

            return $cierre;
        });

        if (!$cierre) {
            return redirect()->route('cierres.create')
                ->with('error', 'No hay ventas pendientes de cierre.');
        }

        return redirect()->route('cierres.show', $cierre)
            ->with('success', 'Caja cerrada. Cierre N° ' . $cierre->id . ' con ' . $cierre->cantidad_ventas . ' ventas.');
    }

    /**
     * Detalle del cierre con sus ventas. Las anuladas despues del cierre se marcan, sin cambiar los totales.
     */
    public function show(CierreCaja $cierre)
    {
        $this->verificarAcceso($cierre);

        $cierre->load('user', 'ventas.cliente');
        $mediosPago = Venta::MEDIOS_PAGO;

        return view('cierres.show', compact('cierre', 'mediosPago'));
    }

    /**
     * Cierre de caja en PDF para imprimir.
     */
    public function pdf(CierreCaja $cierre)
    {
        $this->verificarAcceso($cierre);

        $cierre->load('user', 'ventas');
        $mediosPago = Venta::MEDIOS_PAGO;

        $pdf = Pdf::loadView('cierres.pdf', compact('cierre', 'mediosPago'));

        return $pdf->stream('cierre-caja-' . $cierre->id . '.pdf');
    }

    /**
     * Cantidad de ventas y total por cada medio de pago de Venta::MEDIOS_PAGO.
     * Cada medio se guarda en la columna total_{medio} de cierres_caja.
     */
    private function calcularTotales($ventas)
    {
        $totales = ['cantidad_ventas' => $ventas->count()];

        foreach (Venta::MEDIOS_PAGO as $medio => $nombre) {
            $totales['total_' . $medio] = (int) $ventas->where('medio_pago', $medio)->sum('total');
        }

        $totales['total_general'] = (int) $ventas->sum('total');

        return $totales;
    }

    /**
     * El vendedor solo puede ver sus propios cierres.
     */
    private function verificarAcceso(CierreCaja $cierre)
    {
        if (!Auth::user()->esAdmin() && $cierre->user_id != Auth::id()) {
            abort(403, 'No tiene permiso para ver este cierre.');
        }
    }
}
