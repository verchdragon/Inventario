<?php
function numeroALetras($numero) {
    $formatter = [
        0 => "cero", 1 => "uno", 2 => "dos", 3 => "tres", 4 => "cuatro", 5 => "cinco",
        6 => "seis", 7 => "siete", 8 => "ocho", 9 => "nueve", 10 => "diez", 11 => "once",
        12 => "doce", 13 => "trece", 14 => "catorce", 15 => "quince", 16 => "dieciséis",
        17 => "diecisiete", 18 => "dieciocho", 19 => "diecinueve", 20 => "veinte"
    ];

    if ($numero <= 20) {
        return $formatter[$numero];
    }

    if ($numero < 100) {
        $decenas = [
            2 => "veinti", 3 => "treinta", 4 => "cuarenta", 5 => "cincuenta",
            6 => "sesenta", 7 => "setenta", 8 => "ochenta", 9 => "noventa"
        ];
        $d = intval($numero / 10);
        $u = $numero % 10;
        if ($d == 2 && $u > 0) return "veinti" . $formatter[$u];
        return $decenas[$d] . ($u > 0 ? " y " . $formatter[$u] : "");
    }

    if ($numero < 1000) {
        $cientos = [
            1 => "ciento", 2 => "doscientos", 3 => "trescientos",
            4 => "cuatrocientos", 5 => "quinientos", 6 => "seiscientos",
            7 => "setecientos", 8 => "ochocientos", 9 => "novecientos"
        ];
        $c = intval($numero / 100);
        $r = $numero % 100;
        if ($numero == 100) return "cien";
        return $cientos[$c] . ($r > 0 ? " " . numeroALetras($r) : "");
    }

    if ($numero < 1000000) {
        $m = intval($numero / 1000);
        $r = $numero % 1000;
        $mil = $m == 1 ? "mil" : numeroALetras($m) . " mil";
        return $mil . ($r > 0 ? " " . numeroALetras($r) : "");
    }

    return "más de un millón";
}
?>
