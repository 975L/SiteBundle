<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class RouteAccessTest extends FunctionalTestCase
{
    private KernelBrowser $client;

    public function setUp(): void
    {
        // Authenticated as admin to exercise role-gated controller logic and stay safe under "site-maintenance" (FunctionalTestCase)
        $this->client = $this->createAuthenticatedClient();
    }

    // Checks an URL matching no route at all still 404s (distinct from page_display's "route matched, entity missing" 404)
    public function testInexistingUrlReturns404(): void
    {
        $this->client->request('GET', '/inexisting-page');
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    // Checks no route crashes for an authenticated request; /management and content are checked more strictly by other tests
    public function testNoRouteCrashes(): void
    {
        $router = static::getContainer()->get('router');
        $routes = $router->getRouteCollection();
        $failures = [];

        foreach ($routes as $name => $route) {
            if (str_starts_with($route->getPath(), '/management')) {
                continue;
            }

            $method = $route->getMethods()[0] ?? 'GET';
            $url = preg_replace('#\{[^}]+\}#', '1', $route->getPath());

            // Re-authenticates before every request, as a previous route (app_logout) may log out and fail later ones under maintenance
            $this->client->loginUser($this->authenticatedUser);
            $this->client->request($method, $url);
            $status = $this->client->getResponse()->getStatusCode();
            if ($status >= 500) {
                $failures[] = sprintf('%s %s (route "%s") -> %d', $method, $url, $name, $status);
            }
        }

        $this->assertGreaterThan(0, \count($routes), 'Aucune route enregistrée');
        $this->assertEmpty($failures, implode("\n", $failures));
    }
}
