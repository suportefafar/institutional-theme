<?php
/** Verifica as regras condicionais do formulário PPGMAF. */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
function add_action( ...$args ) {}
function wp_date( $format ) { return ( new DateTimeImmutable( '2027-06-01' ) )->format( $format ); }
require dirname( __DIR__ ) . '/inc/modules/ppgmaf.php';
function assert_rule( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
$base = array( 'Nacionalidade' => 'Brasileiro', 'Sexo' => 'Masculino', 'DataDeNascimento' => '1982-12-31', 'NivelDaVaga' => 'Mestrado', 'TipoDaVaga' => 'Ampla concorrência' );
$files = fafar_ppgmaf_required_files( $base );
assert_rule( in_array( 'ArquivoComprovanteMilitar', $files, true ), '45 anos exige quitação militar.' );
assert_rule( in_array( 'ArquivoPreProjeto', $files, true ) && in_array( 'ArquivoTabelaPontuacaoCurriculo', $files, true ), 'Documentos do mestrado ausentes.' );
$base['DataDeNascimento'] = '1981-12-31';
assert_rule( ! in_array( 'ArquivoComprovanteMilitar', fafar_ppgmaf_required_files( $base ), true ), 'Quem completa 46 anos está dispensado.' );
$base['Nacionalidade'] = 'Estrangeiro'; $base['DataDeNascimento'] = '2000-01-01'; $base['NivelDaVaga'] = 'Doutorado'; $base['TipoDaVaga'] = 'Pessoas indígenas';
$files = fafar_ppgmaf_required_files( $base );
foreach ( array( 'ArquivoProjetoTeseCapa', 'ArquivoProjetoTese', 'ArquivoAutorreconhecimentoIndigena', 'ArquivoComprovantePertencimentoIndigena' ) as $field ) { assert_rule( in_array( $field, $files, true ), 'Documento ausente: ' . $field ); }
foreach ( array( 'ArquivoComprovanteMilitar', 'ArquivoCertidaoQuitacaoEleitoral', 'ArquivoExameLinguaInglesa', 'ArquivoComprovanteResidencia' ) as $field ) { assert_rule( ! in_array( $field, $files, true ), 'Documento indevido: ' . $field ); }
assert_rule( in_array( 'Passaporte', fafar_ppgmaf_required_fields( $base ), true ) && ! in_array( 'CPF', fafar_ppgmaf_required_fields( $base ), true ), 'Campos de estrangeiro inválidos.' );
$base['TipoDaVaga'] = 'Pessoas trans e travestis';
assert_rule( in_array( 'ArquivoDocumentoNomeSocial', fafar_ppgmaf_required_files( $base ), true ), 'Documento de nome social ausente.' );
echo "Regras condicionais PPGMAF: OK\n";
