<?php
/** Documentação interna dos fluxos do Cemed. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fafar_cemed_documentation_allowed() {
	return is_user_logged_in() && ( current_user_can( 'manage_options' ) || 'cemed' === wp_get_current_user()->user_login );
}

add_action( 'admin_menu', function () {
	if ( fafar_cemed_documentation_allowed() ) {
		add_menu_page( 'Documentação CEMED', 'Documentação CEMED', 'read', 'cemed-documentacao', 'fafar_cemed_documentation_page', 'dashicons-book-alt' );
	}
} );

function fafar_cemed_documentation_page() {
	if ( ! fafar_cemed_documentation_allowed() ) {
		wp_die( 'Acesso negado.', 'Acesso restrito', array( 'response' => 403 ) );
	}
	?>
	<div class="wrap" style="max-width: 900px">
		<h1>Documentação CEMED</h1>
		<p>Orientações para receber, acompanhar e responder perguntas e para criar publicações do CEMED.</p>
		<h2>1. Recebimento e acompanhamento de perguntas</h2>
		<ol>
			<li>O solicitante preenche o formulário <a href="<?php echo esc_url( home_url( '/pergunte-ao-cemed/' ) ); ?>">Pergunte ao CEMED</a>. A pergunta recebe um código e entra no sistema com a situação <strong>Nova</strong>. O solicitante e a equipe recebem notificações por e-mail.</li>
			<li>Acesse <a href="<?php echo esc_url( admin_url( 'admin.php?page=cemed-perguntas' ) ); ?>">Gerenciar Perguntas SIM – Cemed</a>. Use a pesquisa e as datas para localizar uma solicitação e abra seu perfil para consultar os dados e a pergunta.</li>
			<li>Registre a classificação, a necessidade de informações adicionais e os demais campos de acompanhamento. A classificação admite mais de uma opção.</li>
			<li>Preencha a resposta e, se for publicá-la, prepare também o título e a pergunta revisada. Revise o texto público para evitar a divulgação de dados pessoais.</li>
		</ol>
		<h3>Como salvar e responder</h3>
		<ul style="list-style: disc; padding-left: 2em">
			<li><strong>Salvar rascunho:</strong> salva os campos para continuidade do trabalho. Uma pergunta ainda não respondida passa para <strong>Em análise</strong>.</li>
			<li><strong>Responder ao Usuário:</strong> exige uma resposta e envia a pergunta e a resposta por e-mail ao solicitante, sem criar um post. A situação passa para <strong>Respondida</strong>.</li>
			<li><strong>Publicar resposta:</strong> exige título, pergunta revisada e resposta. Cria um post público com comentários abertos, marca a pergunta como <strong>Respondida</strong> e envia ao solicitante os links da resposta e da avaliação. Alterações posteriores atualizam o mesmo post.</li>
		</ul>
		<h3>Redação por outra pessoa</h3>
		<p>No perfil de uma pergunta ainda aberta, copie o link de redação e compartilhe-o com a pessoa responsável. Ela pode salvar uma proposta sem acesso ao painel. A equipe deve revisar e salvar ou enviar a resposta; o link deixa de funcionar após responder ou publicar.</p>
		<h3>Avaliações e exclusões</h3>
		<p>Na publicação de uma resposta, o solicitante recebe um link individual para avaliar o atendimento. Cada pergunta aceita uma avaliação; ela aparece no perfil da pergunta e a equipe é notificada em <a href="mailto:cemed.ufmg@gmail.com">cemed.ufmg@gmail.com</a>.</p>
		<p>O perfil permite excluir o post associado, enviando-o à lixeira e retornando a pergunta para análise. Somente administradores podem excluir a pergunta. Quando uma pergunta é excluída, o post que ela gerou permanece como está e deve ser excluído manualmente, se necessário.</p>
		<h2>2. Relatórios</h2>
		<p>Em <a href="<?php echo esc_url( admin_url( 'admin.php?page=cemed-relatorios' ) ); ?>">Relatórios</a>, combine os filtros opcionais de data de recebimento, ano e tema. Gere o PDF com os dados e estatísticas ou baixe o CSV com as perguntas individuais. Ao combinar ano e datas, o resultado considera a interseção dos períodos.</p>
		<h2>3. Criar um post para o blog</h2>
		<ol>
			<li>Acesse <a href="<?php echo esc_url( home_url( '/criar-post-blog-cemed/' ) ); ?>">Criar post para o Blog do Cemed</a> usando uma conexão identificada no Brasil. Conexões de outros países ou com localização não confirmada são redirecionadas à página inicial.</li>
			<li>Preencha o título, escreva e formate o conteúdo no editor e clique em <strong>Enviar post</strong>.</li>
			<li>Posts enviados de Minas Gerais às terças e quintas-feiras, conforme o horário de São Paulo, são publicados imediatamente. Em outros dias ou quando enviados de outro estado brasileiro, são salvos como rascunho para revisão no painel do WordPress.</li>
			<li>Confira a mensagem exibida após o envio. As publicações aparecem no <a href="<?php echo esc_url( home_url( '/blog-cemed/' ) ); ?>">Blog do Cemed</a>; os rascunhos podem ser revisados em <a href="<?php echo esc_url( admin_url( 'edit.php?post_status=draft&post_type=post' ) ); ?>">Posts → Rascunhos</a>.</li>
		</ol>
		<h3>Notificação de posts aguardando revisão</h3>
		<p>Quando um post enviado pelo formulário fica como rascunho, uma notificação é encaminhada para <a href="mailto:cemed.ufmg@gmail.com">cemed.ufmg@gmail.com</a>. A mensagem informa o título, os motivos de não ter sido publicado automaticamente e um link para revisar o post no painel.</p>
		<ul style="list-style: disc; padding-left: 2em">
			<li>Se a conexão não for identificada em Minas Gerais, a mensagem informa esse motivo. Quando não for possível identificar o estado, isso também é informado.</li>
			<li>Se o envio ocorrer fora de terça ou quinta-feira, no horário de São Paulo, a mensagem informa esse motivo.</li>
			<li>Se as duas condições ocorrerem ao mesmo tempo, os dois motivos são incluídos. Posts publicados automaticamente não geram essa notificação.</li>
		</ul>
		<p>É permitido enviar um post por hora por conexão. Mais de duas tentativas em dez minutos bloqueiam novas tentativas por 24 horas.</p>
	</div>
	<?php
}
