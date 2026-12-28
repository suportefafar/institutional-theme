<?php
/**
 * Lista de candidatos inscritos no PPGMAF.
 *
 * @package Institutional_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) {
	auth_redirect();
	exit;
}

if ( ! current_user_can( 'view_ppgmaf_candidates' ) ) { wp_die( 'Acesso negado.', '', array( 'response' => 403 ) ); }

$schedule_save_result = fafar_ppgmaf_save_registration_schedules_from_request();
$schedules             = fafar_ppgmaf_registration_schedules();
$schedule_states       = array(
	'production' => fafar_ppgmaf_registration_schedule_state( 'production' ),
	'test'       => fafar_ppgmaf_registration_schedule_state( 'test' ),
);
$schedule_labels       = array(
	'disabled'       => 'Desativado',
	'not_configured' => 'Sem período configurado',
	'scheduled'      => 'Agendado',
	'upcoming'       => 'Abre em breve',
	'open'           => 'Ativo agora',
	'closed'         => 'Encerrado',
);

$candidates_style_path = get_stylesheet_directory() . '/assets/css/candidatos.css';
wp_enqueue_style(
	'fafar-candidatos-ppgmaf',
	get_stylesheet_directory_uri() . '/assets/css/candidatos.css',
	array( 'fafar-theme' ),
	file_exists( $candidates_style_path ) ? filemtime( $candidates_style_path ) : '1.0.0'
);

if ( fafar_ppgmaf_can_manage_schedules() ) {
	$schedule_script_path = get_stylesheet_directory() . '/assets/js/candidatos-ppgmaf.js';
	wp_enqueue_script(
		'fafar-candidatos-ppgmaf',
		get_stylesheet_directory_uri() . '/assets/js/candidatos-ppgmaf.js',
		array(),
		file_exists( $schedule_script_path ) ? filemtime( $schedule_script_path ) : '1.0.0',
		true
	);
}

$candidates = new WP_Query(
	array(
		'post_type'      => 'ppgmaf_candidato',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$candidate_labels = array(
	'Edital' => 'Edital',
	'Nacionalidade' => 'Nacionalidade',
	'LinhaPesquisa' => 'Linha de pesquisa',
	'NomeSocial' => 'Nome social',
	'Pais' => 'País',
	'NomeMae' => 'Nome da mãe',
	'NomePai' => 'Nome do pai',
	'Deficiencia' => 'Deficiência',
	'NivelDaVaga'       => 'Nível da vaga',
	'TipoDaVaga'        => 'Tipo de vaga',
	'NomeCompleto'      => 'Nome completo',
	'DataDeNascimento'  => 'Data de nascimento',
	'Email'             => 'E-mail',
	'Sexo'              => 'Sexo',
	'Telefone'          => 'Telefone',
	'Naturalidade'      => 'Naturalidade',
	'Raca'              => 'Raça',
	'CPF'               => 'CPF',
	'RG'                => 'RG',
	'OrgaoEmissorRG'    => 'Órgão emissor do RG',
	'Passaporte'        => 'Passaporte',
	'CEP'               => 'CEP',
	'Logradouro'        => 'Logradouro',
	'NumeroResidencia'  => 'Número',
	'ComplementoResidencia' => 'Complemento',
	'Bairro'            => 'Bairro',
	'Cidade'            => 'Cidade',
	'Estado'            => 'Estado',
);

$document_labels = array(
	'ArquivoFormularioInscricao'             => 'Formulário de inscrição preenchido e assinado',
	'ArquivoFoto'                            => 'Foto atual 3x4',
	'ArquivoCertidaoNascimentoCasadoSeparacao' => 'Certidão de nascimento, casamento ou separação',
	'ArquivoLattes'                          => 'Curriculum vitae ou Curriculum Lattes',
	'ArquivoPublicacoesAtividades'           => 'Comprovantes das publicações/atividades do currículo',
	'ArquivoHistoricoGraduacao'              => 'Histórico escolar da graduação',
	'ArquivoCertidaoQuitacaoEleitoral'       => 'Certidão de quitação eleitoral',
	'ArquivoComprovanteResidencia'           => 'Comprovante de residência',
	'ArquivoTabelaPontuacaoCurriculo'        => 'Tabela de pontuação do currículo',
	'ArquivoComprovanteMilitar'              => 'Comprovante de obrigações militares',
	'ArquivoIdentidade'                      => 'Identidade',
	'ArquivoCPF'                             => 'CPF (documento)',
	'ArquivoPassaporte'                      => 'Passaporte (documento)',
	'ArquivoProficienciaPortugues'           => 'Comprovação de proficiência em língua portuguesa',
	'ArquivoDiplomaGraduacao'                => 'Diploma de graduação',
	'ArquivoPreProjeto'                      => 'Proposta de projeto de pesquisa',
	'ArquivoProjetoTeseCapa' => 'Projeto de tese — capa',
	'ArquivoProjetoTese'                     => 'Projeto de tese — texto',
	'ArquivoDiplomaMestrado'                 => 'Diploma de mestrado ou ata de defesa',
	'ArquivoHistoricoPosGraduacao'           => 'Histórico escolar da pós-graduação',
	'ArquivoAutodeclaracaoEtnicoRacial'      => 'Autodeclaração étnico-racial',
	'ArquivoAutorreconhecimentoIndigena'     => 'Declaração de autorreconhecimento indígena',
	'ArquivoDeclaracaoLiderancaIndigena'     => 'Declaração de lideranças indígenas',
	'ArquivoDeclaracaoFunai'                 => 'Declaração da Funai ou do Ministério dos Povos Indígenas',
	'ArquivoComprovantePertencimentoIndigena' => 'Comprovante de pertencimento étnico indígena',
	'ArquivoAutorreconhecimentoQuilombola'   => 'Declaração de autorreconhecimento quilombola',
	'ArquivoComprovantePertencimentoQuilombola' => 'Comprovante de pertencimento quilombola',
	'ArquivoAutodeclaracaoTransTravesti'     => 'Autodeclaração como pessoa trans ou travesti',
	'ArquivoDocumentoNomeSocial'             => 'Documento com nome social ou certidão retificada',
	'ArquivoCertidaoInteiroTeor'             => 'Certidão de inteiro teor',
	'ArquivoAutodeclaracaoDeficiente'        => 'Autodeclaração de pessoa com deficiência',
	'ArquivoRelatorioMedico'                 => 'Relatório do profissional de saúde',
	'ArquivoCondicoesEspeciaisProva'         => 'Formulário de condições especiais para a prova',
	'ArquivoExameLinguaInglesa'              => 'Comprovação de proficiência em língua inglesa',
);

get_header();
?>



	<div id="primary" class="content-area">

		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

				<header class="entry-header">
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
				</header>

				<div class="entry-content clear fafar-candidatos-page-content">
					<?php do_action( 'fafar_entry_content_before' ); ?>
					<p class="fafar-candidatos-intro">Esta área é restrita a usuários autenticados e apresenta as inscrições recebidas pelo formulário do PPGMAF.</p>

					<section class="fafar-schedule-section" aria-labelledby="fafar-schedule-title">
						<h2 id="fafar-schedule-title">Períodos e níveis dos formulários de inscrição</h2>
						<p>Habilite mestrado e/ou doutorado e defina a abertura e o fechamento de cada nível. Os prazos são independentes e podem se sobrepor. As datas e os horários usam o fuso <strong><?php echo esc_html( wp_timezone_string() ); ?></strong>. O nível só recebe inscrições se estiver habilitado e dentro do próprio prazo. Deixe as datas vazias ou desmarque o nível para impedir novas inscrições.</p>

						<?php if ( true === $schedule_save_result ) : ?>
							<p class="fafar-schedule-notice is-success" role="status">Períodos e níveis atualizados com sucesso.</p>
						<?php elseif ( is_wp_error( $schedule_save_result ) ) : ?>
							<p class="fafar-schedule-notice is-error" role="alert"><?php echo esc_html( $schedule_save_result->get_error_message() ); ?></p>
						<?php endif; ?>

						<?php if ( fafar_ppgmaf_can_manage_schedules() ) : ?>
							<form class="fafar-schedule-form" method="post" action="">
								<?php wp_nonce_field( 'fafar_ppgmaf_save_schedules', 'fafar_ppgmaf_schedule_nonce' ); ?>
								<input type="hidden" name="fafar_ppgmaf_schedule_action" value="save">
								<input type="hidden" name="fafar_ppgmaf_schedule_format" value="per_level">

								<div class="fafar-schedule-grid">
									<?php
									$schedule_sections = array(
										'production' => array(
											'title' => 'Formulário principal',
											'url'   => home_url( '/inscricao-ppgmaf/' ),
										),
										'test'       => array(
											'title' => 'Formulário de testes',
											'url'   => home_url( '/inscricao-ppgmaf-teste/' ),
										),
									);
									?>
									<?php foreach ( $schedule_sections as $context => $section ) : ?>
										<fieldset class="fafar-schedule-card" data-schedule-context="<?php echo esc_attr( $context ); ?>">
											<legend><?php echo esc_html( $section['title'] ); ?></legend>
											<button class="fafar-schedule-copy" type="button" data-copy-from="<?php echo esc_attr( $context ); ?>" data-copy-to="<?php echo 'production' === $context ? 'test' : 'production'; ?>" hidden><?php echo 'production' === $context ? 'Copiar para o formulário de testes' : 'Copiar para o formulário principal'; ?></button>
											<p class="fafar-schedule-status">Situação: <strong class="is-<?php echo esc_attr( $schedule_states[ $context ]['status'] ); ?>"><?php echo esc_html( $schedule_labels[ $schedule_states[ $context ]['status'] ] ); ?></strong> · <a href="<?php echo esc_url( $section['url'] ); ?>" target="_blank" rel="noopener noreferrer">abrir página</a></p>
											<?php foreach ( fafar_ppgmaf_candidate_levels() as $level ) : ?>
												<?php
												$level_slug = sanitize_key( $level );
												$period = $schedules[ $context ][ $level ];
												$level_state = $schedule_states[ $context ]['levels'][ $level ];
												?>
												<fieldset class="fafar-schedule-level-period">
													<legend><?php echo esc_html( $level ); ?></legend>
													<label class="fafar-schedule-level-toggle"><input type="checkbox" name="fafar_ppgmaf_schedule[<?php echo esc_attr( $context ); ?>][<?php echo esc_attr( $level ); ?>][enabled]" value="1" <?php checked( $period['enabled'] ); ?>> Habilitar inscrições para <?php echo esc_html( $level ); ?></label>
													<p class="fafar-schedule-status">Situação: <strong class="is-<?php echo esc_attr( $level_state['status'] ); ?>"><?php echo esc_html( $schedule_labels[ $level_state['status'] ] ); ?></strong></p>
													<div class="fafar-schedule-fields">
														<div>
															<label for="fafar-<?php echo esc_attr( $context . '-' . $level_slug ); ?>-opens-at">Abertura de <?php echo esc_html( $level ); ?></label>
															<input id="fafar-<?php echo esc_attr( $context . '-' . $level_slug ); ?>-opens-at" name="fafar_ppgmaf_schedule[<?php echo esc_attr( $context ); ?>][<?php echo esc_attr( $level ); ?>][opens_at]" type="datetime-local" step="60" value="<?php echo esc_attr( $period['opens_at'] ); ?>">
														</div>
														<div>
															<label for="fafar-<?php echo esc_attr( $context . '-' . $level_slug ); ?>-closes-at">Fechamento de <?php echo esc_html( $level ); ?></label>
															<input id="fafar-<?php echo esc_attr( $context . '-' . $level_slug ); ?>-closes-at" name="fafar_ppgmaf_schedule[<?php echo esc_attr( $context ); ?>][<?php echo esc_attr( $level ); ?>][closes_at]" type="datetime-local" step="60" value="<?php echo esc_attr( $period['closes_at'] ); ?>">
														</div>
													</div>
												</fieldset>
											<?php endforeach; ?>
										</fieldset>
									<?php endforeach; ?>
								</div>

								<p class="fafar-schedule-copy-status" role="status" aria-live="polite" hidden></p>
								<button class="fafar-schedule-submit" type="submit">Salvar configurações</button>
							</form>
						<?php else : ?>
							<p class="fafar-schedule-notice">Sua conta pode consultar as inscrições, mas não pode alterar os períodos e níveis.</p>
						<?php endif; ?>
					</section>

					<?php if ( $candidates->have_posts() ) : ?>
						<p class="fafar-candidatos-count"><strong><?php echo esc_html( $candidates->found_posts ); ?></strong> candidato(s) inscrito(s).</p>
						<div class="fafar-candidatos-accordion">
							<?php while ( $candidates->have_posts() ) : $candidates->the_post(); ?>
								<?php
								$candidate_id   = get_the_ID();
								$candidate_data = get_post_meta( $candidate_id, '_ppgmaf_data', true );
								$documents      = get_post_meta( $candidate_id, '_ppgmaf_documents', true );
								$candidate_data = is_array( $candidate_data ) ? $candidate_data : array();
								$documents      = is_array( $documents ) ? $documents : array();
								$city_state     = trim( ( $candidate_data['Cidade'] ?? '' ) . ( ! empty( $candidate_data['Estado'] ) ? ' / ' . $candidate_data['Estado'] : '' ) );
								?>
								<details class="fafar-candidate-item">
									<summary>
										<span class="fafar-candidate-name"><?php the_title(); ?></span>
										<span class="fafar-candidate-summary"><?php echo esc_html( ( $candidate_data['NivelDaVaga'] ?? '—' ) . ' · ' . ( $city_state ?: 'cidade não informada' ) ); ?></span>
										<span class="fafar-candidate-received-summary">Recebida em <?php echo esc_html( get_the_date( 'd/m/Y H:i' ) ); ?></span>
									</summary>
									<div class="fafar-candidate-panel">
										<section class="fafar-candidate-section">
											<h2>Dados do candidato</h2>
											<dl class="fafar-candidate-data">
												<?php foreach ( $candidate_labels as $field => $label ) : ?>
													<?php if ( array_key_exists( $field, $candidate_data ) ) : ?>
														<dt><?php echo esc_html( $label ); ?></dt>
														<dd>
															<?php if ( 'Email' === $field && is_email( $candidate_data[ $field ] ) ) : ?>
																<a href="mailto:<?php echo esc_attr( $candidate_data[ $field ] ); ?>"><?php echo esc_html( $candidate_data[ $field ] ); ?></a>
															<?php else : ?>
																<?php echo esc_html( $candidate_data[ $field ] ?: '—' ); ?>
															<?php endif; ?>
														</dd>
													<?php endif; ?>
												<?php endforeach; ?>
												<?php foreach ( array_diff_key( $candidate_data, $candidate_labels ) as $field => $value ) : ?>
													<?php if ( is_scalar( $value ) ) : ?>
														<dt><?php echo esc_html( $field ); ?></dt>
														<dd><?php echo esc_html( $value ?: '—' ); ?></dd>
													<?php endif; ?>
												<?php endforeach; ?>
											</dl>
										</section>

										<section class="fafar-candidate-section">
											<h2>Documentos</h2>
                                            <?php if ( $documents ) : ?>
                                                <?php $zip_url = wp_nonce_url( add_query_arg( array( 'action' => 'fafar_ppgmaf_download_all', 'candidate_id' => $candidate_id ), admin_url( 'admin-post.php' ) ), 'fafar_ppgmaf_download_all_' . $candidate_id ); ?>
                                                <p><a href="<?php echo esc_url( $zip_url ); ?>">Baixar todos os documentos desta inscrição (ZIP)</a></p>
                                            <?php endif; ?>
											<div class="fafar-candidate-documents">
												<?php
												$visible_files = fafar_ppgmaf_visible_files( $candidate_data, $documents, (int) get_the_date( 'Y', $candidate_id ) );
												foreach ( array_intersect_key( $document_labels, $visible_files ) as $field => $label ) :
												?>
												<?php $document = isset( $documents[ $field ] ) && is_array( $documents[ $field ] ) && ! empty( $documents[ $field ]['path'] ) && is_file( $documents[ $field ]['path'] ) ? $documents[ $field ] : null; ?>
													<div class="fafar-document-row">
														<span class="fafar-document-label"><?php echo esc_html( $label ); ?></span>
														<?php if ( $document ) : ?>
															<?php
															$download_url = add_query_arg(
																array(
																	'action'       => 'fafar_ppgmaf_download_document',
																	'candidate_id' => $candidate_id,
																	'field'        => $field,
																),
																admin_url( 'admin-post.php' )
															);
															$download_url = wp_nonce_url( $download_url, 'fafar_ppgmaf_download_' . $candidate_id . '_' . $field );
															?>
															<a class="fafar-document-link" href="<?php echo esc_url( $download_url ); ?>" target="_blank" rel="noopener noreferrer">Abrir documento</a>
															<span class="fafar-document-filename"><?php echo esc_html( $document['name'] ?? '' ); ?></span>
														<?php else : ?>
															<span class="fafar-document-missing">Não enviado</span>
														<?php endif; ?>
													</div>
												<?php endforeach; ?>
											</div>
										</section>
									</div>
								</details>
							<?php endwhile; ?>
						</div>
					<?php else : ?>
						<p class="fafar-candidatos-empty">Ainda não há candidatos inscritos.</p>
					<?php endif; ?>

					<?php wp_reset_postdata(); ?>
				</div>

			</article>
		<?php endwhile; ?>

	</div>



<?php get_footer(); ?>
