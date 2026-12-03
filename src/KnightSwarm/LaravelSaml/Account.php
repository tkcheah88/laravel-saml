<?php

namespace KnightSwarm\LaravelSaml;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;

class Account
{
    protected function getUserIdProperty(): string
    {
        return (string) Config::get('laravel-saml.internal_id_property', 'email');
    }

    protected function getSamlIdProperty(): string
    {
        return (string) Config::get('laravel-saml.saml_id_property', 'email');
    }

    protected function getUserModel(): string
    {
        $model = Config::get('saml.sp_user_model_class')
            ?: Config::get('laravel-saml.sp_user_model_class')
            ?: Config::get('auth.providers.users.model')
            ?: \App\User::class;

        return ltrim((string) $model, '\\');
    }

    /**
     * Check if the id exists in the specified user property.
     * If no property is defined default to 'email'.
     */
    public function IdExists(mixed $id): bool
    {
        $property = $this->getUserIdProperty();
        $userModel = $this->getUserModel();
        $count = $userModel::where($property, '=', $id)->count();

        return $count > 0;
    }

    public function samlLogged(): bool
    {
        return (bool) \Saml::isAuthenticated();
    }

    public function samlLogin(): void
    {
        \Saml::requireAuth();
    }

    public function laravelLogin(mixed $id): void
    {
        $property = $this->getUserIdProperty();
        $userModel = $this->getUserModel();
        $user = $userModel::where($property, '=', $id)->first();

        if ($user) {
            Auth::login($user);
        }
    }

    public function getSamlAttribute(string $attribute): mixed
    {
        $data = \Saml::getAttributes();

        if (! is_array($data) || ! array_key_exists($attribute, $data)) {
            return null;
        }

        $values = $data[$attribute];

        if (is_array($values)) {
            return $values[0] ?? null;
        }

        return $values;
    }

    public function getSamlUniqueIdentifier(): mixed
    {
        return $this->getSamlAttribute($this->getSamlIdProperty());
    }

    public function getSamlName(): string
    {
        $firstName = (string) ($this->getSamlAttribute('SAML_FIRST_NAME') ?? '');
        $lastName = (string) ($this->getSamlAttribute('SAML_LAST_NAME') ?? '');

        return trim($firstName . ' ' . $lastName);
    }

    public function laravelLogged(): bool
    {
        return Auth::check();
    }

    /**
     * If mapping between saml attributes and object attributes are defined
     * then fill user object with mapped values.
     */
    protected function fillUserDetails(object $user): void
    {
        $mappings = Config::get('laravel-saml.object_mappings', []);

        if (! is_array($mappings)) {
            return;
        }

        foreach ($mappings as $key => $mapping) {
            if (is_string($key) && is_string($mapping)) {
                $user->{$key} = $this->getSamlAttribute($mapping);
            }
        }
    }

    public function createUser(): object
    {
        $userModel = $this->getUserModel();
        $idProperty = $this->getUserIdProperty();
        $uniqueId = $this->getSamlUniqueIdentifier();

        $user = new $userModel();
        $user->{$idProperty} = $uniqueId;
        $this->fillUserDetails($user);
        $user->save();

        $this->laravelLogin($uniqueId);

        return $user;
    }

    public function logout()
    {
        Auth::logout();

        return Cookie::forget('SimpleSAMLAuthToken');
    }
}