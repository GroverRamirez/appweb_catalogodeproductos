<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the privacy policy is public', function () {
    $this->get('/privacidad')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/Legal')
            ->where('page', 'privacidad'));
});

test('the terms of use are public', function () {
    $this->get('/terminos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/Legal')
            ->where('page', 'terminos'));
});

test('legal terms page does not advertise the storefront as a test or beta site', function () {
    $content = file_get_contents(resource_path('js/pages/catalog/Legal.vue'));

    expect($content)
        ->not->toContain('Versión de prueba')
        ->not->toContain('etapa de prueba')
        ->toContain('Operación comercial')
        ->toContain('Marcas y propiedad intelectual');
});
