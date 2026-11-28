<?php

use App\Http\Controllers\PrototypePageController;

it('rewrites links between the prototype pages', function () {
    $html = <<<'HTML'
        <a href="index.html">x</a><a href="platform.html#/join">y</a>
        <script>location.href = 'platform.html#/join'; go('../../public/classic/ark.html')</script>
        <a href="other-index.html">z</a>
        HTML;

    expect(PrototypePageController::rewrite($html))
        ->toContain('<a href="/">x</a>')
        ->toContain('<a href="/platform#/join">y</a>')
        ->toContain("location.href = '/platform#/join'")
        ->toContain("go('/classic/ark.html')")
        ->toContain('href="other-index.html"');
});
