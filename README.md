# Url Blacklister

Plugin WordPress per **monitorare la navigazione del sito**, individuare gli **URL più colpiti** (tipicamente da bot e scraper) e **bloccare gli IP** che li frequentano, con scadenza configurabile e supporto wildcard.

## Funzionalità principali

- **Logging di ogni richiesta** che arriva a WordPress (IP, URL, metodo, user agent, referer, timestamp) salvato in tabella custom nel database, popolato tramite hook `init`.
- **Aggregazione URL più visitati**: query sul log con normalizzazione del path (query string ignorata, `/goods.php?detail/123` e `/goods.php?detail/456` vengono contati insieme come `/goods.php`).
- **Blocco IP** con due livelli:
  - **PHP runtime** su `plugins_loaded` (priority 1): ogni richiesta viene controllata contro la blacklist e in caso di match risponde 403 prima del caricamento di WordPress.
  - **`.htaccess`** (Apache): scrittura automatica di un blocco `<RequireAll>` con `Require not ip ...` per bloccare gli IP letterali a livello server, anche per richieste che non passano da WordPress (file PHP esterni, statici).
- **Pattern URL honeypot**: regole `type=url` (es. `/special/*`); chi visita un URL che matcha viene **bloccato all'istante** (403) e il suo IP **auto-aggiunto** alla blacklist.
- **Wildcard glob** (`*` e `?`) per pattern IP e URL, valutate in PHP. I pattern IP con prefisso vengono tradotti automaticamente nella forma supportata da Apache (`192.168.*.*` → `Require not ip 192.168`).
- **Scadenza configurabile** per i blocchi (default: 7 giorni). 0 = permanente.
- **Cron giornalieri**:
  - retention log (default: 30 giorni)
  - purge regole scadute con rebuild `.htaccess`
- **Esclusioni**: path e IP/range che non devono mai essere loggati né bloccati (es. uffici interni).

## Struttura del codice

```
url-blacklister.php          # bootstrap, costanti, registrazione hook
includes/
  class-activator.php        # creazione tabelle (dbDelta) + cron
  class-deactivator.php      # cleanup .htaccess + cron
  class-glob.php             # conversione glob -> regex
  class-logger.php           # log richieste su 'init'
  class-blocker.php          # 403 runtime, gestione regole, cache transient
  class-htaccess.php         # scrittura blocco con insert_with_markers()
admin/
  class-admin.php            # menu, handler admin-post, AJAX
  views/
    page-log.php             # log paginato e filtrabile
    page-top-urls.php        # URL aggregati con bottone "blocca IP"
    page-blacklist.php       # blacklist IP letterali (multi-select + delete)
    page-rules.php           # regole IP/URL miste (gestione pattern)
    page-settings.php        # configurazione
assets/admin.css
uninstall.php                # drop tabelle + cleanup .htaccess + cron
```

## Tabelle database

Prefix WP standard (es. `wp_`).

### `wp_ublist_log`
Una riga per richiesta loggata.

| Campo | Tipo | Note |
|---|---|---|
| `id` | BIGINT PK | |
| `ts` | DATETIME | indice |
| `ip` | VARCHAR(45) | indice |
| `method` | VARCHAR(8) | GET/POST/... |
| `url_path` | VARCHAR(255) | path normalizzato senza query, indice |
| `url_full` | VARCHAR(2048) | URL completo originale |
| `status` | SMALLINT | codice HTTP (default 200) |
| `user_agent` | VARCHAR(512) | |
| `referer` | VARCHAR(512) | |

### `wp_ublist_rules`
Regole di blocco IP e URL pattern.

| Campo | Tipo | Note |
|---|---|---|
| `id` | BIGINT PK | |
| `type` | VARCHAR(8) | `'ip'` o `'url'` |
| `pattern` | VARCHAR(255) | glob (es. `192.168.*.*`, `/goods.php*`) |
| `note` | VARCHAR(255) | manuale, `auto: matched /special/*`, ecc. |
| `created_at` | DATETIME | |
| `expires_at` | DATETIME NULL | NULL = permanente |
| `hits` | BIGINT | volte in cui la regola ha bloccato |

## Pagine amministrazione

Menu top-level con icona scudo:

1. **Log navigazioni** — `WP_List_Table` con filtri data/IP/URL e azione "Blocca IP" per riga.
2. **URL più visitati** — top 100 path nel range temporale scelto, con bottoni:
   - "Blocca N IP": crea regole IP letterali per tutti gli IP distinti che hanno visitato quel path.
   - "+ Honeypot pattern": crea regola URL `type=url` per il path + `*`.
3. **Blacklist IP** — solo IP letterali (no wildcard), con bulk select/delete, ricerca, tab Attivi/Scaduti/Tutti.
4. **Regole** — vista mista IP+URL, con pattern wildcard, hits, scadenza, "Estendi"/"Elimina", form aggiunta manuale.
5. **Impostazioni** — retention log, durata blocco di default, header IP da usare (auto / REMOTE_ADDR / X-Forwarded-For / CF-Connecting-IP), toggle scrittura `.htaccess`, esclusioni path/IP.

## Hook utilizzati

| Hook | Priority | Scopo |
|---|---|---|
| `plugins_loaded` | 1 | Check IP + URL pattern, 403 immediato |
| `init` | 99 | Log richiesta in DB |
| `ublist_log_cleanup` (cron daily) | — | Pulizia log oltre retention |
| `ublist_rules_purge` (cron daily) | — | Eliminazione regole scadute + rebuild `.htaccess` |
| `register_activation_hook` | — | Crea tabelle, schedula cron |
| `register_deactivation_hook` | — | Pulisce `.htaccess`, rimuove cron |

## Sintassi wildcard

Glob semplice:

| Carattere | Significato |
|---|---|
| `*` | zero o più caratteri qualsiasi |
| `?` | esattamente un carattere |

Esempi:

- IP: `80.241.213.*`, `192.168.*.*`
- URL: `/goods.php*`, `/special/*`, `/wp-???/admin*`

I pattern IP con wildcard solo nei segmenti finali (es. `80.241.*.*`) vengono tradotti in Apache come prefisso (`Require not ip 80.241`); pattern non esprimibili (es. con `?` o wildcard a metà) restano gestiti solo dal blocker PHP, con commento in `.htaccess`.

## Esclusioni di default

```
/wp-admin
/wp-login.php
```

Configurabili nelle Impostazioni (un pattern per riga, glob).

## Performance

- Le regole attive sono cachate in **transient 5 minuti** (`ublist_active_ip_rules`, `ublist_active_url_rules`); la cache viene invalidata ad ogni `add/delete/extend`.
- Indici DB su `ts`, `ip`, `url_path` per le query del log e su `(type, pattern)` + `expires_at` per le regole.
- Il logging è un singolo `INSERT` non bloccante per la response.

## Disinstallazione

`uninstall.php` rimuove:
- tabelle `wp_ublist_log` e `wp_ublist_rules`
- option `ublist_settings`
- transient di cache
- cron `ublist_log_cleanup` / `ublist_rules_purge`
- blocco `# BEGIN UrlBlacklister` da `.htaccess`

## Limitazioni note

- Il logging avviene tramite hook WordPress `init`: **richieste che non raggiungono WP** (es. file PHP serviti direttamente da Apache come `/goods.php`, file statici) non compaiono nel log. Per quelle vale solo il blocco a livello `.htaccess`.
- Su ambienti **Nginx** la scrittura `.htaccess` è inutile: disattivarla nelle Impostazioni e affidarsi al blocco PHP.
- Il match wildcard URL è case-sensitive; quello IP è case-insensitive.
