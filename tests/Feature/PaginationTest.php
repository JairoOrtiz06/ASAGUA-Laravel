<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    public function test_pagination_is_rendered_in_spanish_with_mobile_summary(): void
    {
        $paginator = new LengthAwarePaginator(
            range(11, 20),
            50,
            10,
            2,
            ['path' => '/cuentas'],
        );

        $html = $paginator->links()->render();

        $this->assertStringContainsString('Mostrando 11–20 de 50 resultados', $html);
        $this->assertStringContainsString('Página 2 de 5', $html);
        $this->assertStringContainsString('Página anterior', $html);
        $this->assertStringContainsString('Página siguiente', $html);
        $this->assertStringNotContainsString('Showing', $html);
    }
}
