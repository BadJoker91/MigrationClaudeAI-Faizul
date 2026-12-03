<?php

declare(strict_types=1);

namespace MedCare;

use Closure;
use ErrorException;
use MedCare\Config\App;
use MedCare\Config\Env;
use MedCare\Controller\AppointmentController;
use MedCare\Controller\AuthController;
use MedCare\Controller\BillingController;
use MedCare\Controller\PatientController;
use MedCare\Controller\ReportController;
use MedCare\Database\ConnectionFactory;
use MedCare\Http\Csrf;
use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Http\Router;
use MedCare\Http\Session;
use MedCare\Repository\PdoAppointmentRepository;
use MedCare\Repository\PdoInvoiceRepository;
use MedCare\Repository\PdoPatientRepository;
use MedCare\Repository\PdoReportRepository;
use MedCare\Repository\PdoUserRepository;
use MedCare\Security\CurrentUser;
use MedCare\Service\AppointmentService;
use MedCare\Service\AuthService;
use MedCare\Service\BillingService;
use MedCare\Service\PatientSearchService;
use MedCare\Service\RevenueReportService;
use MedCare\Support\Logger;
use MedCare\View\View;
use PDO;
use Throwable;

/**
 * Composition root + front controller logic (replaces CakePHP Dispatcher, routes.php and AppController).
 * Objects that need the database are created lazily, so a DB outage only affects routes that use it.
 */
final class Application
{
    private Session $session;
    private Csrf $csrf;
    private View $view;
    private Logger $logger;
    private ?PDO $pdo = null;

    public function __construct()
    {
        $this->session = new Session();
        $this->csrf    = new Csrf($this->session);
        $this->view    = new View(App::templateDir());
        $this->logger  = new Logger(App::logDir() . '/app.log');
    }

    /** Loads .env, picks the PHP 8 database and installs strict error handling. */
    public static function boot(string $rootDir): self
    {
        Env::load($rootDir . '/.env');
        Env::selectAppDatabase();

        date_default_timezone_set(App::TIMEZONE);
        error_reporting(E_ALL);
        ini_set('display_errors', App::debug() ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', App::logDir() . '/php_errors.log');

        // Any warning/notice/deprecation becomes an exception: PHP 8 issues surface instead of hiding.
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        return new self();
    }

    public function handle(Request $request): Response
    {
        try {
            $this->session->start($request->isHttps());

            $user = CurrentUser::fromSession($this->session);
            $this->view->share('currentUser', $user);
            $this->view->share('csrfToken', $this->csrf->token());

            if ($request->isPost() && !$this->csrf->isValid($request->post(Csrf::FIELD))) {
                return Response::text('Invalid or expired form token. Go back, reload the page and try again.', 400);
            }

            return $this->router()->dispatch($request);
        } catch (Throwable $e) {
            error_log(sprintf('[medcare] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

            $detail = App::debug() ? $e::class . ': ' . $e->getMessage() : 'Please try again or contact support.';
            try {
                return new Response($this->view->render('error', ['detail' => $detail], 'Error'), 500);
            } catch (Throwable) {
                return Response::text('500 Internal Server Error', 500);
            }
        }
    }

    private function router(): Router
    {
        $router = new Router();
        $auth   = new AuthController($this->view, $this->session, fn (): AuthService => new AuthService(
            new PdoUserRepository($this->pdo())
        ));

        $router->map(['GET', 'POST'], '/', $auth->login(...));
        $router->map(['GET', 'POST'], '/login', $auth->login(...));
        $router->map(['GET', 'POST'], '/logout', $auth->logout(...));
        $router->get('/dashboard', $this->guard($auth->dashboard(...)));

        $router->map(['GET', 'POST'], '/patients', $this->guard(
            fn (Request $r, CurrentUser $u): Response => (new PatientController($this->view, $this->patientService()))->index($r, $u)
        ));
        $router->map(['GET', 'POST'], '/appointments', $this->guard(
            fn (Request $r, CurrentUser $u): Response => (new AppointmentController(
                $this->view,
                new AppointmentService(new PdoAppointmentRepository($this->pdo()), $this->logger),
                $this->patientService()
            ))->index($r, $u)
        ));
        $router->map(['GET', 'POST'], '/billing', $this->guard(
            fn (Request $r, CurrentUser $u): Response => (new BillingController(
                $this->view,
                new BillingService($this->pdo(), new PdoInvoiceRepository($this->pdo()), $this->logger)
            ))->index($r, $u)
        ));
        $router->get('/reports', $this->guard(
            fn (Request $r, CurrentUser $u): Response => (new ReportController(
                $this->view,
                new RevenueReportService(new PdoReportRepository($this->pdo()))
            ))->index($r, $u)
        ));

        return $router;
    }

    /**
     * Session guard (legacy AppController::requireLogin()).
     *
     * @param callable(Request, CurrentUser): Response $handler
     * @return Closure(Request): Response
     */
    private function guard(callable $handler): Closure
    {
        return function (Request $request) use ($handler): Response {
            $user = CurrentUser::fromSession($this->session);
            if ($user === null) {
                return Response::redirect('/login');
            }

            return $handler($request, $user);
        };
    }

    private function patientService(): PatientSearchService
    {
        return new PatientSearchService(new PdoPatientRepository($this->pdo()), $this->logger);
    }

    private function pdo(): PDO
    {
        return $this->pdo ??= ConnectionFactory::shared();
    }
}
