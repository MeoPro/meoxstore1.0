<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders public legal policies with links from the shared footer', function (string $routeName, string $title, string $section) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee($title)
        ->assertSee($section)
        ->assertSee('page-heading-title', false)
        ->assertSee('header-scroll-behavior', false)
        ->assertSee('vendor/jquery/jquery.min.js', false)
        ->assertSee('href="'.route('legal.terms').'"', false)
        ->assertSee('href="'.route('legal.privacy').'"', false)
        ->assertSee('href="'.route('legal.refunds').'"', false);
})->with([
    'terms' => ['legal.terms', 'Syarat & Ketentuan', 'Pesanan dan Pembayaran'],
    'privacy' => ['legal.privacy', 'Kebijakan Privasi', 'Data yang Kami Kumpulkan'],
    'refunds' => ['legal.refunds', 'Kebijakan Refund', 'Kondisi yang Memenuhi Syarat Refund'],
]);

it('links the homepage benefit cards to useful destinations and provides a search description', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('reviews.index').'"', false)
        ->assertSee('href="'.route('orders.lookup').'"', false)
        ->assertSee('href="'.route('shop').'"', false)
        ->assertSee('href="'.route('contact').'"', false)
        ->assertSee('header-scroll-behavior', false)
        ->assertSee('meta name="description"', false)
        ->assertDontSee('href="#"', false);
});

it('includes the legal policies in the sitemap', function () {
    $response = $this->get(route('sitemap'))->assertOk();

    foreach (['legal.terms', 'legal.privacy', 'legal.refunds'] as $routeName) {
        $this->assertStringContainsString(route($routeName), $response->getContent());
    }
});
