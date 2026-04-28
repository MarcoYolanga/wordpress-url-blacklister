<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;
$table = $wpdb->prefix . UBLIST_TABLE_LOG;

$days = isset( $_GET['days'] ) ? max( 1, (int) $_GET['days'] ) : 7;
$rows = $wpdb->get_results( $wpdb->prepare(
	"SELECT url_path, COUNT(*) AS hits, COUNT(DISTINCT ip) AS ips
	   FROM $table
	  WHERE ts >= (NOW() - INTERVAL %d DAY)
	  GROUP BY url_path
	  ORDER BY hits DESC
	  LIMIT 100",
	$days
) );
?>
<div class="wrap ublist">
	<h1>Url Blacklister — URL più visitati</h1>
	<?php UBList_Admin::notice(); ?>

	<form method="get" class="ublist-filters">
		<input type="hidden" name="page" value="url-blacklister-top">
		<label>Ultimi <input type="number" name="days" value="<?php echo esc_attr( $days ); ?>" min="1" style="width:5em"> giorni</label>
		<button class="button">Aggiorna</button>
	</form>

	<p class="description">Path normalizzati (query string ignorata). I bottoni creano regole con scadenza pari al default in Impostazioni.</p>

	<table class="widefat striped">
		<thead>
			<tr>
				<th>URL path</th>
				<th>Visite</th>
				<th>IP distinti</th>
				<th>Azioni</th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr><td colspan="4">Nessun dato nel range selezionato.</td></tr>
		<?php else : foreach ( $rows as $r ) : ?>
			<tr>
				<td><code><?php echo esc_html( $r->url_path ); ?></code></td>
				<td><?php echo number_format_i18n( $r->hits ); ?></td>
				<td><?php echo number_format_i18n( $r->ips ); ?></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'ublist_block_url_ips' ); ?>
						<input type="hidden" name="action" value="ublist_block_url_ips">
						<input type="hidden" name="url_path" value="<?php echo esc_attr( $r->url_path ); ?>">
						<button class="button button-small" onclick="return confirm('Bloccare tutti gli IP che hanno visitato <?php echo esc_js( $r->url_path ); ?>?');">Blocca <?php echo (int) $r->ips; ?> IP</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'ublist_add_url_pattern' ); ?>
						<input type="hidden" name="action" value="ublist_add_url_pattern">
						<input type="hidden" name="pattern" value="<?php echo esc_attr( rtrim( $r->url_path, '/' ) . '*' ); ?>">
						<button class="button button-small" title="Crea pattern URL: chiunque visiti URL che inizia con questo path verrà bloccato">+ Honeypot pattern</button>
					</form>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
