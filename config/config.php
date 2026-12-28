<?php
const BASE_URL = '/morgue';
const NOME_SISTEMA = 'Casa Mortuária';
const SUBTITULO_SISTEMA = 'Demo';

function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}
