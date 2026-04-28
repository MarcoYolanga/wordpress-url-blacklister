<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;
$table = $wpdb->prefix . UBLIST_TABLE_LOG;

$filter_ip   = isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
$filter_url  = isset( $_GET['url'] ) ? sanitize_text_field( wp_unslash( $_GET['url'] ) ) : '';
$filter_from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
$filter_to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
$paged       = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );
$per_page    = 50;
$offset      = ( $paged - 1 ) * $per_page;

$where  = [ '1=1' ];
$params = [];
if ( $filter_ip !== '' ) {
	$where[]  = 'ip = %s';
	$params[] = $filter_ip;
}
if ( $filter_url !== '' ) {
	$where[]  = 'url_path LIKE %s';
	$params[] = '%' . $wpdb->esc_like( $filter_url ) . '%';
}
if ( $filter_from !== '' ) {
	$where[]  = 'ts >= %s';
	$params[] = $filter_from . ' 00:00:00';
}
if ( $filter_to !== '' ) {
	$where[]  = 'ts <= %s';
	$params[] = $filter_to . ' 23:59:59';
}
$where_sql = implode( ' AND ', $where );

$total_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
$total     = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) ) : $wpdb->get_var( $total_sql ) );

$query = "SELECT * FROM $table WHERE $where_sql ORDER BY ts DESC LIMIT %d OFFSET %d";
$rows  = $wpdb->get_results( $wpdb->prepare( $query, array_merge( $params, [ $per_page, $offset ] ) ) );

$total_pages = max( 1, (int) ceil( $total / $per_page ) );
?>
<div class="wrap ublist">
	<h1>Url Blacklister — Log navigazioni</h1>
	<?php UBList_Admin::notice(); ?>

	<form method="get" class="ublist-filters">
		<input type="hidden" name="page" value="url-blacklister">
		<label>IP <input type="text" name="ip" value="<?php echo esc_attr( $filter_ip ); ?>"></label>
		<label>URL contiene <input type="text" name="url" value="<?php echo esc_attr( $filter_url ); ?>"></label>
		<label>Da <input type="date" name="from" value="<?php echo esc_attr( $filter_from ); ?>"></label>
		<label>A <input type="date" name="to" value="<?php echo esc_attr( $filter_to ); ?>"></label>
		<button class="button">Filtra</button>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=url-blacklister' ) ); ?>">Reset</a>
		<span class="ublist-count"><?php echo number_format_i18n( $total ); ?> righe</span>
	</form>

	<table class="widefat striped">
		<thead>
			<tr>
				<th>Data</th>
				<th>IP</th>
				<th>Metodo</th>
				<th>URL</th>
				<th>UA</th>
				<th></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr><td colspan="6">Nessuna riga.</td></tr>
		<?php else : foreach ( $rows as $row ) : ?>
			<tr>
				<td><?php echo esc_html( $row->ts ); ?></td>
				<td><code><?php echo esc_html( $row->ip ); ?></code></td>
				<td><?php echo esc_html( $row->method ); ?></td>
				<td title="<?php echo esc_attr( $row->url_full ); ?>"><?php echo esc_html( mb_strimwidth( $row->url_full, 0, 120, '…' ) ); ?></td>
				<td title="<?php echo esc_attr( $row->user_agent ); ?>"><?php echo esc_html( mb_strimwidth( $row->user_agent, 0, 60, '…' ) ); ?></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'ublist_block_ip' ); ?>
						<input type="hidden" name="action" value="ublist_block_ip">
						<input type="hidden" name="ip" value="<?php echo esc_attr( $row->ip ); ?>">
						<input type="hidden" name="note" value="dal log">
						<button class="button button-small">Blocca IP</button>
					</form>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo paginate_links( [
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => $total_pages,
			] );
			?>
		</div></div>
	<?php endif; ?>
</div>
