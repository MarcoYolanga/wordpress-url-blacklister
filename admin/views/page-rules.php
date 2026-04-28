<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;
$table = $wpdb->prefix . UBLIST_TABLE_RULES;
$rules = $wpdb->get_results( "SELECT * FROM $table ORDER BY (expires_at IS NULL) DESC, expires_at DESC, id DESC" );
$settings = ublist_settings();
?>
<div class="wrap ublist">
	<h1>Url Blacklister — Regole</h1>
	<?php UBList_Admin::notice(); ?>

	<h2>Aggiungi regola</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ublist-add-rule">
		<?php wp_nonce_field( 'ublist_add_rule' ); ?>
		<input type="hidden" name="action" value="ublist_add_rule">
		<select name="type">
			<option value="ip">IP (blocca chi corrisponde)</option>
			<option value="url">URL (honeypot: chi lo visita viene bloccato)</option>
		</select>
		<input type="text" name="pattern" placeholder="es. 192.168.*.* oppure /goods.php*" required style="min-width:280px">
		<input type="text" name="note" placeholder="nota">
		<label>durata (giorni, vuoto = default <?php echo (int) $settings['block_default_days']; ?>, 0 = permanente)
			<input type="number" name="days" min="0" style="width:6em">
		</label>
		<button class="button button-primary">Aggiungi</button>
	</form>

	<h2 style="margin-top:2em">Regole attive e storiche</h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th>Tipo</th>
				<th>Pattern</th>
				<th>Nota</th>
				<th>Hits</th>
				<th>Creata</th>
				<th>Scadenza</th>
				<th>Azioni</th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rules ) ) : ?>
			<tr><td colspan="7">Nessuna regola.</td></tr>
		<?php else : foreach ( $rules as $r ) : ?>
			<tr>
				<td><strong><?php echo esc_html( strtoupper( $r->type ) ); ?></strong></td>
				<td><code><?php echo esc_html( $r->pattern ); ?></code></td>
				<td><?php echo esc_html( $r->note ); ?></td>
				<td><?php echo (int) $r->hits; ?></td>
				<td><?php echo esc_html( $r->created_at ); ?></td>
				<td><?php echo wp_kses_post( UBList_Admin::format_expiry( $r->expires_at ) ); ?></td>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'ublist_extend_rule' ); ?>
						<input type="hidden" name="action" value="ublist_extend_rule">
						<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
						<input type="number" name="days" value="<?php echo (int) $settings['block_default_days']; ?>" min="0" style="width:5em">
						<button class="button button-small">Estendi</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
						<?php wp_nonce_field( 'ublist_delete_rule' ); ?>
						<input type="hidden" name="action" value="ublist_delete_rule">
						<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
						<button class="button button-small button-link-delete" onclick="return confirm('Eliminare questa regola?');">Elimina</button>
					</form>
				</td>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>
</div>
