<?php

class database{
    private static $conn = null; 
    public static function connect(){
        if (self::$conn == null){
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            self::$conn = new mysqli('localhost','root','','proyek_uts');
            self::$conn->set_charset('utf8mb4');
        }
        return self::$conn;
    }
}