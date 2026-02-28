<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('env')) {
    function env($key, $default = null) {
        if (isset($_ENV[$key])) {
            $value = $_ENV[$key];
        } else if (isset($_SERVER[$key])) {
            $value = $_SERVER[$key];
        } else {
            $value = getenv($key);
            if ($value === false) {
                return $default;
            }
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }

        return $value;
    }
}

function load_dotenv() {
    try {
        $repository = \Dotenv\Repository\RepositoryBuilder::createWithNoAdapters()
            ->addAdapter(\Dotenv\Repository\Adapter\EnvConstAdapter::class)
            ->addAdapter(\Dotenv\Repository\Adapter\ServerConstAdapter::class)
            ->addAdapter(\Dotenv\Repository\Adapter\PutenvAdapter::class)
            ->immutable()
            ->make();

        $dotenv = \Dotenv\Dotenv::create($repository, FCPATH);
        $dotenv->load();
    } catch (\Exception $e) {
        die('Error loading .env file: '.$e->getMessage());
    }
}
