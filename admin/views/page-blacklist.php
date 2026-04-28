<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;
$table = $wpdb->prefix . UBLIST_TABLE_RULES;

$filter   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$show     = isset( $_GET['show'] ) ? sanitize_text_field( wp_unslash( $_GET['show'] ) ) : 'active';
$paged    = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );
$per_page = 100;
$offset   = ( $paged - 1 ) * $per_page;

$where  = [ "type = 'ip'", "pattern NOT LIKE '%*%'", "pattern NOT LIKE '%?%'" ];
$params = [];
if ( $show === 'active' ) {
	$where[] = '(expires_at IS NULL OR expires_at > NOW())';
} elseif ( $show === 'expired' ) {
	$where[] = '(expires_at IS NOT NULL AND expires_at <= NOW())';
}
if ( $filter !== '' ) {
	$where[]  = '(pattern LIKE %s OR note LIKE %s)';
	$like     = '%' . $wpdb->esc_like( $filter ) . '%';
	$params[] = $like;
	$params[] = $like;
}
$where_sql = implode( ' AND ', $where );

$total_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
$total     = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) ) : $wpdb->get_var( $total_sql ) );

$query    = "SELECT * FROM $table WHERE $where_sql ORDER BY (expires_at IS NULL) DESC, expires_at DESC, id DESC LIMIT %d OFFSET %d";
$rows     = $wpdb->get_results( $wpdb->prepare( $query, array_merge( $params, [ $per_page, $offset ] ) ) );
$total_pg = max( 1, (int) ceil( $total / $per_page ) );

$counts = $wpdb->get_row(
	"SELECT
		SUM(CASE WHEN type='ip' AND pattern NOT LIKE '%*%' AND pattern NOT LIKE '%?%' AND (expires_at IS NULL OR expires_at > NOW()) THEN 1 ELSE 0 END) AS active,
		SUM(CASE WHEN type='ip' AND pattern NOT LIKE '%*%' AND pattern NOT LIKE '%?%' AND expires_at IS NOT NULL AND expires_at <= NOW() THEN 1 ELSE 0 END) AS expired,
		SUM(CASE WHEN type='ip' AND pattern NOT LIKE '%*%' AND pattern NOT LIKE '%?%' THEN 1 ELSE 0 END) AS total
	 FROM $table"
);
?>
<div class="wrap ublist">
	<h1>Url Blacklister — Blacklist IP</h1>
	<?php UBList_Admin::notice(); ?>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( add_query_arg( [ 'page' => 'url-blacklister-blacklist', 'show' => 'active' ], admin_url( 'admin.php' ) ) ); ?>" class="<?php echo $show === 'active' ? 'current' : ''; ?>">Attivi <span class="count">(<?php echo (int) $counts->active; ?>)</span></a> |</li>
		<li><a href="<?php echo esc_url( add_query_arg( [ 'page' => 'url-blacklister-blacklist', 'show' => 'expired' ], admin_url( 'admin.php' ) ) ); ?>" class="<?php echo $show === 'expired' ? 'current' : ''; ?>">Scaduti <span class="count">(<?php echo (int) $counts->expired; ?>)</span></a> |</li>
		<li><a href="<?php echo esc_url( add_query_arg( [ 'page' => 'url-blacklister-blacklist', 'show' => 'all' ], admin_url( 'admin.php' ) ) ); ?>" class="<?php echo $show === 'all' ? 'current' : ''; ?>">Tutti <span class="count">(<?php echo (int) $counts->total; ?>)</span></a></li>
	</ul>

	<form method="get" class="ublist-filters" style="clear:both">
		<input type="hidden" name="page" value="url-blacklister-blacklist">
		<input type="hidden" name="show" value="<?php echo esc_attr( $show ); ?>">
		<label>Cerca IP o nota <input type="text" name="q" value="<?php echo esc_attr( $filter ); ?>" placeholder="es. 192.168 oppure auto:"></label>
		<button class="button">Filtra</button>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=url-blacklister-blacklist' ) ); ?>">Reset</a>
		<span class="ublist-count"><?php echo number_format_i18n( $total ); ?> risultati</span>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'ublist_bulk_delete_ips' ); ?>
		<input type="hidden" name="action" value="ublist_bulk_delete_ips">

		<div class="tablenav top">
			<button class="button" onclick="return confirm('Rimuovere gli IP selezionati dalla blacklist?');">Rimuovi selezionati</button>
		</div>

		<table class="widefat striped">
			<thead>
				<tr>
					<td class="check-column"><input type="checkbox" onclick="document.querySelectorAll('input[name=\'ids[]\']').forEach(c=>c.checked=this.checked)"></td>
					<th>IP</th>
					<th>Nota</th>
					<th>Hits</th>
					<th>Creata</th>
					<th>Scadenza</th>
					<th>Azioni</th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="7">Nessun IP in blacklist. I pattern con wildcard sono visibili nella pagina <a href="<?php echo esc_url( admin_url( 'admin.php?page=url-blacklister-rules' ) ); ?>">Regole</a>.</td></tr>
			<?php else : foreach ( $rows as $r ) : ?>
				<tr>
					<th class="check-column"><input type="checkbox" name="ids[]" value="<?php echo (int) $r->id; ?>"></th>
					<td><code><?php echo esc_html( $r->pattern ); ?></code></td>
					<td><?php echo esc_html( $r->note ); ?></td>
					<td><?php echo (int) $r->hits; ?></td>
					<td><?php echo esc_html( $r->created_at ); ?></td>
					<td><?php echo wp_kses_post( UBList_Admin::format_expiry( $r->expires_at ) ); ?></td>
					<td>
						<button type="button" class="button button-small" onclick="document.getElementById('ublist-del-<?php echo (int) $r->id; ?>').submit();return false;">Elimina</button>
					</td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>

		<?php if ( $total_pg > 1 ) : ?>
			<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo paginate_links( [
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => $total_pg,
				] );
				?>
			</div></div>
		<?php endif; ?>
	</form>

	<?php foreach ( $rows as $r ) : ?>
		<form id="ublist-del-<?php echo (int) $r->id; ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none">
			<?php wp_nonce_field( 'ublist_delete_rule' ); ?>
			<input type="hidden" name="action" value="ublist_delete_rule">
			<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
		</form>
	<?php endforeach; ?>
</div>
