<?php

namespace KnightSwarm\LaravelSaml\Saml;

use Illuminate\Support\Facades\Config;

class SamlBoot
{
    protected string $path = '';

    protected string $sp = '';

    protected mixed $saml = null;

    protected mixed $sp_resolver = null;

    public function __construct(mixed $samlSpResolver)
    {
        $this->sp_resolver = $samlSpResolver;
        $this->saml = $this->setupSimpleSaml();
    }

    public function getSimpleSaml(): mixed
    {
        return $this->saml;
    }

    protected function setupSimpleSaml(): mixed
    {
        $defaultPath = function_exists('public_path') ? public_path('/sp/www') : '/var/simplesamlphp';
        $this->path = (string) (Config::get('laravel-saml.sp_path') ?: Config::get('saml.sp_path', $defaultPath));
        $this->sp = is_string($this->sp_resolver) ? $this->sp_resolver : (string) $this->sp_resolver;

        $autoload = $this->path . '/lib/_autoload.php';
        if (file_exists($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\SimpleSAML\Auth\Simple')) {
            return new \SimpleSAML\Auth\Simple($this->sp);
        }

        return new \SimpleSAML_Auth_Simple($this->sp);
    }
}