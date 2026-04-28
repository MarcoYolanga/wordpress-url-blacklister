<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$s = ublist_settings();
?>
<div class="wrap ublist">
	<h1>Url Blacklister — Impostazioni</h1>
	<?php UBList_Admin::notice(); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'ublist_save_settings' ); ?>
		<input type="hidden" name="action" value="ublist_save_settings">

		<table class="form-table">
			<tr>
				<th><label>Retention log (giorni)</label></th>
				<td><input type="number" name="settings[log_retention_days]" value="<?php echo (int) $s['log_retention_days']; ?>" min="1"></td>
			</tr>
			<tr>
				<th><label>Durata blocco IP di default (giorni)</label></th>
				<td>
					<input type="number" name="settings[block_default_days]" value="<?php echo (int) $s['block_default_days']; ?>" min="0">
					<p class="description">0 = permanente. Default: 7 giorni.</p>
				</td>
			</tr>
			<tr>
				<th><label>Header IP</label></th>
				<td>
					<select name="settings[ip_header]">
						<?php foreach ( [ 'auto' => 'Auto (CF → XFF → REMOTE)', 'remote' => 'Solo REMOTE_ADDR', 'xff' => 'X-Forwarded-For', 'cf' => 'CF-Connecting-IP' ] as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['ip_header'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label>Scrivi blocco in .htaccess</label></th>
				<td>
					<label><input type="checkbox" name="settings[write_htaccess]" value="1" <?php checked( ! empty( $s['write_htaccess'] ) ); ?>> Attivo</label>
					<p class="description">Disattiva su Nginx. Il blocco PHP runtime resta sempre attivo.</p>
				</td>
			</tr>
			<tr>
				<th><label>Path esclusi (uno per riga, glob)</label></th>
				<td><textarea name="settings[excluded_paths]" rows="4" cols="60"><?php echo esc_textarea( $s['excluded_paths'] ); ?></textarea></td>
			</tr>
			<tr>
				<th><label>IP esclusi (uno per riga, glob)</label></th>
				<td>
					<textarea name="settings[excluded_ips]" rows="4" cols="60"><?php echo esc_textarea( $s['excluded_ips'] ); ?></textarea>
					<p class="description">Questi IP non vengono mai bloccati né loggati.</p>
				</td>
			</tr>
		</table>

		<p><button class="button button-primary">Salva</button></p>
	</form>
</div>
