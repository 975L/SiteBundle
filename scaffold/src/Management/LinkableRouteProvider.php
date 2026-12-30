<?php

namespace App\Management;

use c975L\ConfigBundle\Management\LinkableRouteProviderInterface;

// Exposes auth routes (login, logout, register, forgot password) for menus, only those without required parameters
class LinkableRouteProvider implements LinkableRouteProviderInterface
{
    public function getLinkableRoutes(): array
    {
        return [
            'app_login' => [
                'label' => 'label.login',
                'translation_domain' => 'site',
            ],
        ];
    }
}
