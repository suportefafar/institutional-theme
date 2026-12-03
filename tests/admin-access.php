<?php
// Integração: executar apenas no WordPress local ou de desenvolvimento.
$root = getenv( 'FAFAR_WP_ROOT' ) ?: '/var/www/html';
if ( ! file_exists( $root . '/wp-load.php' ) ) { echo "SKIP: requer WordPress local.\n"; exit; }
require $root . '/wp-load.php';
if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) { throw new RuntimeException( 'Execute somente em desenvolvimento.' ); }
function check_access_test($ok, $message) { if (!$ok) { throw new Exception($message); } }
foreach (array('admin', 'ppgcf', 'ppgca', 'ppgact', 'ppgmaf', 'cemed', 'other') as $login) {
 $user = (object) array('user_login' => $login);
 $caps = fafar_program_admin_capabilities(array(), array(), array(), $user);
 foreach (array('ppgcf','ppgca','ppgact') as $p) { check_access_test($caps['edit_'.$p.'_candidatos'] === in_array($login, array('admin',$p), true), "Access $login/$p"); }
 check_access_test($caps['manage_ppgmaf_applications'] === in_array($login,array('admin','ppgmaf'),true), "Access $login/ppgmaf");
}
$cemed = get_user_by('login','cemed');
check_access_test((bool) $cemed, 'Usuário cemed ausente no ambiente local');
$category = get_term_by('slug','cemed','category');
check_access_test((bool) $category, 'Categoria cemed ausente');
$ids = array();
try {
 foreach (array('own','category','other','page') as $kind) {
  $id = wp_insert_post(array('post_title' => 'Teste temporário acesso '. $kind, 'post_type' => 'page' === $kind ? 'page' : 'post', 'post_status' => 'publish', 'post_author' => 'own' === $kind || 'page' === $kind ? $cemed->ID : 0), true);
  check_access_test(!is_wp_error($id), 'Falha ao criar conteúdo'); $ids[$kind] = $id;
 }
 wp_set_post_categories($ids['category'], array($category->term_id));
 wp_set_current_user($cemed->ID);
 $args = fafar_cemed_restrict_rest_query(array('post_type'=>'post', 'post_status'=>'publish', 'post__in'=>array_values($ids), 'posts_per_page'=>-1, 'fields'=>'ids'));
 $posts = (new WP_Query($args))->posts;
 check_access_test(in_array($ids['own'],$posts) && in_array($ids['category'],$posts) && !in_array($ids['other'],$posts), 'Filtro de conteúdo incorreto');
 check_access_test(!in_array('do_not_allow', fafar_cemed_restrict_content_capabilities(array('edit_posts'),'edit_post',$cemed->ID,array($ids['category'])),true), 'Categoria bloqueada');
 check_access_test(in_array('do_not_allow', fafar_cemed_restrict_content_capabilities(array('edit_posts'),'edit_post',$cemed->ID,array($ids['other'])),true), 'Conteúdo de outro usuário liberado');
 check_access_test(!in_array('do_not_allow', fafar_cemed_restrict_content_capabilities(array('edit_pages'),'edit_post',$cemed->ID,array($ids['page'])),true), 'Página própria bloqueada');
 echo "PASS: permissões de programas e filtro Cemed.\n";
} finally { foreach ($ids as $id) { wp_delete_post($id, true); } }
