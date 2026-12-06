<?php

use App\Models\Institucion;

it('muestra el escudo configurado con el nombre de la institución como texto alternativo', function () {
    config(['sge.institucion_logo' => 'img/institucion/escudo.webp']);
    $nombre = Institucion::actual()->nombre ?: config('app.name');

    $this->get('/login')->assertOk()->assertSee('img/institucion/escudo.webp')->assertSee('alt="Escudo de '.e($nombre).'"', false);
});

it('sin escudo configurado o sin archivo muestra el ícono genérico', function (?string $ruta) {
    config(['sge.institucion_logo' => $ruta]);

    $this->get('/login')->assertOk()->assertDontSee('<img', false);
})->with([null, '', 'img/institucion/no-existe.webp']);
