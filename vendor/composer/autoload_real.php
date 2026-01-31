<?php

class ComposerAutoloaderInitxxx
{
    private static $loader;

    public static function getLoader()
    {
        if (null !== self::$loader) {
            return self::$loader;
        }

        $map = array(
            'Illuminate\\' => array(__DIR__ . '/../laravel/framework/src/Illuminate'),
            'Laravel\\' => array(__DIR__ . '/../laravel'),
            'Symfony\\' => array(__DIR__ . '/../symfony'),
            'App\\' => array(__DIR__ . '/../../app'),
        );

        self::$loader = new ComposerClassLoader($map);
        self::$loader->register();

        return self::$loader;
    }
}

class ComposerClassLoader
{
    private $map;

    public function __construct($map)
    {
        $this->map = $map;
    }

    public function register()
    {
        spl_autoload_register(array($this, 'loadClass'));
    }

    public function loadClass($class)
    {
        $prefix = explode('\\', $class)[0];
        if (isset($this->map[$prefix . '\\'])) {
            foreach ($this->map[$prefix . '\\'] as $path) {
                $file = $path . '/' . str_replace('\\', '/', substr($class, strlen($prefix) + 1)) . '.php';
                if (file_exists($file)) {
                    require $file;
                    return true;
                }
            }
        }
        return false;
    }
}
