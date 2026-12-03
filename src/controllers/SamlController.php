<?php

namespace KnightSwarm\LaravelSaml\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Session;
use KnightSwarm\LaravelSaml\Account;

class SamlController extends Controller
{
    private Account $account;

    public function __construct(Account $act)
    {
        $this->account = $act;
    }

    public function login(Request $request)
    {
        if ($request->has('url')) {
            $url = $request->input('url');
            if (is_string($url) && ! preg_match('~^(//|[^/]+:)~', $url)) {
                Session::flash('url.intended', $url);
            }
        }

        if (! $this->account->samlLogged()) {
            Auth::logout();
            $this->account->samlLogin();
        }

        if ($this->account->samlLogged()) {
            $id = $this->account->getSamlUniqueIdentifier();
            if (! $this->account->IdExists($id)) {
                if (Config::get('laravel-saml.can_create', true)) {
                    $this->account->createUser();
                } else {
                    return Response::make((string) Config::get('laravel-saml.can_create_error'), 400);
                }
            } else {
                if (! $this->account->laravelLogged()) {
                    $this->account->laravelLogin($id);
                }
            }
        }

        if ($this->account->samlLogged() && $this->account->laravelLogged()) {
            $intended = Session::get('url.intended');
            $appUrl = (string) Config::get('app.url', '');
            $intended = str_replace($appUrl, '', (string) $intended);
            Session::flash('url.intended', $intended);

            return Redirect::intended('/');
        }

        return Redirect::to('/');
    }

    public function logout()
    {
        $auth_cookie = $this->account->logout();
        $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $target = Config::get('laravel-saml.logout_target', 'http://' . $serverName);

        return Redirect::to((string) $target)->withCookie($auth_cookie);
    }
}