<?php

namespace App\Support;

use Illuminate\Contracts\Translation\Loader;

/**
 * Loads translations as usual, and makes the pseudo-locale from English when
 * it is asked for: the app's own files, Laravel's and Filament's alike.
 */
class PseudoLoader implements Loader
{
    public function __construct(private Loader $inner) {}

    public function load($locale, $group, $namespace = null)
    {
        if ($locale === config('languages.pseudo_code') && config('languages.pseudo')) {
            return PseudoLocale::lines($this->inner->load('en', $group, $namespace));
        }

        return $this->inner->load($locale, $group, $namespace);
    }

    public function addNamespace($namespace, $hint)
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->inner->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->inner->namespaces();
    }

    /** Anything else the file loader offers (paths, jsonPaths, ...). */
    public function __call($method, $arguments)
    {
        return $this->inner->{$method}(...$arguments);
    }
}
