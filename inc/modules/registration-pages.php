<?php
/** Páginas dos programas de pós-graduação. */
/**
 * Cria as páginas do PPGCF caso elas ainda não existam.
 */
function create_ppgcf_pages_if_missing() {
	$ppgcf_user = get_user_by( 'login', 'ppgcf' );

	// Não cria as páginas sem conseguir associá-las ao dono correto.
	if ( ! $ppgcf_user ) {
		return;
	}

	$pages = array(
		'inscricao-ppgcf'       => 'Inscrição PPGCF',
		'candidatos-ppgcf'      => 'Candidatos PPGCF',
		'inscricao-ppgcf-teste' => 'Inscrição PPGCF Teste',
	);

	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			continue;
		}

		wp_insert_post(
			array(
				'post_author' => $ppgcf_user->ID,
				'post_name'   => $slug,
				'post_title'  => $title,
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
	}
}
add_action( 'after_setup_theme', 'create_ppgcf_pages_if_missing' );

/**
 * Cria as páginas do PPGACT caso elas ainda não existam.
 */
function create_ppgact_pages_if_missing() {
	$ppgact_user = get_user_by( 'login', 'ppgact' );

	// Não cria as páginas sem conseguir associá-las ao dono correto.
	if ( ! $ppgact_user ) {
		return;
	}

	$pages = array(
		'inscricao-ppgact'       => 'Inscrição PPGACT',
		'candidatos-ppgact'      => 'Candidatos PPGACT',
		'inscricao-ppgact-teste' => 'Inscrição PPGACT Teste',
	);

	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			continue;
		}

		wp_insert_post(
			array(
				'post_author' => $ppgact_user->ID,
				'post_name'   => $slug,
				'post_title'  => $title,
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
	}
}
add_action( 'after_setup_theme', 'create_ppgact_pages_if_missing' );

/**
 * Cria as páginas do PPGCA caso elas ainda não existam.
 */
function create_ppgca_pages_if_missing() {
	$ppgca_user = get_user_by( 'login', 'ppgca' );

	// Não cria as páginas sem conseguir associá-las ao dono correto.
	if ( ! $ppgca_user ) {
		return;
	}

	$pages = array(
		'inscricao-ppgca'       => 'Inscrição PPGCA',
		'candidatos-ppgca'      => 'Candidatos PPGCA',
		'inscricao-ppgca-teste' => 'Inscrição PPGCA Teste',
	);

	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			continue;
		}

		wp_insert_post(
			array(
				'post_author' => $ppgca_user->ID,
				'post_name'   => $slug,
				'post_title'  => $title,
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
	}
}
add_action( 'after_setup_theme', 'create_ppgca_pages_if_missing' );

/** Cria a página pública de reserva do auditório quando ela ainda não existe. */
function fafar_auditorium_create_page_if_missing() {
	if ( get_page_by_path( 'reservaauditorio', OBJECT, 'page' ) ) {
		return;
	}
	wp_insert_post(
		array(
			'post_name' => 'reservaauditorio',
			'post_title' => 'Reserva do auditório',
			'post_type' => 'page',
			'post_status' => 'publish',
		)
	);
}
add_action( 'after_setup_theme', 'fafar_auditorium_create_page_if_missing' );

/**
 * Cria as páginas do PPGMAF caso elas ainda não existam.
 */
function create_ppgmaf_pages_if_missing() {
	$ppgmaf_user = get_user_by( 'login', 'ppgmaf' );

	// Não cria as páginas sem conseguir associá-las ao dono correto.
	if ( ! $ppgmaf_user ) {
		return;
	}

	$pages = array(
		'inscricao-ppgmaf'       => 'Inscrição PPGMAF',
		'candidatos-ppgmaf'      => 'Candidatos PPGMAF',
		'inscricao-ppgmaf-teste' => 'Inscrição PPGMAF Teste',
	);

	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			continue;
		}

		wp_insert_post(
			array(
				'post_author' => $ppgmaf_user->ID,
				'post_name'   => $slug,
				'post_title'  => $title,
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
	}
}
add_action( 'after_setup_theme', 'create_ppgmaf_pages_if_missing' );
