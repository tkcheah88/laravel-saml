<?php

namespace KnightSwarm\LaravelSaml;

class SamlSpResolver
{
    private mixed $app;

    public function __construct(mixed $app)
    {
        $this->app = $app;
    }

    public function getSPName(): string
    {
        return (string) $this->app->config->get('laravel-saml.sp_name', 'default-sp');
    }
}