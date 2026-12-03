<?php
/**
 * Plugin Name:       EVO Connect Core
 * Description:       Plataforma educacional EVO Connect: aulas em vídeo (Panda Video), taxonomias científicas, tabela de aplicação, tempo assistido, catálogo com busca e filtros.
 * Version:           0.7.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            EVO Pharma
 * Text Domain:       evo-connect
 * License:           Proprietary
 */

defined( 'ABSPATH' ) || exit;

define( 'EVO_CONNECT_VERSION', '0.7.0' );
define( 'EVO_CONNECT_FILE', __FILE__ );
define( 'EVO_CONNECT_DIR', plugin_dir_path( __FILE__ ) );
define( 'EVO_CONNECT_URL', plugin_dir_url( __FILE__ ) );

require_once EVO_CONNECT_DIR . 'includes/helpers.php';
require_once EVO_CONNECT_DIR . 'includes/class-install.php';
require_once EVO_CONNECT_DIR . 'includes/class-post-types.php';
require_once EVO_CONNECT_DIR . 'includes/class-taxonomies.php';
require_once EVO_CONNECT_DIR . 'includes/class-settings.php';
require_once EVO_CONNECT_DIR . 'includes/class-panda.php';
require_once EVO_CONNECT_DIR . 'includes/class-aula-meta.php';
require_once EVO_CONNECT_DIR . 'includes/class-access.php';
require_once EVO_CONNECT_DIR . 'includes/class-progress.php';
require_once EVO_CONNECT_DIR . 'includes/class-favorites.php';
require_once EVO_CONNECT_DIR . 'includes/class-catalog.php';
require_once EVO_CONNECT_DIR . 'includes/class-render.php';
require_once EVO_CONNECT_DIR . 'includes/class-shortcodes.php';
require_once EVO_CONNECT_DIR . 'includes/class-featured.php';
require_once EVO_CONNECT_DIR . 'includes/class-emails.php';
require_once EVO_CONNECT_DIR . 'includes/class-mercos.php';
require_once EVO_CONNECT_DIR . 'includes/class-membership.php';
require_once EVO_CONNECT_DIR . 'includes/class-account.php';
require_once EVO_CONNECT_DIR . 'includes/class-admin-users.php';
require_once EVO_CONNECT_DIR . 'includes/class-products.php';
require_once EVO_CONNECT_DIR . 'includes/class-series.php';
require_once EVO_CONNECT_DIR . 'includes/class-home-rows.php';

register_activation_hook( __FILE__, array( 'EvoConnect\\Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'EvoConnect\\Install', 'deactivate' ) );

// Atualizações de banco e papéis rodam no init (traduções já disponíveis).
add_action( 'init', array( 'EvoConnect\\Install', 'maybe_upgrade' ), 1 );

add_action( 'plugins_loaded', function () {
	EvoConnect\Post_Types::init();
	EvoConnect\Taxonomies::init();
	EvoConnect\Settings::init();
	EvoConnect\Panda::init();
	EvoConnect\Aula_Meta::init();
	EvoConnect\Access::init();
	EvoConnect\Progress::init();
	EvoConnect\Favorites::init();
	EvoConnect\Catalog::init();
	EvoConnect\Render::init();
	EvoConnect\Shortcodes::init();
	EvoConnect\Featured::init();
	EvoConnect\Membership::init();
	EvoConnect\Account::init();
	EvoConnect\Admin_Users::init();
	EvoConnect\Products::init();
	EvoConnect\Series::init();
	EvoConnect\Home_Rows::init();
} );
