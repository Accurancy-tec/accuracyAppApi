<?php

// Regras do telefone (dado pessoal opcional). Funções puras, sem banco.

function telefoneSomenteDigitos(string $valor): ?string
{
    $digitos = preg_replace("/\D+/", "", $valor);

    if ($digitos === "") {
        return "";
    }

    if (strlen($digitos) > 11 && str_starts_with($digitos, "55")) {
        $digitos = substr($digitos, 2);
    }

    if (!preg_match('/^[1-9]{2}\d{8,9}$/', $digitos)) {
        return null;
    }

    return $digitos;
}

function formatarTelefone(?string $digitos): ?string
{
    $digitos = preg_replace("/\D+/", "", (string) $digitos);

    if (strlen($digitos) === 11) {
        return sprintf("(%s) %s-%s", substr($digitos, 0, 2), substr($digitos, 2, 5), substr($digitos, 7));
    }

    if (strlen($digitos) === 10) {
        return sprintf("(%s) %s-%s", substr($digitos, 0, 2), substr($digitos, 2, 4), substr($digitos, 6));
    }

    return $digitos === "" ? null : $digitos;
}
