@extends('layouts.app')
@section('title', 'Kardex de Inventario')
@section('content')
<div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
        <div class="col"><h2 class="page-title">Movimientos de Inventario (Kardex)</h2></div>
    </div>
</div>

<div class="card border-0 shadow-sm" data-ajax-table>
    <div class="card-body border-bottom py-3">
        <form method="GET" data-ajax-filter class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por repuesto o referencia...">
            </div>
            <div class="col-md-3">
                <select name="tipo" class="form-select">
                    <option value="">Todos los movimientos</option>
                    <option value="entrada" @selected(request('tipo') === 'entrada')>Entrada</option>
                    <option value="salida" @selected(request('tipo') === 'salida')>Salida</option>
                    <option value="ajuste" @selected(request('tipo') === 'ajuste')>Ajuste</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                <a href="{{ route('autopartes.kardex.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
            </div>
        </form>
    </div>
    <div class="table-responsive p-3">
        <table class="table table-vcenter card-table datatable">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Repuesto</th>
                    <th>Tipo</th>
                    <th class="text-center">Cant.</th>
                    <th class="text-center">Anterior</th>
                    <th class="text-center">Nuevo</th>
                    <th>Referencia</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movimientos as $m)
                <tr>
                    <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                    <td class="fw-bold">{{ $m->repuesto->codigo ?? '' }} - {{ $m->repuesto->nombre ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $m->tipo === 'entrada' ? 'bg-success-lt' : ($m->tipo === 'salida' ? 'bg-danger-lt' : 'bg-warning-lt') }} text-uppercase">
                            {{ $m->tipo }}
                        </span>
                    </td>
                    <td class="text-center fw-bold">{{ $m->cantidad }}</td>
                    <td class="text-center">{{ $m->stock_anterior }}</td>
                    <td class="text-center fw-bold">{{ $m->stock_nuevo }}</td>
                    <td class="font-monospace">{{ $m->referencia ?? '—' }}</td>
                    <td>{{ $m->user ? (trim(explode(' ', $m->user->first_name ?? '')[0] . ' ' . explode(' ', $m->user->last_name ?? '')[0]) ?: $m->user->name) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No hay movimientos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
