<?php
/**
 * Página de testes do formulário de inscrição do PPGCA.
 *
 * Reutiliza integralmente o formulário de produção, mas consulta o período
 * independente configurado para testes.
 *
 * @package Institutional_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fafar_ppgca_schedule_context = 'test';
require get_stylesheet_directory() . '/page-inscricao-ppgca.php';
