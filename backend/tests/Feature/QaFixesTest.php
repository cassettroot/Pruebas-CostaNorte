<?php

namespace Tests\Feature;

/** Pruebas de las correcciones que salieron del recorrido de QA. */
class QaFixesTest extends ApiTestCase
{
    public function test_las_rutas_api_sin_sesion_responden_401_json_aunque_no_manden_accept(): void
    {
        $this->get('/api/me')->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
    }

    /** RN26 */
    public function test_la_divisa_deja_de_ser_editable_al_aceptar_la_cotizacion(): void
    {
        $project = $this->makeProject();
        $quoteId = $this->quote($project)->json('data.id');

        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}")
            ->assertOk()->assertJsonPath('project.can_change_currency', true);

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")->assertOk();

        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}")
            ->assertOk()->assertJsonPath('project.can_change_currency', false);
    }

    /** RN14 */
    public function test_el_cliente_ve_el_motivo_de_una_recotizacion(): void
    {
        $project = $this->makeProject();
        $first = $this->quote($project)->json('data.id');

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/quotes/{$first}/reject", ['reason' => 'Muy caro'])
            ->assertOk();

        $this->quote($project, ['reason' => 'Se ajustó el alcance a petición del cliente'])->assertCreated();

        $res = $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}/quotes")->assertOk();
        $this->assertSame('Se ajustó el alcance a petición del cliente', $res->json('quotes.0.reason'));
        $this->assertNull($res->json('quotes.1.reason'));
    }
}
