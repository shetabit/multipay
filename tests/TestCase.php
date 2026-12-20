<?php

namespace Shetabit\Multipay\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Shetabit\Multipay\Tests\Drivers\BarDriver;

class TestCase extends BaseTestCase
{
    private array $config = [];

    /**
     * The super globals the test started with.
     *
     * @var array{get: array, post: array}
     */
    private array $superGlobals = ['get' => [], 'post' => []];

    protected function setUp() : void
    {
        parent::setUp();

        $this->superGlobals = ['get' => $_GET, 'post' => $_POST];
        $this->environmentSetUp();
    }

    protected function tearDown() : void
    {
        $_GET = $this->superGlobals['get'];
        $_POST = $this->superGlobals['post'];

        parent::tearDown();
    }

    protected function config() : array
    {
        return $this->config;
    }

    /**
     * Pretend the gateway called back with the given data, in the super globals like PHP-FPM.
     */
    protected function fakeRequest(array $input) : void
    {
        $_GET = $input;
        $_POST = $input;
    }

    private function environmentSetUp(): void
    {
        $this->config = $this->loadConfig();

        $this->config['map']['bar'] = BarDriver::class;
        $this->config['drivers']['bar'] = [
            'callback' => '/callback'
        ];
    }

    private function loadConfig() : array
    {
        return require(__DIR__.'/../config/payment.php');
    }
}
