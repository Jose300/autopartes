<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\InventarioMovimiento;
use App\Models\Marca;
use App\Models\Proveedor;
use App\Models\Repuesto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Database\Seeder;

class AutopartesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $userId = User::value('id') ?? 1;

        $categorias = collect([
            ['nombre' => 'Frenos', 'descripcion' => 'Pastillas, discos, tambores y bombas de freno'],
            ['nombre' => 'Motor', 'descripcion' => 'Correas, empacaduras, bujías y pistones'],
            ['nombre' => 'Suspensión', 'descripcion' => 'Amortiguadores, terminales y rótulas'],
            ['nombre' => 'Filtros', 'descripcion' => 'Filtros de aceite, aire y combustible'],
            ['nombre' => 'Eléctrico', 'descripcion' => 'Baterías, alternadores, sensores y luces'],
        ])->mapWithKeys(fn ($c) => [$c['nombre'] => Categoria::firstOrCreate(['nombre' => $c['nombre']], $c + ['estado' => true])]);

        $marcas = collect([
            ['nombre' => 'Bosch', 'tipo' => 'repuesto'],
            ['nombre' => 'Brembo', 'tipo' => 'repuesto'],
            ['nombre' => 'NGK', 'tipo' => 'repuesto'],
            ['nombre' => 'Monroe', 'tipo' => 'repuesto'],
            ['nombre' => 'Toyota', 'tipo' => 'vehiculo'],
            ['nombre' => 'Chevrolet', 'tipo' => 'vehiculo'],
        ])->mapWithKeys(fn ($m) => [$m['nombre'] => Marca::firstOrCreate(['nombre' => $m['nombre']], $m + ['estado' => true])]);

        $prov1 = Proveedor::firstOrCreate(
            ['documento' => 'J-30112233-4'],
            ['nombre' => 'Distribuidora Automotriz Central C.A.', 'telefono' => '0212-5551234', 'email' => 'ventas@distcentral.com', 'direccion' => 'Av. Principal, Zona Industrial', 'estado' => true]
        );
        $prov2 = Proveedor::firstOrCreate(
            ['documento' => 'J-40998877-1'],
            ['nombre' => 'Importadora Repuestos del Norte', 'telefono' => '0241-8884321', 'email' => 'contacto@repuestosnorte.com', 'direccion' => 'Calle Comercio #45', 'estado' => true]
        );

        $cli1 = Cliente::firstOrCreate(
            ['documento' => 'V-18456789'],
            ['nombre' => 'Carlos Mendoza', 'telefono' => '0414-1234567', 'email' => 'cmendoza@gmail.com', 'direccion' => 'Urb. Los Jardines', 'estado' => true]
        );
        $cli2 = Cliente::firstOrCreate(
            ['documento' => 'J-29876543-0'],
            ['nombre' => 'Taller Mecánico El Rápido C.A.', 'telefono' => '0412-7654321', 'email' => 'taller@elrapido.com', 'direccion' => 'Av. Bolívar Local 12', 'estado' => true]
        );

        $repuestosData = [
            ['codigo' => 'BRM-001', 'nombre' => 'Pastillas de Freno Delanteras', 'aplicacion' => 'Toyota Corolla 2014-2020', 'categoria_id' => $categorias['Frenos']->id, 'marca_id' => $marcas['Brembo']->id, 'ubicacion' => 'Pasillo A-1', 'precio_compra' => 28.00, 'precio_venta' => 45.00, 'stock' => 20, 'stock_minimo' => 5],
            ['codigo' => 'NGK-102', 'nombre' => 'Juego de 4 Bujías Iridium', 'aplicacion' => 'Chevrolet Aveo / Optra', 'categoria_id' => $categorias['Motor']->id, 'marca_id' => $marcas['NGK']->id, 'ubicacion' => 'Pasillo B-2', 'precio_compra' => 18.00, 'precio_venta' => 32.00, 'stock' => 30, 'stock_minimo' => 8],
            ['codigo' => 'MNR-205', 'nombre' => 'Amortiguador Delantero', 'aplicacion' => 'Toyota Hilux 2016-2022', 'categoria_id' => $categorias['Suspensión']->id, 'marca_id' => $marcas['Monroe']->id, 'ubicacion' => 'Pasillo C-4', 'precio_compra' => 55.00, 'precio_venta' => 85.00, 'stock' => 12, 'stock_minimo' => 4],
            ['codigo' => 'BSH-301', 'nombre' => 'Filtro de Aceite', 'aplicacion' => 'Universal Motores 1.6 / 1.8', 'categoria_id' => $categorias['Filtros']->id, 'marca_id' => $marcas['Bosch']->id, 'ubicacion' => 'Pasillo A-3', 'precio_compra' => 5.50, 'precio_venta' => 11.00, 'stock' => 50, 'stock_minimo' => 10],
            ['codigo' => 'BSH-410', 'nombre' => 'Alternador 12V 90A', 'aplicacion' => 'Chevrolet Silverado 2012-2018', 'categoria_id' => $categorias['Eléctrico']->id, 'marca_id' => $marcas['Bosch']->id, 'ubicacion' => 'Pasillo D-1', 'precio_compra' => 120.00, 'precio_venta' => 185.00, 'stock' => 4, 'stock_minimo' => 5],
        ];

        $repuestos = [];
        foreach ($repuestosData as $r) {
            $rep = Repuesto::firstOrCreate(['codigo' => $r['codigo']], $r + ['estado' => true]);
            $repuestos[] = $rep;

            if ($rep->wasRecentlyCreated) {
                InventarioMovimiento::create([
                    'repuesto_id' => $rep->id,
                    'user_id' => $userId,
                    'tipo' => 'entrada',
                    'cantidad' => $rep->stock,
                    'stock_anterior' => 0,
                    'stock_nuevo' => $rep->stock,
                    'referencia' => 'SEED-INICIAL',
                    'motivo' => 'Carga inicial de datos de prueba',
                ]);
            }
        }

        if (Compra::count() === 0) {
            $compra = Compra::create([
                'numero_factura' => 'FAC-000145',
                'proveedor_id' => $prov1->id,
                'user_id' => $userId,
                'fecha' => now()->subDays(2)->toDateString(),
                'total' => 280.00,
                'estado' => 'completada',
            ]);
            CompraDetalle::create([
                'compra_id' => $compra->id,
                'repuesto_id' => $repuestos[0]->id,
                'cantidad' => 10,
                'precio_unitario' => 28.00,
                'subtotal' => 280.00,
            ]);
        }

        if (Venta::count() === 0) {
            $subtotal = 90.00;
            $impuesto = round($subtotal * 0.16, 2);
            $venta = Venta::create([
                'numero_comprobante' => 'V-' . date('Ymd') . '-00001',
                'cliente_id' => $cli2->id,
                'user_id' => $userId,
                'fecha' => now()->toDateString(),
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $subtotal + $impuesto,
                'metodo_pago' => 'transferencia',
                'estado' => 'completada',
            ]);
            VentaDetalle::create([
                'venta_id' => $venta->id,
                'repuesto_id' => $repuestos[0]->id,
                'cantidad' => 2,
                'precio_unitario' => 45.00,
                'subtotal' => 90.00,
            ]);
        }
    }
}
