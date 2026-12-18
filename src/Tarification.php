<?php 
namespace Bungalows;



class Tarification{
    public static function pctLongueDuree(int $nbNuits): int
{
    if ($nbNuits >= 14) {
        return 15;
    }
    if ($nbNuits >= 7) {
        return 10;
    }
    return 0;
}
}

?>