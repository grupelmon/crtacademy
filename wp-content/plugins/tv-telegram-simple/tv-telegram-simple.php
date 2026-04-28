<?php
/**
 * Plugin Name: TV Telegram Simple Webhook
 * Description: Recibe alertas webhook de TradingView y las envía a un canal de Telegram. Incluye generador de JSON desde WordPress.
 * Version: 1.0.0
 * Author: ChatGPT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TV_Telegram_Simple_Webhook {

	const OPTION_BOT_TOKEN        = 'tvtsw_bot_token';
	const OPTION_CHAT_ID          = 'tvtsw_chat_id';
	const OPTION_SECRET           = 'tvtsw_secret';
	const OPTION_MESSAGE_TEMPLATE = 'tvtsw_message_template';

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'admin_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function admin_menu() {
		add_options_page(
			'TradingView → Telegram',
			'TradingView → Telegram',
			'manage_options',
			'tv-telegram-simple',
			[ $this, 'settings_page' ]
		);
	}

	public function register_settings() {
		register_setting( 'tvtsw_group', self::OPTION_BOT_TOKEN, [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		] );

		register_setting( 'tvtsw_group', self::OPTION_CHAT_ID, [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		] );

		register_setting( 'tvtsw_group', self::OPTION_SECRET, [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		] );

		register_setting( 'tvtsw_group', self::OPTION_MESSAGE_TEMPLATE, [
			'type'              => 'string',
			'sanitize_callback' => [ $this, 'sanitize_template' ],
			'default'           => "📈 <b>{action}</b>\n\nActivo: <b>{symbol}</b>\nExchange: <b>{exchange}</b>\nTimeframe: <b>{interval}</b>\nPrecio: <b>{price}</b>\n\n<a href=\"{tv_link}\">Ver activo en TradingView</a>",
		] );
	}

	public function sanitize_template( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		return wp_kses_post( $value );
	}

	public function register_routes() {
		register_rest_route( 'tvtsw/v1', '/webhook', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'handle_webhook' ],
			'permission_callback' => '__return_true',
		] );
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$bot_token = get_option( self::OPTION_BOT_TOKEN, '' );
		$chat_id   = get_option( self::OPTION_CHAT_ID, '' );
		$secret    = get_option( self::OPTION_SECRET, '' );
		$template  = get_option( self::OPTION_MESSAGE_TEMPLATE, '' );
		$webhook   = rest_url( 'tvtsw/v1/webhook' );

		$generated_json = $this->build_example_json( $secret );
		?>
		<div class="wrap">
			<h1>TradingView → Telegram</h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'tvtsw_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( self::OPTION_BOT_TOKEN ); ?>">Bot Token</label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="<?php echo esc_attr( self::OPTION_BOT_TOKEN ); ?>"
								name="<?php echo esc_attr( self::OPTION_BOT_TOKEN ); ?>"
								value="<?php echo esc_attr( $bot_token ); ?>"
								placeholder="123456789:ABC..."
							/>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( self::OPTION_CHAT_ID ); ?>">Canal / Chat ID de Telegram</label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="<?php echo esc_attr( self::OPTION_CHAT_ID ); ?>"
								name="<?php echo esc_attr( self::OPTION_CHAT_ID ); ?>"
								value="<?php echo esc_attr( $chat_id ); ?>"
								placeholder="-1001234567890"
							/>
							<p class="description">Ejemplo habitual de canal: -100xxxxxxxxxx</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( self::OPTION_SECRET ); ?>">Secret</label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="<?php echo esc_attr( self::OPTION_SECRET ); ?>"
								name="<?php echo esc_attr( self::OPTION_SECRET ); ?>"
								value="<?php echo esc_attr( $secret ); ?>"
								placeholder="mi_clave_secreta"
							/>
							<p class="description">TradingView enviará este valor en el JSON.</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="<?php echo esc_attr( self::OPTION_MESSAGE_TEMPLATE ); ?>">Plantilla del mensaje</label>
						</th>
						<td>
							<textarea
								id="<?php echo esc_attr( self::OPTION_MESSAGE_TEMPLATE ); ?>"
								name="<?php echo esc_attr( self::OPTION_MESSAGE_TEMPLATE ); ?>"
								rows="10"
								cols="80"
								class="large-text code"
							><?php echo esc_textarea( $template ); ?></textarea>

							<p class="description">
								Variables disponibles: <code>{action}</code>, <code>{symbol}</code>, <code>{exchange}</code>,
								<code>{interval}</code>, <code>{price}</code>, <code>{tv_link}</code>
							</p>
							<p class="description">
								Puedes usar HTML de Telegram, por ejemplo: <code>&lt;b&gt;texto&lt;/b&gt;</code> y <code>&lt;a href="..."&gt;enlace&lt;/a&gt;</code>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr>

			<h2>1) Webhook URL para TradingView</h2>
			<input type="text" class="large-text code" readonly value="<?php echo esc_attr( $webhook ); ?>" onclick="this.select();">

			<h2 style="margin-top:24px;">2) JSON para copiar y pegar en TradingView</h2>
			<p>Este es el JSON que tu usuario puede copiar directamente:</p>

			<textarea id="tvtsw-generated-json" rows="14" class="large-text code" readonly><?php echo esc_textarea( $generated_json ); ?></textarea>
			<p>
				<button type="button" class="button button-secondary" onclick="tvtswCopyJson()">Copiar JSON</button>
			</p>

			<h2 style="margin-top:24px;">3) Vista previa del mensaje</h2>
			<div style="background:#fff; border:1px solid #ccd0d4; padding:16px; max-width:700px;">
				<?php echo wp_kses_post( $this->preview_message( $template ) ); ?>
			</div>
		</div>

		<script>
		function tvtswCopyJson() {
			const textarea = document.getElementById('tvtsw-generated-json');
			textarea.select();
			textarea.setSelectionRange(0, 99999);
			document.execCommand('copy');
			alert('JSON copiado');
		}
		</script>
		<?php
	}

	private function build_example_json( $secret ) {
		$data = [
			'secret'   => $secret ? $secret : 'mi_clave_secreta',
			'symbol'   => '{{ticker}}',
			'exchange' => '{{exchange}}',
			'interval' => '{{interval}}',
			'price'    => '{{close}}',
			'action'   => 'BUY'
		];

		return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	private function preview_message( $template ) {
		$replacements = [
			'{action}'   => 'BUY',
			'{symbol}'   => 'BTCUSDT',
			'{exchange}' => 'BINANCE',
			'{interval}' => '15',
			'{price}'    => '68450.25',
			'{tv_link}'  => 'https://www.tradingview.com/chart/?symbol=BINANCE:BTCUSDT',
		];

		return strtr( $template, $replacements );
	}

	public function handle_webhook( WP_REST_Request $request ) {
		$raw_body = $request->get_body();
		$data     = json_decode( $raw_body, true );

		if ( empty( $raw_body ) || ! is_array( $data ) ) {
			return new WP_REST_Response( [
				'success' => false,
				'error'   => 'JSON inválido',
			], 400 );
		}

		$config_secret = get_option( self::OPTION_SECRET, '' );
		$sent_secret   = isset( $data['secret'] ) ? (string) $data['secret'] : '';

		if ( $config_secret !== '' && ! hash_equals( $config_secret, $sent_secret ) ) {
			return new WP_REST_Response( [
				'success' => false,
				'error'   => 'Secret inválido',
			], 403 );
		}

		$bot_token = get_option( self::OPTION_BOT_TOKEN, '' );
		$chat_id   = get_option( self::OPTION_CHAT_ID, '' );
		$template  = get_option( self::OPTION_MESSAGE_TEMPLATE, '' );

		if ( empty( $bot_token ) || empty( $chat_id ) ) {
			return new WP_REST_Response( [
				'success' => false,
				'error'   => 'Falta configurar el bot token o el chat id',
			], 500 );
		}

		$symbol   = isset( $data['symbol'] ) ? sanitize_text_field( $data['symbol'] ) : '';
		$exchange = isset( $data['exchange'] ) ? sanitize_text_field( $data['exchange'] ) : '';
		$interval = isset( $data['interval'] ) ? sanitize_text_field( $data['interval'] ) : '';
		$price    = isset( $data['price'] ) ? sanitize_text_field( $data['price'] ) : '';
		$action   = isset( $data['action'] ) ? sanitize_text_field( $data['action'] ) : '';

		$tv_link = $this->build_tradingview_link( $exchange, $symbol );

		$message = strtr( $template, [
			'{action}'   => esc_html( $action ),
			'{symbol}'   => esc_html( $symbol ),
			'{exchange}' => esc_html( $exchange ),
			'{interval}' => esc_html( $interval ),
			'{price}'    => esc_html( $price ),
			'{tv_link}'  => esc_url( $tv_link ),
		] );

		$result = $this->send_telegram_message( $bot_token, $chat_id, $message );

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( [
				'success' => false,
				'error'   => $result->get_error_message(),
			], 500 );
		}

		$code = wp_remote_retrieve_response_code( $result );
		$body = json_decode( wp_remote_retrieve_body( $result ), true );

		if ( (int) $code !== 200 || empty( $body['ok'] ) ) {
			return new WP_REST_Response( [
				'success'  => false,
				'error'    => 'Telegram no aceptó el mensaje',
				'response' => $body,
			], 500 );
		}

		return new WP_REST_Response( [
			'success' => true,
			'message' => 'Alerta enviada a Telegram',
		], 200 );
	}

	private function build_tradingview_link( $exchange, $symbol ) {
		$exchange = trim( (string) $exchange );
		$symbol   = trim( (string) $symbol );

		if ( $exchange === '' && $symbol === '' ) {
			return 'https://www.tradingview.com/chart/';
		}

		$tv_symbol = $exchange && $symbol ? $exchange . ':' . $symbol : $symbol;
		return 'https://www.tradingview.com/chart/?symbol=' . rawurlencode( $tv_symbol );
	}

	private function send_telegram_message( $bot_token, $chat_id, $message ) {
		$url = 'https://api.telegram.org/bot' . rawurlencode( $bot_token ) . '/sendMessage';

		$payload = [
			'chat_id'                  => $chat_id,
			'text'                     => $message,
			'parse_mode'               => 'HTML',
			'disable_web_page_preview' => true,
		];

		return wp_remote_post( $url, [
			'timeout' => 15,
			'headers' => [
				'Content-Type' => 'application/json; charset=utf-8',
			],
			'body' => wp_json_encode( $payload ),
		] );
	}
}

new TV_Telegram_Simple_Webhook();