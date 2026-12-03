<?php

declare(strict_types=1);

namespace MedCare\Controller;

use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Http\Session;
use MedCare\Security\CurrentUser;
use MedCare\Service\AuthService;
use MedCare\View\View;

/**
 * Replaces legacy UsersController (login / dashboard / logout).
 */
final class AuthController extends AbstractController
{
    /** @param \Closure(): AuthService $auth lazy, so GET /login never needs the database */
    public function __construct(
        View $view,
        private readonly Session $session,
        private readonly \Closure $auth,
    ) {
        parent::__construct($view);
    }

    public function login(Request $request): Response
    {
        $error    = '';
        $username = $request->post('username');

        if ($request->isPost()) {
            $user = ($this->auth)()->attempt($username, $request->post('password'));
            if ($user !== null) {
                $this->session->regenerate();
                $user->storeIn($this->session);

                return Response::redirect('/patients');
            }
            $error = 'Invalid clinic credentials.';
        }

        return $this->render('users/login', [
            'error'    => $error,
            'username' => $username === '' ? 'admin_sunrise' : $username,
        ], 'Sign in', $error === '' ? 200 : 401);
    }

    public function dashboard(Request $request, CurrentUser $user): Response
    {
        return $this->render('users/dashboard', [], 'Dashboard');
    }

    public function logout(Request $request): Response
    {
        $this->session->destroy();

        return Response::redirect('/login');
    }
}
