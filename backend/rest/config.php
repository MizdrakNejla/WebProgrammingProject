<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL ^ (E_NOTICE | E_DEPRECATED));

class Config
{
    public static function DB_NAME()
    {
        return Config::get_env("DB_NAME", "casino");
    }
    
    public static function DB_PORT()
    {
        $port = Config::get_env("DB_PORT", 3306);
        return (int)$port;
    }
    
    public static function DB_USER()
    {
        return Config::get_env("DB_USER", "root");
    }
    
    public static function DB_PASSWORD()
    {
        return Config::get_env("DB_PASSWORD", "");
    }
    
    public static function DB_HOST()
    {
        return Config::get_env("DB_HOST", "localhost");
    }
    
    public static function JWT_SECRET()
    {
        return Config::get_env("JWT_SECRET", "casinocasino");
    }
    
    public static function get_env($name, $default)
    {
        $value = getenv($name);
        if ($value !== false) {
            return $value;
        }
        
        if (isset($_ENV[$name]) && trim($_ENV[$name]) !== "") {
            return $_ENV[$name];
        }
        
        return $default;
    }
}
?>