<?php
/**
 * Plugin Name: CRTA OpenAI Site Builder
 * Description: Genera la estructura de páginas y menús de una web con OpenAI a partir de una descripción breve.
 * Version: 1.0.0
 * Author: CRT Academy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CRTA_OpenAI_Site_Builder' ) ) {
	class CRTA_OpenAI_Site_Builder {
		private const OPTION_API_KEY = 'crta_openai_site_builder_api_key';
		private const OPTION_LAST_PLAN = 'crta_openai_site_builder_last_plan';
		private const NONCE_ACTION = 'crta_openai_site_builder_action';

		public function __construct() {
			add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
			add_action( 'admin_post_crta_build_site', array( $this, 'handle_build_site' ) );
			add_action( 'wp_ajax_crta_generate_plan_ajax', array( $this, 'handle_generate_plan_ajax' ) );
		}

		public function register_admin_menu(): void {
			add_menu_page(
				'OpenAI Site Builder',
				'OpenAI Site Builder',
				'manage_options',
				'crta-openai-site-builder',
				array( $this, 'render_admin_page' ),
				'dashicons-admin-site-alt3',
				58
			);
		}

		public function render_admin_page(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$api_key   = get_option( self::OPTION_API_KEY, '' );
			$last_plan = get_option( self::OPTION_LAST_PLAN, array() );
			$status    = isset( $_GET['crta_status'] ) ? sanitize_text_field( wp_unslash( $_GET['crta_status'] ) ) : '';
			$message   = isset( $_GET['crta_message'] ) ? sanitize_text_field( wp_unslash( $_GET['crta_message'] ) ) : '';
			?>
			<div class="wrap">
				<h1>OpenAI Site Builder</h1>
				<p>Genera automáticamente páginas, contenido atractivo y menús para una web a partir de una descripción breve.</p>

				<?php if ( $message ) : ?>
					<div class="notice notice-<?php echo esc_attr( 'error' === $status ? 'error' : 'success' ); ?> is-dismissible">
						<p><?php echo esc_html( $message ); ?></p>
					</div>
				<?php endif; ?>

				<form id="crta-generate-plan-form" method="post" style="margin-top:20px;max-width:900px;">
					<?php wp_nonce_field( self::NONCE_ACTION, 'crta_nonce' ); ?>

					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="crta_openai_api_key">OpenAI API Key</label></th>
								<td>
									<input type="password" id="crta_openai_api_key" name="crta_openai_api_key" class="regular-text" value="<?php echo esc_attr( $api_key ); ?>" autocomplete="off" />
									<p class="description">Se guardará en opciones de WordPress para futuras ejecuciones.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="crta_site_description">Descripción de la web</label></th>
								<td>
									<textarea id="crta_site_description" name="crta_site_description" rows="6" class="large-text" placeholder="Ejemplo: Web corporativa para una clínica dental en Madrid enfocada en implantes, ortodoncia y urgencias."></textarea>
									<p class="description">Resume el objetivo, público objetivo y tono deseado.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="crta_contact_info">Contenido para Contacto</label></th>
								<td><textarea id="crta_contact_info" name="crta_contact_info" rows="4" class="large-text" placeholder="Teléfono, email, dirección, horario, mapa, formulario, etc."></textarea></td>
							</tr>
							<tr>
								<th scope="row"><label for="crta_about_info">Contenido para Quiénes somos</label></th>
								<td><textarea id="crta_about_info" name="crta_about_info" rows="4" class="large-text" placeholder="Historia, equipo, misión, valores, experiencia."></textarea></td>
							</tr>
							<tr>
								<th scope="row"><label for="crta_legal_info">Contenido para Aviso legal</label></th>
								<td><textarea id="crta_legal_info" name="crta_legal_info" rows="4" class="large-text" placeholder="Razón social, CIF/NIF, domicilio, email legal, condiciones de uso, protección de datos."></textarea></td>
							</tr>
						</tbody>
					</table>

					<p>
						<button type="button" class="button button-primary" id="crta-generate-plan-button">1) Generar propuesta con OpenAI</button>
						<span id="crta-generate-plan-status" style="margin-left:10px;"></span>
					</p>
				</form>

				<?php if ( ! empty( $last_plan ) ) : ?>
					<hr />
					<h2>2) Revisión de propuesta</h2>
					<p>Revisa el desglose y pulsa <strong>Crear páginas y menús</strong> para ejecutar.</p>
					<pre style="white-space:pre-wrap;background:#fff;border:1px solid #dcdcde;padding:12px;max-width:900px;"><?php echo esc_html( wp_json_encode( $last_plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></pre>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( self::NONCE_ACTION ); ?>
						<input type="hidden" name="action" value="crta_build_site" />
						<?php submit_button( '2) Crear páginas y menús' ); ?>
					</form>
				<?php endif; ?>
			</div>
			<script>
				(function () {
					const form = document.getElementById('crta-generate-plan-form');
					const button = document.getElementById('crta-generate-plan-button');
					const status = document.getElementById('crta-generate-plan-status');
					if (!form || !button || !status) {
						return;
					}

					button.addEventListener('click', async function () {
						const data = new FormData(form);
						data.append('action', 'crta_generate_plan_ajax');
						button.disabled = true;
						status.textContent = 'Generando propuesta con OpenAI...';

						try {
							const response = await fetch(ajaxurl, {
								method: 'POST',
								credentials: 'same-origin',
								body: data
							});
							const payload = await response.json();
							if (!payload || !payload.success) {
								throw new Error(payload?.data?.message || 'No se pudo generar la propuesta.');
							}
							status.textContent = 'Propuesta generada. Recargando...';
							window.location = '<?php echo esc_js( admin_url( 'admin.php?page=crta-openai-site-builder&crta_status=success&crta_message=Propuesta+generada+correctamente' ) ); ?>';
						} catch (error) {
							status.textContent = '';
							alert(error.message || 'Error inesperado al generar la propuesta.');
						} finally {
							button.disabled = false;
						}
					});
				})();
			</script>
			<?php
		}

		public function handle_generate_plan_ajax(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => 'No autorizado.' ), 403 );
			}
			check_ajax_referer( self::NONCE_ACTION, 'crta_nonce' );

			$api_key          = isset( $_POST['crta_openai_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['crta_openai_api_key'] ) ) : '';
			$site_description = isset( $_POST['crta_site_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['crta_site_description'] ) ) : '';
			$contact_info     = isset( $_POST['crta_contact_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['crta_contact_info'] ) ) : '';
			$about_info       = isset( $_POST['crta_about_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['crta_about_info'] ) ) : '';
			$legal_info       = isset( $_POST['crta_legal_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['crta_legal_info'] ) ) : '';

			if ( empty( $api_key ) || empty( $site_description ) ) {
				wp_send_json_error( array( 'message' => 'La API key y la descripción son obligatorias.' ), 400 );
			}

			update_option( self::OPTION_API_KEY, $api_key );

			$prompt = $this->build_planning_prompt( $site_description, $contact_info, $about_info, $legal_info );
			$plan   = $this->request_openai_json( $api_key, $prompt );

			if ( is_wp_error( $plan ) ) {
				wp_send_json_error( array( 'message' => $plan->get_error_message() ), 500 );
			}

			$validated_plan = $this->normalize_plan( $plan );
			if ( empty( $validated_plan['pages'] ) ) {
				wp_send_json_error( array( 'message' => 'No se recibieron páginas válidas desde OpenAI.' ), 500 );
			}

			update_option( self::OPTION_LAST_PLAN, $validated_plan );
			wp_send_json_success( array( 'message' => 'Propuesta generada. Revisa el desglose y confirma la creación.' ) );
		}

		public function handle_build_site(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'No autorizado.' );
			}
			check_admin_referer( self::NONCE_ACTION );

			$plan = get_option( self::OPTION_LAST_PLAN, array() );
			if ( empty( $plan['pages'] ) ) {
				$this->redirect_with_message( 'error', 'No hay propuesta aprobable. Genera una primero.' );
			}

			$created_pages = array();
			foreach ( $plan['pages'] as $page ) {
				$title   = sanitize_text_field( $page['title'] ?? '' );
				$slug    = sanitize_title( $page['slug'] ?? $title );
				$content = wp_kses_post( $this->build_page_html( $page ) );

				if ( empty( $title ) ) {
					continue;
				}

				$existing = get_page_by_path( $slug, OBJECT, 'page' );
				if ( $existing ) {
					$page_id = wp_update_post(
						array(
							'ID'           => $existing->ID,
							'post_title'   => $title,
							'post_content' => $content,
							'post_status'  => 'publish',
						)
					);
				} else {
					$page_id = wp_insert_post(
						array(
							'post_type'    => 'page',
							'post_title'   => $title,
							'post_name'    => $slug,
							'post_content' => $content,
							'post_status'  => 'publish',
						)
					);
				}

				if ( is_wp_error( $page_id ) || ! $page_id ) {
					continue;
				}

				$created_pages[ $slug ] = (int) $page_id;
			}

			if ( empty( $created_pages ) ) {
				$this->redirect_with_message( 'error', 'No se pudieron crear páginas.' );
			}

			if ( ! empty( $plan['homepage_slug'] ) && isset( $created_pages[ $plan['homepage_slug'] ] ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $created_pages[ $plan['homepage_slug'] ] );
			}

			$this->create_or_update_menu( $plan, $created_pages );

			$this->redirect_with_message( 'success', 'Sitio generado correctamente: páginas y menús creados/actualizados.' );
		}

		private function build_planning_prompt( string $site_description, string $contact_info, string $about_info, string $legal_info ): string {
			return "Eres un experto en UX, SEO y arquitectura web.\n" .
				"A partir de la descripción de negocio, define las páginas y menús de una web WordPress lista para publicar.\n" .
				"Responde ÚNICAMENTE en JSON válido con esta estructura:\n" .
				"{\n" .
				"  \"homepage_slug\": \"inicio\",\n" .
				"  \"menu_name\": \"Menú principal\",\n" .
				"  \"pages\": [\n" .
				"    {\n" .
				"      \"title\": \"Inicio\",\n" .
				"      \"slug\": \"inicio\",\n" .
				"      \"menu_label\": \"Inicio\",\n" .
				"      \"summary\": \"Descripción breve\",\n" .
				"      \"sections\": [\n" .
				"        {\"heading\": \"Título\", \"body\": \"Texto de sección\"}\n" .
				"      ]\n" .
				"    }\n" .
				"  ]\n" .
				"}\n" .
				"Reglas:\n" .
				"1) Incluir obligatoriamente páginas: Inicio, Contacto, Quiénes somos, Aviso legal.\n" .
				"2) Proponer páginas adicionales según contexto del negocio.\n" .
				"3) Cada página debe tener entre 3 y 6 secciones con textos atractivos, orientados a conversión.\n" .
				"4) Slugs en minúsculas y guiones.\n" .
				"5) Todo en español.\n\n" .
				"Contexto del sitio:\n" . $site_description . "\n\n" .
				"Detalles de Contacto (usar para la página Contacto):\n" . ( $contact_info ?: 'No especificado' ) . "\n\n" .
				"Detalles de Quiénes somos:\n" . ( $about_info ?: 'No especificado' ) . "\n\n" .
				"Detalles de Aviso legal:\n" . ( $legal_info ?: 'No especificado' );
		}

		private function request_openai_json( string $api_key, string $prompt ) {
			$response = wp_remote_post(
				'https://api.openai.com/v1/chat/completions',
				array(
					'timeout' => 60,
					'headers' => array(
						'Authorization' => 'Bearer ' . $api_key,
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'model'           => 'gpt-4.1-mini',
							'response_format' => array(
								'type' => 'json_object',
							),
							'messages'        => array(
								array(
									'role'    => 'system',
									'content' => 'Devuelve siempre JSON válido y estricto.',
								),
								array(
									'role'    => 'user',
									'content' => $prompt,
								),
							),
						)
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return new WP_Error( 'crta_openai_request_error', 'Error conectando con OpenAI: ' . $response->get_error_message() );
			}

			$http_code = (int) wp_remote_retrieve_response_code( $response );
			$body      = wp_remote_retrieve_body( $response );

			if ( $http_code < 200 || $http_code >= 300 ) {
				return new WP_Error( 'crta_openai_http_error', 'OpenAI devolvió error HTTP ' . $http_code . ': ' . wp_strip_all_tags( $body ) );
			}

			$decoded = json_decode( $body, true );
			if ( ! is_array( $decoded ) ) {
				return new WP_Error( 'crta_openai_bad_response', 'Respuesta inválida de OpenAI.' );
			}

			$text_output = $decoded['choices'][0]['message']['content'] ?? '';

			if ( empty( $text_output ) ) {
				return new WP_Error( 'crta_openai_empty_text', 'OpenAI no devolvió contenido de texto.' );
			}

			$json = json_decode( $text_output, true );
			if ( ! is_array( $json ) ) {
				$text_output = $this->extract_json_from_text( $text_output );
				$json        = json_decode( $text_output, true );
			}

			if ( ! is_array( $json ) ) {
				return new WP_Error( 'crta_openai_invalid_json', 'OpenAI no devolvió JSON válido. Respuesta recibida: ' . wp_strip_all_tags( $text_output ) );
			}

			return $json;
		}

		private function extract_json_from_text( string $text ): string {
			$start = strpos( $text, '{' );
			$end   = strrpos( $text, '}' );
			if ( false === $start || false === $end || $end <= $start ) {
				return $text;
			}

			return substr( $text, $start, $end - $start + 1 );
		}

		private function normalize_plan( array $plan ): array {
			$normalized = array(
				'homepage_slug' => sanitize_title( $plan['homepage_slug'] ?? 'inicio' ),
				'menu_name'     => sanitize_text_field( $plan['menu_name'] ?? 'Menú principal' ),
				'pages'         => array(),
			);

			if ( empty( $plan['pages'] ) || ! is_array( $plan['pages'] ) ) {
				return $normalized;
			}

			foreach ( $plan['pages'] as $page ) {
				$title = sanitize_text_field( $page['title'] ?? '' );
				$slug  = sanitize_title( $page['slug'] ?? $title );
				if ( empty( $title ) || empty( $slug ) ) {
					continue;
				}

				$sections = array();
				if ( ! empty( $page['sections'] ) && is_array( $page['sections'] ) ) {
					foreach ( $page['sections'] as $section ) {
						$heading = sanitize_text_field( $section['heading'] ?? '' );
						$body    = sanitize_textarea_field( $section['body'] ?? '' );
						if ( $heading && $body ) {
							$sections[] = array(
								'heading' => $heading,
								'body'    => $body,
							);
						}
					}
				}

				$normalized['pages'][] = array(
					'title'      => $title,
					'slug'       => $slug,
					'menu_label' => sanitize_text_field( $page['menu_label'] ?? $title ),
					'summary'    => sanitize_textarea_field( $page['summary'] ?? '' ),
					'sections'   => $sections,
				);
			}

			return $normalized;
		}

		private function build_page_html( array $page ): string {
			$title   = esc_html( $page['title'] ?? '' );
			$summary = esc_html( $page['summary'] ?? '' );
			$html    = '<section style="padding:56px 24px;background:linear-gradient(135deg,#111827,#1f2937);color:#fff;border-radius:16px;margin-bottom:22px;">';
			$html   .= '<div style="max-width:960px;margin:0 auto;">';
			$html   .= '<p style="letter-spacing:.04em;text-transform:uppercase;color:#93c5fd;font-weight:700;margin-bottom:8px;">Bienvenido</p>';
			$html   .= '<h1 style="font-size:clamp(2rem,5vw,3rem);line-height:1.1;margin:0 0 12px;">' . $title . '</h1>';
			$html   .= '<p style="font-size:1.1rem;opacity:.9;max-width:780px;">' . $summary . '</p>';
			$html   .= '</div></section>';

			if ( ! empty( $page['sections'] ) && is_array( $page['sections'] ) ) {
				foreach ( $page['sections'] as $section ) {
					$html .= '<section style="max-width:960px;margin:0 auto 20px;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px;box-shadow:0 8px 30px rgba(15,23,42,.06);">';
					$html .= '<h2 style="margin:0 0 12px;font-size:1.6rem;color:#0f172a;">' . esc_html( $section['heading'] ?? '' ) . '</h2>';
					$html .= '<p style="margin:0;font-size:1.05rem;color:#334155;line-height:1.7;">' . nl2br( esc_html( $section['body'] ?? '' ) ) . '</p>';
					$html .= '</section>';
				}
			}

			return $html;
		}

		private function create_or_update_menu( array $plan, array $created_pages ): void {
			$menu_name = $plan['menu_name'] ?? 'Menú principal';
			$menu_obj  = wp_get_nav_menu_object( $menu_name );
			$menu_id   = $menu_obj ? (int) $menu_obj->term_id : (int) wp_create_nav_menu( $menu_name );

			if ( ! $menu_id ) {
				return;
			}

			$existing_items = wp_get_nav_menu_items( $menu_id );
			if ( ! empty( $existing_items ) ) {
				foreach ( $existing_items as $item ) {
					wp_delete_post( $item->ID, true );
				}
			}

			foreach ( $plan['pages'] as $page ) {
				$slug = $page['slug'] ?? '';
				if ( empty( $created_pages[ $slug ] ) ) {
					continue;
				}

				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => sanitize_text_field( $page['menu_label'] ?? $page['title'] ?? '' ),
						'menu-item-object'    => 'page',
						'menu-item-object-id' => (int) $created_pages[ $slug ],
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}

			$locations = get_theme_mod( 'nav_menu_locations' );
			if ( is_array( $locations ) ) {
				$first_location = key( $locations );
				if ( $first_location ) {
					$locations[ $first_location ] = $menu_id;
					set_theme_mod( 'nav_menu_locations', $locations );
				}
			}
		}

		private function redirect_with_message( string $status, string $message ): void {
			$url = add_query_arg(
				array(
					'page'         => 'crta-openai-site-builder',
					'crta_status'  => $status,
					'crta_message' => $message,
				),
				admin_url( 'admin.php' )
			);
			wp_safe_redirect( $url );
			exit;
		}
	}

	new CRTA_OpenAI_Site_Builder();
}
