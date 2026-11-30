<?php

// Regras do telefone (dado pessoal opcional). Funções puras, sem banco.

/**
 * Telefone brasileiro com DDD, só dígitos (10 ou 11), como é guardado no banco.
 * Devolve "" quando não foi informado e null quando é inválido. Aceita o +55 na frente.
 */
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

/** (11) 91234-5678 ou (11) 3123-4567 a partir dos dígitos guardados. */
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
