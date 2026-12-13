<?php
/**
 * Plugin Name: Table Talker Recipe Agent
 * Description: Generates structured English recipe drafts with the Gemini API. WP Recipe Maker publishing integration is intentionally disabled until the installed WPRM schema is verified.
 * Version: 0.1.0
 * Author: Table Talker Recipes
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TTR_Recipe_Agent {
	const OPTION_KEY = 'ttr_recipe_agent_settings';
	const POST_TYPE  = 'ttr_recipe_draft';
	const VERSION    = '0.1.0';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );
		add_action( 'admin_post_ttr_test_gemini', array( __CLASS__, 'handle_test_gemini' ) );
		add_action( 'admin_post_ttr_generate_draft', array( __CLASS__, 'handle_generate_draft' ) );
	}

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => 'AI Recipe Drafts',
					'singular_name' => 'AI Recipe Draft',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'ttr-recipe-agent',
				'supports'     => array( 'title', 'editor', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap' => true,
			)
		);
	}

	public static function admin_menu() {
		add_menu_page(
			'Recipe Agent',
			'Recipe Agent',
			'manage_options',
			'ttr-recipe-agent',
			array( __CLASS__, 'render_page' ),
			'dashicons-carrot',
			58
		);
		add_submenu_page(
			'ttr-recipe-agent',
			'Recipe Agent Settings',
			'Settings',
			'manage_options',
			'ttr-recipe-agent-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'ttr_recipe_agent',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(
					'api_key' => '',
					'model'   => 'gemini-2.5-flash',
				),
			)
		);
	}

	public static function sanitize_settings( $input ) {
		$old = get_option( self::OPTION_KEY, array() );
		$old = is_array( $old ) ? $old : array();
		$input = is_array( $input ) ? $input : array();

		// Keep the saved key if the password field is left empty.
		$key = isset( $input['api_key'] ) ? trim( (string) $input['api_key'] ) : '';
		$model = isset( $input['model'] ) ? sanitize_text_field( $input['model'] ) : 'gemini-2.5-flash';

		return array(
			'api_key' => '' !== $key ? $key : ( isset( $old['api_key'] ) ? $old['api_key'] : '' ),
			'model'   => preg_match( '/^[a-zA-Z0-9.\-]+$/', $model ) ? $model : 'gemini-2.5-flash',
		);
	}

	private static function settings() {
		$settings = get_option( self::OPTION_KEY, array() );
		return wp_parse_args(
			is_array( $settings ) ? $settings : array(),
			array( 'api_key' => '', 'model' => 'gemini-2.5-flash' )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$notice = isset( $_GET['ttr_notice'] ) ? sanitize_key( wp_unslash( $_GET['ttr_notice'] ) ) : '';
		?>
		<div class="wrap">
			<h1>Table Talker Recipe Agent</h1>
			<p>Generate structured English recipe drafts. This first version stores drafts privately and does not publish anything.</p>
			<?php if ( 'generated' === $notice ) : ?>
				<div class="notice notice-success"><p>Recipe draft generated and saved. Review its content before publishing.</p></div>
			<?php elseif ( 'api_error' === $notice ) : ?>
				<div class="notice notice-error"><p>Gemini request failed. Check the API key, model and server error log.</p></div>
			<?php elseif ( 'missing_key' === $notice ) : ?>
				<div class="notice notice-warning"><p>Add your Gemini API key in Recipe Agent → Settings first.</p></div>
			<?php elseif ( 'invalid_json' === $notice ) : ?>
				<div class="notice notice-error"><p>Gemini returned a response that could not be validated as a recipe. Please retry.</p></div>
			<?php endif; ?>

			<h2>Generate a recipe draft</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ttr_generate_draft">
				<?php wp_nonce_field( 'ttr_generate_draft' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ttr_topic">Recipe topic</label></th>
						<td><input name="topic" id="ttr_topic" type="text" class="regular-text" required placeholder="e.g. Creamy garlic chicken pasta"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ttr_angle">Special angle (optional)</label></th>
						<td><input name="angle" id="ttr_angle" type="text" class="regular-text" placeholder="e.g. 30-minute weeknight dinner"></td>
					</tr>
				</table>
				<?php submit_button( 'Generate draft with Gemini' ); ?>
			</form>
			<hr>
			<p><strong>Safety:</strong> drafts are not published, images are not generated, and no WPRM recipe record is created in this MVP. Those integrations will be enabled after validating the live site's WPRM version and recipe-field format.</p>
			<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . self::POST_TYPE ) ); ?>">View saved AI recipe drafts</a></p>
		</div>
		<?php
	}

	public static function admin_notices() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['page'], $_GET['ttr_notice'] ) || 'ttr-recipe-agent-settings' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['ttr_notice'] ) );
		if ( 'gemini_ok' === $notice ) {
			echo '<div class="notice notice-success"><p>Gemini connection successful.</p></div>';
		} elseif ( 'gemini_failed' === $notice ) {
			echo '<div class="notice notice-error"><p>Gemini connection failed. Check the API key and model. More detail may be available in the server error log.</p></div>';
		}
	}

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = self::settings();
		?>
		<div class="wrap">
			<h1>Recipe Agent Settings</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'ttr_recipe_agent' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ttr_gemini_key">Gemini API key</label></th>
						<td>
							<input id="ttr_gemini_key" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_key]" type="password" class="regular-text" value="" autocomplete="new-password">
							<p class="description"><?php echo $settings['api_key'] ? 'A key is already saved. Leave blank to keep it, or enter a new key to replace it.' : 'Paste the key created in Google AI Studio. It is stored in this WordPress site, not in the plugin source.'; ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ttr_gemini_model">Gemini model</label></th>
						<td>
							<input id="ttr_gemini_model" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[model]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['model'] ); ?>">
							<p class="description">Default: gemini-2.5-flash. Use a model enabled for your Google AI Studio free tier.</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Save settings' ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ttr_test_gemini">
				<?php wp_nonce_field( 'ttr_test_gemini' ); ?>
				<?php submit_button( 'Test Gemini connection', 'secondary' ); ?>
			</form>
		</div>
		<?php
	}

	private static function gemini_request( $prompt, $schema = null ) {
		$settings = self::settings();
		if ( empty( $settings['api_key'] ) ) {
			return new WP_Error( 'ttr_missing_key', 'Gemini API key is missing.' );
		}

		$body = array(
			'contents' => array(
				array(
					'role'  => 'user',
					'parts' => array( array( 'text' => $prompt ) ),
				),
			),
			'generationConfig' => array(
				'temperature'     => 0.7,
				'maxOutputTokens' => 6000,
			),
		);

		if ( is_array( $schema ) ) {
			$body['generationConfig']['responseMimeType'] = 'application/json';
			$body['generationConfig']['responseSchema'] = $schema;
		}

		$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $settings['model'] ) . ':generateContent';
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 90,
				'headers' => array(
					'Content-Type' => 'application/json',
					'x-goog-api-key' => $settings['api_key'],
				),
				'body' => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$status = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status >= 300 ) {
			$message = isset( $data['error']['message'] ) ? sanitize_text_field( $data['error']['message'] ) : 'Gemini API returned HTTP ' . $status;
			return new WP_Error( 'ttr_gemini_http_error', $message );
		}
		$text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return new WP_Error( 'ttr_empty_response', 'Gemini returned an empty response.' );
		}
		return $text;
	}

	public static function handle_test_gemini() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ttr_test_gemini' );
		$result = self::gemini_request( 'Reply with exactly: GEMINI_CONNECTION_OK' );
		$ok = ! is_wp_error( $result ) && false !== strpos( $result, 'GEMINI_CONNECTION_OK' );
		$target = add_query_arg(
			'ttr_notice',
			$ok ? 'gemini_ok' : 'gemini_failed',
			admin_url( 'admin.php?page=ttr-recipe-agent-settings' )
		);
		wp_safe_redirect( $target );
		exit;
	}

	private static function recipe_schema() {
		return array(
			'type' => 'OBJECT',
			'properties' => array(
				'title' => array( 'type' => 'STRING' ),
				'summary' => array( 'type' => 'STRING' ),
				'intro' => array( 'type' => 'STRING' ),
				'prep_time_minutes' => array( 'type' => 'INTEGER' ),
				'cook_time_minutes' => array( 'type' => 'INTEGER' ),
				'servings' => array( 'type' => 'INTEGER' ),
				'ingredients' => array(
					'type' => 'ARRAY',
					'items' => array(
						'type' => 'OBJECT',
						'properties' => array(
							'amount' => array( 'type' => 'STRING' ),
							'unit' => array( 'type' => 'STRING' ),
							'name' => array( 'type' => 'STRING' ),
							'notes' => array( 'type' => 'STRING' ),
						),
						'required' => array( 'amount', 'unit', 'name', 'notes' ),
					),
				),
				'instructions' => array( 'type' => 'ARRAY', 'items' => array( 'type' => 'STRING' ) ),
				'notes' => array( 'type' => 'ARRAY', 'items' => array( 'type' => 'STRING' ) ),
				'categories' => array( 'type' => 'ARRAY', 'items' => array( 'type' => 'STRING' ) ),
				'tags' => array( 'type' => 'ARRAY', 'items' => array( 'type' => 'STRING' ) ),
				'seo_description' => array( 'type' => 'STRING' ),
			),
			'required' => array( 'title', 'summary', 'intro', 'prep_time_minutes', 'cook_time_minutes', 'servings', 'ingredients', 'instructions', 'notes', 'categories', 'tags', 'seo_description' ),
		);
	}

	public static function handle_generate_draft() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ttr_generate_draft' );

		$settings = self::settings();
		if ( empty( $settings['api_key'] ) ) {
			self::redirect_notice( 'missing_key' );
		}

		$topic = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : '';
		$angle = isset( $_POST['angle'] ) ? sanitize_text_field( wp_unslash( $_POST['angle'] ) ) : '';
		if ( '' === $topic ) {
			self::redirect_notice( 'api_error' );
		}

		$prompt = "You are a careful recipe developer writing for an English-language food blog. Create one original, practical recipe based on this topic: {$topic}.";
		if ( $angle ) {
			$prompt .= " Desired angle: {$angle}.";
		}
		$prompt .= " Use US customary units and Fahrenheit, matching the site's current recipe settings. Give realistic quantities, clear sequential instructions, sensible prep/cook times and servings. Do not invent nutrition numbers. Avoid medical or health claims. Make the article intro natural and useful, not keyword-stuffed. Do not copy or imitate any specific publisher. Return only the requested JSON object.";

		$result = self::gemini_request( $prompt, self::recipe_schema() );
		if ( is_wp_error( $result ) ) {
			error_log( '[TTR Recipe Agent] ' . $result->get_error_message() );
			self::redirect_notice( 'api_error' );
		}

		$recipe = json_decode( $result, true );
		if ( ! is_array( $recipe ) || empty( $recipe['title'] ) || empty( $recipe['ingredients'] ) || empty( $recipe['instructions'] ) ) {
			error_log( '[TTR Recipe Agent] Gemini response failed recipe validation.' );
			self::redirect_notice( 'invalid_json' );
		}

		$recipe = self::sanitize_recipe( $recipe );
		$content = '<p>' . esc_html( $recipe['intro'] ) . '</p>';
		$content .= '<h2>Why You’ll Love This Recipe</h2><p>' . esc_html( $recipe['summary'] ) . '</p>';
		$content .= '<h2>Tips for Best Results</h2><ul>';
		foreach ( $recipe['notes'] as $note ) {
			$content .= '<li>' . esc_html( $note ) . '</li>';
		}
		$content .= '</ul><p><em>Recipe card integration will be added after verifying the installed WP Recipe Maker recipe schema.</em></p>';

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'draft',
				'post_title'   => $recipe['title'],
				'post_content' => $content,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			error_log( '[TTR Recipe Agent] Could not save draft: ' . $post_id->get_error_message() );
			self::redirect_notice( 'api_error' );
		}

		update_post_meta( $post_id, '_ttr_recipe_json', $recipe );
		update_post_meta( $post_id, '_ttr_seo_description', $recipe['seo_description'] );
		self::redirect_notice( 'generated' );
	}

	private static function sanitize_recipe( $recipe ) {
		$clean = array(
			'title' => sanitize_text_field( $recipe['title'] ),
			'summary' => sanitize_textarea_field( $recipe['summary'] ),
			'intro' => sanitize_textarea_field( $recipe['intro'] ),
			'prep_time_minutes' => max( 0, absint( $recipe['prep_time_minutes'] ) ),
			'cook_time_minutes' => max( 0, absint( $recipe['cook_time_minutes'] ) ),
			'servings' => max( 1, absint( $recipe['servings'] ) ),
			'ingredients' => array(),
			'instructions' => array(),
			'notes' => array(),
			'categories' => array(),
			'tags' => array(),
			'seo_description' => sanitize_text_field( $recipe['seo_description'] ),
		);
		foreach ( $recipe['ingredients'] as $item ) {
			if ( ! is_array( $item ) || empty( $item['name'] ) ) {
				continue;
			}
			$clean['ingredients'][] = array(
				'amount' => sanitize_text_field( $item['amount'] ?? '' ),
				'unit' => sanitize_text_field( $item['unit'] ?? '' ),
				'name' => sanitize_text_field( $item['name'] ),
				'notes' => sanitize_text_field( $item['notes'] ?? '' ),
			);
		}
		foreach ( array( 'instructions', 'notes', 'categories', 'tags' ) as $key ) {
			if ( isset( $recipe[ $key ] ) && is_array( $recipe[ $key ] ) ) {
				$clean[ $key ] = array_values( array_filter( array_map( 'sanitize_text_field', $recipe[ $key ] ) ) );
			}
		}
		return $clean;
	}

	private static function redirect_notice( $notice ) {
		wp_safe_redirect( add_query_arg( 'ttr_notice', $notice, admin_url( 'admin.php?page=ttr-recipe-agent' ) ) );
		exit;
	}
}

TTR_Recipe_Agent::init();
