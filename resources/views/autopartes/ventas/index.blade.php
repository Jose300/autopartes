@extends('layouts.app')
@section('title', 'Ventas / Facturación')
@section('content')
<div x-data="ventasApp()">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col"><h2 class="page-title">Ventas / Facturación</h2></div>
            <div class="col-auto">
                <button type="button" class="btn btn-success shadow-sm" @click="abrirModal()">
                    <i class="ti ti-plus me-1"></i> Nueva Venta
                </button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" data-ajax-table>
        <div class="card-body border-bottom py-3">
            <form method="GET" data-ajax-filter class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por comprobante, cliente o referencia...">
                </div>
                <div class="col-md-3">
                    <select name="metodo_pago" class="form-select">
                        <option value="">Todos los métodos</option>
                        <option value="efectivo" @selected(request('metodo_pago') === 'efectivo')>Efectivo</option>
                        <option value="transferencia" @selected(request('metodo_pago') === 'transferencia')>Transferencia Bancaria</option>
                        <option value="pago_movil" @selected(request('metodo_pago') === 'pago_movil')>Pago Móvil</option>
                        <option value="tarjeta" @selected(request('metodo_pago') === 'tarjeta')>Tarjeta</option>
                        <option value="mixto" @selected(request('metodo_pago') === 'mixto')>Mixto</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                    <a href="{{ route('autopartes.ventas.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-vcenter card-table datatable">
                <thead>
                    <tr>
                        <th>Comprobante</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Método Pago</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">IVA (16%)</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ventas as $v)
                    <tr>
                        <td class="font-monospace fw-bold">{{ $v->numero_comprobante }}</td>
                        <td>{{ $v->fecha->format('d/m/Y') }}</td>
                        <td>{{ $v->cliente->nombre ?? '—' }}</td>
                        <td>
                            <span class="badge bg-azure-lt text-uppercase">{{ str_replace('_', ' ', $v->metodo_pago) }}</span>
                            @if($v->referencia_pago)
                                <div class="text-muted small font-monospace">Ref: {{ $v->referencia_pago }}</div>
                            @endif
                        </td>
                        <td class="text-end">${{ number_format($v->subtotal, 2) }}</td>
                        <td class="text-end">${{ number_format($v->impuesto, 2) }}</td>
                        <td class="text-end fw-bold">${{ number_format($v->total, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay ventas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Alpine.js --}}
    <div x-show="open" x-cloak @keydown.escape.window="open = false"
         class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
         style="display: flex; z-index: 1055; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div class="bg-white rounded-4 shadow-lg w-100 mx-auto overflow-hidden" style="max-width: 820px; margin-top: 5vh;"
             @click.away="open = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            <form method="POST" action="{{ route('autopartes.ventas.store') }}">
                @csrf
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-success-lt text-success rounded-3"><i class="ti ti-shopping-cart"></i></span>
                        <div>
                            <h5 class="mb-0 fw-bold">Registrar Nueva Venta</h5>
                            <div class="text-muted small">Cálculo automático de IVA (16%) y descuento de stock</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" @click="open = false"></button>
                </div>

                <div class="p-4" style="max-height: 70vh; overflow-y: auto;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label required">Cliente</label>
                            <select name="cliente_id" class="form-select" required>
                                @foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">Método de Pago</label>
                            <select name="metodo_pago" x-model="metodoPago" class="form-select" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia Bancaria</option>
                                <option value="pago_movil">Pago Móvil</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="mixto">Mixto</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Fecha</label>
                            <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-12" x-show="requiereReferencia" x-transition>
                            <label class="form-label required">Número de Referencia</label>
                            <input type="text" name="referencia_pago" x-model="referencia" :required="requiereReferencia"
                                   class="form-control" maxlength="80" placeholder="Ej: 00123456">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
                        <h6 class="mb-0 fw-bold text-uppercase text-muted small">Detalle de Repuestos</h6>
                        <button type="button" class="btn btn-sm btn-success" @click="agregarItem()">
                            <i class="ti ti-plus me-1"></i> Agregar Repuesto
                        </button>
                    </div>

                    <div class="row g-2 px-2 mt-3 mb-3 text-muted small fw-bold align-items-center">
                        <div class="col-md-5">Repuesto</div>
                        <div class="col-md-2">Cantidad</div>
                        <div class="col-md-2">Precio Unit. ($)</div>
                        <div class="col-md-2 text-end">Subtotal</div>
                        <div class="col-md-1"></div>
                    </div>
                    <div class="d-flex flex-column gap-2 mb-3">
                        <template x-for="(item, idx) in items" :key="item.key">
                            <div class="row g-2 align-items-center bg-light p-2 rounded-3 border">
                                <div class="col-md-5">
                                    <select :name="`items[${idx}][repuesto_id]`" x-model="item.repuesto_id" @change="onRepuestoChange(idx)" class="form-select form-select-sm" required>
                                        <option value="">Seleccione un repuesto...</option>
                                        @foreach($repuestos as $r)
                                            <option value="{{ $r->id }}" data-precio="{{ $r->precio_venta }}">{{ $r->codigo }} - {{ $r->nombre }} (Stock: {{ $r->stock }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" :name="`items[${idx}][cantidad]`" x-model.number="item.cantidad" min="1" class="form-control form-control-sm" placeholder="Cant." required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" :name="`items[${idx}][precio_unitario]`" x-model.number="item.precio" min="0" class="form-control form-control-sm" placeholder="Precio" required>
                                </div>
                                <div class="col-md-2 text-end fw-bold text-dark small" x-text="'$' + ((Number(item.cantidad || 0) * Number(item.precio || 0)).toFixed(2))"></div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-danger" @click="eliminarItem(idx)" x-show="items.length > 1">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="bg-light rounded-3 p-3 border d-flex justify-content-end gap-4">
                        <div class="text-end">
                            <div class="text-muted small">Subtotal</div>
                            <div class="fw-bold" x-text="'$' + subtotal.toFixed(2)"></div>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">IVA (16%)</div>
                            <div class="fw-bold" x-text="'$' + impuesto.toFixed(2)"></div>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">Total a Pagar</div>
                            <div class="fs-3 fw-bold text-success" x-text="'$' + total.toFixed(2)"></div>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 border-top bg-light d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-danger" @click="open = false">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="ti ti-check me-1"></i> Confirmar Venta</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ventasApp() {
    const firstId = @json($repuestos->first()->id ?? '');
    const firstPrecio = Number(@json($repuestos->first()->precio_venta ?? 0));
    const precios = @json($repuestos->pluck('precio_venta', 'id'));

    return {
        open: false,
        metodoPago: 'efectivo',
        referencia: '',
        items: [{ key: Date.now(), repuesto_id: '', cantidad: 1, precio: 0 }],
        get requiereReferencia() {
            return this.metodoPago === 'transferencia' || this.metodoPago === 'pago_movil';
        },
        get subtotal() {
            return this.items.reduce((s, i) => s + (Number(i.cantidad || 0) * Number(i.precio || 0)), 0);
        },
        get impuesto() {
            return Math.round(this.subtotal * 0.16 * 100) / 100;
        },
        get total() {
            return this.subtotal + this.impuesto;
        },
        abrirModal() {
            this.open = true;
        },
        agregarItem() {
            this.items.push({ key: Date.now() + Math.random(), repuesto_id: '', cantidad: 1, precio: 0 });
        },
        eliminarItem(idx) {
            this.items.splice(idx, 1);
        },
        onRepuestoChange(idx) {
            const id = this.items[idx].repuesto_id;
            this.items[idx].precio = Number(precios[id] ?? 0);
        }
    };
}
</script>
@endpush
