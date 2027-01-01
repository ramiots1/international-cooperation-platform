<?php
// Opens and closes the connection to the TDW database (settings in config/config.php).
// Each query opens its own connection and closes it at once (Model::select(), Model::run()...);
// only a transaction keeps one connection open until its commit, because a transaction lives
// inside a single connection.
class Database
{
    public static function connect()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        return new PDO($dsn, DB_USER, DB_PASS, array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // an SQL error stops the page instead of being ignored
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows as array('column' => value)
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements on the MySQL side
        ));
    }

    // PDO closes the connection when no variable points to it any more.
    public static function disconnect(&$pdo)
    {
        $pdo = null;
    }
}
