<?php
/**
 * Página de testes do formulário de inscrição do PPGMAF.
 *
 * Reutiliza integralmente o formulário de produção, mas consulta o período
 * independente configurado para testes.
 *
 * @package Institutional_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fafar_ppgmaf_schedule_context = 'test';
require get_stylesheet_directory() . '/page-inscricao-ppgmaf.php';
