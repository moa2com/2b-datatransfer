<?php

namespace App\Controllers;

use App\Core\Config;

/**
 * Homepage Controller
 * Responsible for rendering main page
 */
class HomeController
{
    public function __construct(
        private Config $config
    ) {}

    /**
     * Show homepage
     */
    public function index(): void
    {
        // Pass config to view
        $appConfig = $this->config->get('app.app');

        require dirname(__DIR__) . '/Views/home.php';
    }
}
