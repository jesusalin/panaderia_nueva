<?php

namespace Tests\Feature;

use App\Models\ConteoFisico;
use App\Models\MateriaPrima;
use App\Models\MovimientoInventario;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Conteo físico: pasos, a ciegas, causa de cada diferencia, recordatorio y hoja para imprimir. */
class ConteoFisicoMejorasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private MateriaPrima $harina;
    private MateriaPrima $huevos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = Usuario::factory()->admin()->create();
        $kg  = DB::table('unidades_medida')->insertGetId(['nombre' => 'kilogramo', 'abreviatura' => 'kg']);
        $und = DB::table('unidades_medida')->insertGetId(['nombre' => 'unidad', 'abreviatura' => 'und']);
        $this->harina = MateriaPrima::create(['nombre' => 'Harina', 'id_unidad' => $kg, 'stock_actual' => 10, 'stock_minimo' => 2, 'costo_unitario' => 3, 'estado' => 'activo', 'es_control' => true]);
        $this->huevos = MateriaPrima::create(['nombre' => 'Huevos', 'id_unidad' => $und, 'stock_actual' => 100, 'stock_minimo' => 30, 'costo_unitario' => 0.5, 'estado' => 'activo', 'es_control' => true]);
    }

    public function test_la_pantalla_explica_los_pasos_y_viene_a_ciegas(): void
    {
        $this->actingAs($this->admin)->get(route('conteo-fisico.index'))->assertOk()
            ->assertSee('Cuenta en el almacén')->assertSee('Anota lo que contaste')->assertSee('Revisa y guarda')
            ->assertSee('Hoja para contar')
            ->assertSee('id="cfCiego" checked', false)
            ->assertSee('¿Por qué no cuadra?')
            ->assertSee('Todavía no hay conteos');
        // En "todos los insumos" no viene a ciegas
        $this->actingAs($this->admin)->get(route('conteo-fisico.index', ['modo' => 'todos']))->assertOk()
            ->assertDontSee('id="cfCiego" checked', false);
    }

    public function test_guarda_la_causa_de_cada_diferencia_y_la_muestra(): void
    {
        $this->actingAs($this->admin)->post(route('conteo-fisico.store'), [
            'modo' => 'control',
            'conteo' => [
                $this->harina->id => ['stock_fisico' => 9.2, 'unidad' => 'base', 'causa' => 'merma'],
                $this->huevos->id => ['stock_fisico' => 100, 'unidad' => 'base', 'causa' => 'perdida'],   // coincide: la causa no se guarda
            ],
        ])->assertRedirect();

        $this->assertSame('merma', ConteoFisico::where('id_materia', $this->harina->id)->value('causa'));
        $this->assertNull(ConteoFisico::where('id_materia', $this->huevos->id)->value('causa'));
        $this->assertStringContainsString('Merma o desperdicio no registrado',
            MovimientoInventario::where('id_materia', $this->harina->id)->latest('id')->value('observacion'));

        $lote = ConteoFisico::value('lote');
        $this->actingAs($this->admin)->get(route('conteo-fisico.detalle', $lote))->assertOk()->assertSee('Merma o desperdicio no registrado');
        $this->actingAs($this->admin)->get(route('conteo-fisico.historial'))->assertOk()
            ->assertSee('¿Por qué no cuadra el stock?')->assertSee('Merma o desperdicio no registrado');

        // Una causa inventada no se acepta
        $this->actingAs($this->admin)->post(route('conteo-fisico.store'), [
            'conteo' => [$this->harina->id => ['stock_fisico' => 9, 'causa' => 'duendes']],
        ])->assertSessionHasErrors('conteo.' . $this->harina->id . '.causa');
    }

    public function test_avisa_cuando_toca_contar(): void
    {
        ConteoFisico::create(['lote' => 'L1', 'id_materia' => $this->harina->id, 'id_usuario' => $this->admin->id,
            'stock_sistema' => 10, 'stock_fisico' => 10, 'diferencia' => 0]);
        $this->actingAs($this->admin)->get(route('conteo-fisico.index'))->assertSee('Último conteo hoy')->assertDontSee('Toca hacer el conteo');

        ConteoFisico::query()->update(['created_at' => now()->subDays(9)]);
        $this->actingAs($this->admin)->get(route('conteo-fisico.index'))->assertSee('Toca hacer el conteo')->assertSee('hace 9 días');
    }

    public function test_hoja_para_imprimir_sin_lo_que_dice_el_sistema(): void
    {
        $capturado = null;
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->andReturnSelf();
        $pdf->shouldReceive('stream')->andReturn(response('pdf'));
        \Barryvdh\DomPDF\Facade\Pdf::shouldReceive('loadView')->andReturnUsing(function ($vista, $datos) use (&$capturado, $pdf) {
            $capturado = view($vista, $datos)->render();
            return $pdf;
        });

        $this->actingAs($this->admin)->get(route('conteo-fisico.hoja', ['modo' => 'control']))->assertOk();
        $this->assertStringContainsString('Hoja de conteo', $capturado);
        $this->assertStringContainsString('Harina', $capturado);
        $this->assertStringContainsString('Cantidad contada', $capturado);
        $this->assertStringNotContainsString('>Sistema<', $capturado);

        $this->actingAs($this->admin)->get(route('conteo-fisico.hoja', ['modo' => 'control', 'sistema' => 1]))->assertOk();
        $this->assertStringContainsString('>Sistema<', $capturado);
    }
}
