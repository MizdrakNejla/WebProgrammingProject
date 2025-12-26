<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL ^ (E_NOTICE | E_DEPRECATED));

class Config
{
    public static function DB_NAME()
    {
        return Config::get_env("DB_NAME", "defaultdb");
    }
    
    public static function DB_PORT()
    {
        $port = Config::get_env("DB_PORT", "25060");
        return (int)$port;
    }
    
    public static function DB_USER()
    {
        return Config::get_env("DB_USER", "doadmin");
    }
    
    public static function DB_PASSWORD()
    {
        return Config::get_env("DB_PASSWORD", "AVNS_tI_lk8I5V8j5JCx9H7i");
    }
    
    public static function DB_HOST()
    {
        return Config::get_env("DB_HOST", "db-mysql-fra1-51203-do-user-30684931-0.l.db.ondigitalocean.com");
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