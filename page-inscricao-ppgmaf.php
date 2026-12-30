<?php
/**
 * Formulário de inscrição do PPGMAF.
 *
 * Este arquivo também é reutilizado pela página /inscricao-ppgmaf-teste/.
 * O contexto informado pelo template define qual período controla a página.
 *
 * @package Institutional_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fafar_ppgmaf_schedule_context = isset( $fafar_ppgmaf_schedule_context ) && 'test' === $fafar_ppgmaf_schedule_context ? 'test' : 'production';
$fafar_ppgmaf_schedule_state   = fafar_ppgmaf_registration_schedule_state( $fafar_ppgmaf_schedule_context );
$fafar_ppgmaf_form_is_open     = 'open' === $fafar_ppgmaf_schedule_state['status'];
$form_style_path              = get_stylesheet_directory() . '/assets/css/inscricao.css';
$form_script_path             = get_stylesheet_directory() . '/assets/js/inscricao-ppgmaf.js';

$ppgmaf_documents_url = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/docs/ppgmaf/';
$ppgmaf_uploads_url   = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/docs/ppgmaf/';

nocache_headers();

wp_enqueue_style(
	'fafar-inscricao-ppgmaf',
	get_stylesheet_directory_uri() . '/assets/css/inscricao.css',
	array( 'fafar-theme' ),
	file_exists( $form_style_path ) ? filemtime( $form_style_path ) : '1.0.0'
);
if ( $fafar_ppgmaf_form_is_open ) {
	wp_enqueue_script(
		'fafar-inscricao-ppgmaf',
		get_stylesheet_directory_uri() . '/assets/js/inscricao-ppgmaf.js',
		array(),
		file_exists( $form_script_path ) ? filemtime( $form_script_path ) : '1.0.0',
		true
	);
	wp_localize_script(
		'fafar-inscricao-ppgmaf',
		'fafarPpgmafConfig',
		array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( 'ppgmaf_form_' . $fafar_ppgmaf_schedule_context ),
			'scheduleContext'  => $fafar_ppgmaf_schedule_context,
			'uploadTimeoutMs'  => 120000,
			'submitTimeoutMs'  => 60000,
		)
	);
}

get_header();
?>



	<div id="primary" class="content-area">

		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

				<header class="entry-header">
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
				</header>

				<div class="entry-content clear fafar-inscricao-page-content">
					<?php do_action( 'fafar_entry_content_before' ); ?>
					<?php if ( $fafar_ppgmaf_form_is_open ) : ?>
					<form class="fafar-inscricao-form" id="fafar-inscricao-ppgmaf" data-current-year="<?php echo esc_attr( wp_date( 'Y' ) ); ?>" action="" method="post" enctype="multipart/form-data" novalidate>
						<p class="fafar-form-intro">Preencha os dados abaixo e anexe os documentos solicitados. Os arquivos são enviados individualmente antes da inscrição. Os campos marcados com <span aria-hidden="true">*</span> são obrigatórios.</p>

						<fieldset class="fafar-form-section">
							<legend>Vaga</legend>

							<div class="fafar-field"><span class="fafar-label">Edital *</span><div class="fafar-choice-list fafar-choice-list--inline"><label><input type="radio" name="Edital" value="Regular" checked required> Regular</label> <label><input type="radio" name="Edital" value="Suplementar" required> Suplementar</label></div></div>
							<div class="fafar-field">
								<span class="fafar-label">Nível da vaga <span aria-hidden="true">*</span></span>
								<div class="fafar-choice-list fafar-choice-list--inline">
									<?php foreach ( $fafar_ppgmaf_schedule_state['open_levels'] as $level_index => $level ) : ?>
										<label class="fafar-choice"><input type="radio" name="NivelDaVaga" value="<?php echo esc_attr( $level ); ?>" <?php checked( 0 === $level_index ); ?> required> <span><?php echo esc_html( $level ); ?></span></label>
									<?php endforeach; ?>
								</div>
							</div>

							<div class="fafar-field">
								<span class="fafar-label">Tipo de vaga <span aria-hidden="true">*</span></span>
								<div class="fafar-choice-list">
									<label class="fafar-choice" data-vacancy-edital="Regular"><input type="radio" name="TipoDaVaga" value="Ampla concorrência" checked required> <span>Ampla concorrência</span></label>

									<label class="fafar-choice" data-vacancy-edital="Regular"><input type="radio" name="TipoDaVaga" value="Reserva para autodeclarados negros" required> <span>Reserva para autodeclarados negros</span></label>
									<label class="fafar-choice" data-vacancy-edital="Suplementar"><input type="radio" name="TipoDaVaga" value="Pessoas indígenas" required> <span>Pessoas indígenas</span></label>
									<label class="fafar-choice" data-vacancy-edital="Suplementar"><input type="radio" name="TipoDaVaga" value="Pessoas quilombolas" required> <span>Pessoas quilombolas</span></label>
									<label class="fafar-choice" data-vacancy-edital="Suplementar"><input type="radio" name="TipoDaVaga" value="Pessoas trans e travestis" required> <span>Pessoas trans e travestis</span></label>
									<label class="fafar-choice" data-vacancy-edital="Suplementar"><input type="radio" name="TipoDaVaga" value="Pessoas com deficiência" required> <span>Pessoas com deficiência</span></label>
								</div>
							</div>
						</fieldset>

						<fieldset class="fafar-form-section">
							<legend>Dados pessoais</legend><div class="fafar-field"><span class="fafar-label">Nacionalidade *</span><label><input type="radio" name="Nacionalidade" value="Brasileiro" checked required> Brasileiro(a)</label> <label><input type="radio" name="Nacionalidade" value="Estrangeiro" required> Estrangeiro(a)</label></div><div class="fafar-field"><label for="LinhaPesquisa">Linha de pesquisa *</label><select id="LinhaPesquisa" name="LinhaPesquisa" required><option value="">Selecione</option><option>Assistência Farmacêutica</option><option>Farmacoeconomia</option><option>Medicamentos em Populações</option></select></div>
							<div class="fafar-form-grid">
								<div class="fafar-field fafar-field--full">
									<label for="NomeCompleto">Nome completo <span aria-hidden="true">*</span></label>
									<input id="NomeCompleto" name="NomeCompleto" type="text" autocomplete="name" required>
								</div>
								<div class="fafar-field"><label for="NomeSocial">Nome social (opcional)</label><input id="NomeSocial" name="NomeSocial" type="text"></div><div class="fafar-field"><label for="Pais">País *</label><input id="Pais" name="Pais" required></div><div class="fafar-field"><label for="NomeMae">Nome da mãe *</label><input id="NomeMae" name="NomeMae" required></div><div class="fafar-field"><label for="NomePai">Nome do pai *</label><input id="NomePai" name="NomePai" required></div><div class="fafar-field"><label for="Deficiencia">Possui deficiência? Se sim, qual?</label><input id="Deficiencia" name="Deficiencia"></div>
								<div class="fafar-field">
									<label for="DataDeNascimento">Data de nascimento <span aria-hidden="true">*</span></label>
									<input id="DataDeNascimento" name="DataDeNascimento" type="date" min="1900-01-01" required>
								</div>
								<div class="fafar-field">
									<label for="Email">E-mail <span aria-hidden="true">*</span></label>
									<p class="fafar-help">Dê preferência a um endereço Gmail.</p><input id="Email" name="Email" type="email" autocomplete="email" required>
								</div>
								<div class="fafar-field">
									<p class="fafar-help">Para brasileiros do sexo masculino, é exigida quitação militar, exceto para quem completa 46 anos ou mais no ano da inscrição.</p><span class="fafar-label">Sexo <span aria-hidden="true">*</span></span>
									<div class="fafar-choice-list fafar-choice-list--inline">
										<label class="fafar-choice"><input type="radio" name="Sexo" value="Feminino" checked required> <span>Feminino</span></label>
										<label class="fafar-choice"><input type="radio" name="Sexo" value="Masculino" required> <span>Masculino</span></label>
									</div>
								</div>
								<div class="fafar-field">
									<label for="Telefone">Telefone <span aria-hidden="true">*</span></label>
									<input id="Telefone" name="Telefone" type="tel" inputmode="tel" autocomplete="off" data-fafar-mask="telefone" placeholder="" required>
								</div>
								<div class="fafar-field">
									<label for="Naturalidade">Naturalidade <span aria-hidden="true">*</span></label>
									<input id="Naturalidade" name="Naturalidade" type="text" required>
								</div>
								<div class="fafar-field">
									<label for="Raca">Raça <span aria-hidden="true">*</span></label>
									<select id="Raca" name="Raca" required>
										<option value="Não Desejo Declarar">Não Desejo Declarar</option>
										<option value="Amarela">Amarela</option>
										<option value="Branca">Branca</option>
										<option value="Indígena">Indígena</option>
										<option value="Parda">Parda</option>
										<option value="Preta">Preta</option>
									</select>
								</div>
							</div>

							<div class="fafar-form-grid">
								<div class="fafar-field"><label for="CPF">CPF <span aria-hidden="true">*</span></label><input id="CPF" name="CPF" type="text" inputmode="numeric" autocomplete="off" data-fafar-mask="cpf" data-optional-estrangeiro required></div>
								<div class="fafar-field"><label for="RG">RG (opcional)</label><input id="RG" name="RG" type="text"></div>
								<div class="fafar-field"><label for="OrgaoEmissorRG">Órgão emissor do RG (opcional)</label><input id="OrgaoEmissorRG" name="OrgaoEmissorRG" type="text"></div>
							</div>

							<div class="fafar-conditional" data-condition="estrangeiro" hidden>
								<div class="fafar-field"><label for="Passaporte">Passaporte <span aria-hidden="true">*</span></label><input id="Passaporte" name="Passaporte" type="text" data-required="true"></div>
							</div>
						</fieldset>

						<fieldset class="fafar-form-section">
							<legend>Endereço</legend>
							<div class="fafar-form-grid">
								<div class="fafar-field"><label for="CEP">CEP <span aria-hidden="true" data-required-marker>*</span></label><input id="CEP" name="CEP" type="text" inputmode="numeric" autocomplete="postal-code" data-fafar-mask="cep" data-optional-estrangeiro required></div>
								<div class="fafar-field fafar-field--wide"><label for="Logradouro">Logradouro <span aria-hidden="true">*</span></label><input id="Logradouro" name="Logradouro" type="text" autocomplete="street-address" required></div>
								<div class="fafar-field"><label for="NumeroResidencia">Número <span aria-hidden="true">*</span></label><input id="NumeroResidencia" name="NumeroResidencia" type="number" min="0" required></div>
								<div class="fafar-field"><label for="ComplementoResidencia">Complemento</label><input id="ComplementoResidencia" name="ComplementoResidencia" type="text"></div>
								<div class="fafar-field"><label for="Bairro">Bairro <span aria-hidden="true">*</span></label><input id="Bairro" name="Bairro" type="text" required></div>
								<div class="fafar-field"><label for="Cidade">Cidade <span aria-hidden="true">*</span></label><input id="Cidade" name="Cidade" type="text" required></div>
								<div class="fafar-field fafar-conditional" data-condition="brasileiro" hidden><label for="Estado">Estado <span aria-hidden="true">*</span></label><select id="Estado" name="Estado" autocomplete="address-level1" data-required="true"><option value="">Selecione</option><?php foreach ( fafar_ppgmaf_brazilian_states() as $uf => $state_name ) : ?><option value="<?php echo esc_attr( $uf ); ?>"><?php echo esc_html( $uf . ' — ' . $state_name ); ?></option><?php endforeach; ?></select></div>
							</div>
						</fieldset>

						<fieldset class="fafar-form-section fafar-documentation">
							<legend>Documentação</legend>
							<p class="fafar-help">Tamanho máximo: 15 MB por arquivo. Baixe os modelos pelos links, preencha e assine os documentos e envie-os em PDF.</p>

							<div class="fafar-file-grid">
                                <div class="fafar-file-field"><label for="ArquivoTabelaPontuacaoCurriculo">BAREMA preenchido com comprovantes *</label><input id="ArquivoTabelaPontuacaoCurriculo" name="ArquivoTabelaPontuacaoCurriculo" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
                                <div class="fafar-file-field"><label for="ArquivoFormularioInscricao">Formulário de inscrição *</label><input id="ArquivoFormularioInscricao" name="ArquivoFormularioInscricao" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
                                <div class="fafar-file-field"><label for="ArquivoIdentidade">Documento oficial de identidade com foto *</label><input id="ArquivoIdentidade" name="ArquivoIdentidade" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
                                <div class="fafar-file-field"><label for="ArquivoCPF">CPF (opcional)</label><input id="ArquivoCPF" name="ArquivoCPF" type="file" accept=".pdf,application/pdf" data-max-size="15728640"></div>
								<div class="fafar-file-field"><label for="ArquivoCertidaoNascimentoCasadoSeparacao">Cópia da certidão de nascimento, casamento ou separação <span aria-hidden="true">*</span></label><input id="ArquivoCertidaoNascimentoCasadoSeparacao" name="ArquivoCertidaoNascimentoCasadoSeparacao" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
								<div class="fafar-file-field"><label for="ArquivoLattes">Curriculum vitae, modelo Lattes (modelo da <a href="http://lattes.cnpq.br/" target="_blank" rel="noopener noreferrer">Plataforma Lattes/CNPq</a>) <span aria-hidden="true">*</span></label><input id="ArquivoLattes" name="ArquivoLattes" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
								<div class="fafar-file-field"><label for="ArquivoHistoricoGraduacao">Histórico escolar do curso de graduação <span aria-hidden="true">*</span></label><input id="ArquivoHistoricoGraduacao" name="ArquivoHistoricoGraduacao" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
								<div class="fafar-file-field fafar-conditional" data-condition="brasileiro" hidden><label for="ArquivoCertidaoQuitacaoEleitoral">Cópia da certidão de quitação eleitoral a ser <a href="https://www.tse.jus.br/eleitor/certidoes/certidao-de-quitacao-eleitoral" target="_blank" rel="noopener noreferrer">obtida aqui</a> <span aria-hidden="true" data-required-marker>*</span></label><input id="ArquivoCertidaoQuitacaoEleitoral" name="ArquivoCertidaoQuitacaoEleitoral" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-optional-estrangeiro required></div>
								<div class="fafar-file-field"><label for="ArquivoComprovanteResidencia">Cópia do comprovante de endereço <span aria-hidden="true" data-required-marker>*</span></label><input id="ArquivoComprovanteResidencia" name="ArquivoComprovanteResidencia" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-optional-estrangeiro required></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="militar" hidden>
								<div class="fafar-file-field"><label for="ArquivoComprovanteMilitar">Comprovante de estar em dia com as obrigações militares, no caso de brasileiro e do sexo masculino. <span aria-hidden="true">*</span></label><input id="ArquivoComprovanteMilitar" name="ArquivoComprovanteMilitar" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>


							<div class="fafar-conditional fafar-file-grid" data-condition="arquivos-estrangeiro" hidden>
							</div>

							<div class="fafar-file-grid">
								<div class="fafar-file-field"><label for="ArquivoDiplomaGraduacao">Cópia, frente e verso em arquivo único, do diploma de graduação<span data-condition="brasileiro" hidden> reconhecido pelo MEC</span> <span aria-hidden="true">*</span></label><input id="ArquivoDiplomaGraduacao" name="ArquivoDiplomaGraduacao" type="file" accept=".pdf,application/pdf" data-max-size="15728640" required></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="mestrado" hidden>
								<div class="fafar-file-field"><label for="ArquivoPreProjeto">Proposta de projeto de pesquisa <span aria-hidden="true">*</span></label><input id="ArquivoPreProjeto" name="ArquivoPreProjeto" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="doutorado" hidden>
<div class="fafar-file-field"><label for="ArquivoProjetoTeseCapa">Projeto de tese — capa *</label><input id="ArquivoProjetoTeseCapa" name="ArquivoProjetoTeseCapa" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoProjetoTese">Projeto de tese — texto <span aria-hidden="true">*</span></label><input id="ArquivoProjetoTese" name="ArquivoProjetoTese" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="edital-regular" hidden>
								<div class="fafar-file-field"><label for="ArquivoAutodeclaracaoEtnicoRacial"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/Negro-Autodeclaracao-Etnico-Racial.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Formulário</a> de autodeclaração étnico-racial preenchido <span aria-hidden="true">*</span></label><input id="ArquivoAutodeclaracaoEtnicoRacial" name="ArquivoAutodeclaracaoEtnicoRacial" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="indigenas" hidden>
								<div class="fafar-file-field"><label for="ArquivoAutorreconhecimentoIndigena"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/Indigena-Declaracao-de-Autorreconhecimento.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Formulário</a> de autorreconhecimento indígena <span aria-hidden="true">*</span></label><input id="ArquivoAutorreconhecimentoIndigena" name="ArquivoAutorreconhecimentoIndigena" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoComprovantePertencimentoIndigena">Documentação que comprove o pertencimento étnico *</label><input id="ArquivoComprovantePertencimentoIndigena" name="ArquivoComprovantePertencimentoIndigena" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="quilombolas" hidden>
								<div class="fafar-file-field"><label for="ArquivoAutorreconhecimentoQuilombola"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/Quilombola-Declaracao-de-Autorreconhecimento.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Modelo</a> de declaração de autorreconhecimento quilombola <span aria-hidden="true">*</span></label><input id="ArquivoAutorreconhecimentoQuilombola" name="ArquivoAutorreconhecimentoQuilombola" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoComprovantePertencimentoQuilombola"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/Quilombola-Declaracao-de-Liderancas.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Modelo de declaração de lideranças</a> (ou certificação da Fundação Cultural Palmares) para comprovar o pertencimento quilombola <span aria-hidden="true">*</span></label><input id="ArquivoComprovantePertencimentoQuilombola" name="ArquivoComprovantePertencimentoQuilombola" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="trans-travestis" hidden>
								<div class="fafar-file-field"><label for="ArquivoAutodeclaracaoTransTravesti"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/Trans-e-Travestis-Autodeclaracao.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Modelo</a> de autodeclaração como pessoa trans ou travesti com carta descritiva e fundamentada <span aria-hidden="true">*</span></label><input id="ArquivoAutodeclaracaoTransTravesti" name="ArquivoAutodeclaracaoTransTravesti" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoDocumentoNomeSocial">RG com nome social ou certidão de nascimento retificada acompanhada da certidão de inteiro teor *</label><input id="ArquivoDocumentoNomeSocial" name="ArquivoDocumentoNomeSocial" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
							</div>

							<div class="fafar-conditional fafar-file-grid" data-condition="pcds" hidden>
								<div class="fafar-file-field"><label for="ArquivoAutodeclaracaoDeficiente"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/PCD-Autodeclaracao-de-Pessoa-Com-Deficiencia.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Formulário</a> de autodeclaração de pessoa com deficiência <span aria-hidden="true">*</span></label><input id="ArquivoAutodeclaracaoDeficiente" name="ArquivoAutodeclaracaoDeficiente" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoRelatorioMedico"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/PCD-Modelo-de-Reatorio-do-Profissional-de-Saude.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Relatório</a> do profissional de saúde (enviar em PDF) <span aria-hidden="true">*</span></label><input id="ArquivoRelatorioMedico" name="ArquivoRelatorioMedico" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-required="true"></div>
								<div class="fafar-file-field"><label for="ArquivoCondicoesEspeciaisProva"><a href="<?php echo esc_url( 'https://www.farmacia.ufmg.br/wp-content/uploads/2026/12/PCD-Formulario-de-solicitacao-de-condicoes-especiais.pdf' ); ?>" target="_blank" rel="noopener noreferrer">Formulário</a> de solicitação de condições especiais para realizar a prova (opcional)</label><input id="ArquivoCondicoesEspeciaisProva" name="ArquivoCondicoesEspeciaisProva" type="file" accept=".pdf,application/pdf" data-max-size="15728640"></div>
							</div>

							<div class="fafar-file-grid">
								<div class="fafar-file-field"><label for="ArquivoExameLinguaInglesa">Comprovação de língua inglesa em nível intermediário ou superior <span data-required-marker>*</span></label><p class="fafar-help">No caso do(a) indígena não possuir o português como língua materna, ele(a) deverá realizar uma prova de proficiência em língua portuguesa (para o mestrado e para o doutorado), e estará dispensado de realizar a prova de outra língua estrangeira. No caso do(a) candidato(a) com deficiência auditiva que possuir libras como primeira língua, ele(a) deverá realizar uma prova de proficiência em língua portuguesa (para o mestrado e para o doutorado), e estará dispensado de realizar a prova de outra língua estrangeira.</p><input id="ArquivoExameLinguaInglesa" name="ArquivoExameLinguaInglesa" type="file" accept=".pdf,application/pdf" data-max-size="15728640" data-optional-estrangeiro required></div>
							</div>
						</fieldset>

						<div class="fafar-form-errors" id="fafar-form-errors" role="alert" aria-labelledby="fafar-form-errors-title" hidden>
							<p id="fafar-form-errors-title"><strong>Verifique os campos com erro:</strong></p>
							<ul id="fafar-form-errors-list"></ul>
						</div>

						<div class="fafar-form-actions">
							<button class="fafar-submit" type="submit" disabled aria-disabled="true">Enviar</button>
							<p class="fafar-form-status" id="fafar-form-status" role="status" aria-live="polite" hidden></p>
						</div>
					</form>
					<?php else : ?>
						<section class="fafar-registration-availability is-<?php echo esc_attr( $fafar_ppgmaf_schedule_state['status'] ); ?>" aria-live="polite">
							<?php if ( 'disabled' === $fafar_ppgmaf_schedule_state['status'] ) : ?>
								<h2>Inscrições indisponíveis</h2>
								<p>Não há vagas abertas para mestrado ou doutorado neste momento.</p>
							<?php elseif ( 'upcoming' === $fafar_ppgmaf_schedule_state['status'] ) : ?>
								<h2>Em breve</h2>
								<p>Em breve as inscrições irão começar. O formulário estará disponível a partir de <time datetime="<?php echo esc_attr( $fafar_ppgmaf_schedule_state['opens_at']->format( DATE_ATOM ) ); ?>"><?php echo esc_html( wp_date( 'd/m/Y \à\s H:i', $fafar_ppgmaf_schedule_state['opens_at']->getTimestamp(), wp_timezone() ) ); ?></time>.</p>
							<?php elseif ( 'scheduled' === $fafar_ppgmaf_schedule_state['status'] ) : ?>
								<h2>Inscrições ainda não abertas</h2>
								<p>O período de inscrições começará em <time datetime="<?php echo esc_attr( $fafar_ppgmaf_schedule_state['opens_at']->format( DATE_ATOM ) ); ?>"><?php echo esc_html( wp_date( 'd/m/Y \à\s H:i', $fafar_ppgmaf_schedule_state['opens_at']->getTimestamp(), wp_timezone() ) ); ?></time>.</p>
							<?php elseif ( 'closed' === $fafar_ppgmaf_schedule_state['status'] ) : ?>
								<h2>Inscrições encerradas</h2>
								<p>O período informado para as inscrições foi encerrado em <time datetime="<?php echo esc_attr( $fafar_ppgmaf_schedule_state['closes_at']->format( DATE_ATOM ) ); ?>"><?php echo esc_html( wp_date( 'd/m/Y \à\s H:i', $fafar_ppgmaf_schedule_state['closes_at']->getTimestamp(), wp_timezone() ) ); ?></time>.</p>
							<?php else : ?>
								<h2>Inscrições indisponíveis</h2>
								<p>O período de inscrições ainda não foi configurado.</p>
							<?php endif; ?>
						</section>
					<?php endif; ?>
				</div>

			</article>
		<?php endwhile; ?>

	</div>



<?php get_footer(); ?>
