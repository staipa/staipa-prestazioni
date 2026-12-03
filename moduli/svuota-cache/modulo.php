<?php
/**
 * Era il plugin: Staipa Fastest Cache Scheduler
 * Description: Svuota automaticamente la cache di WP Fastest Cache in date configurabili dal backend.
 * Version: 1.3
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

class StaipaFastestCacheScheduler {

    const OPTION   = 'staipa_cache_dates';
    const HOOK     = 'staipa_clear_cache_event';
    const VERSION  = '1.3';
    const VER_OPT  = 'staipa_cache_scheduler_version';
    const HOUR     = 3; // ora locale (fuso del sito) in cui svuotare la cache

    public function __construct() {
        add_action(self::HOOK, [$this, 'clear_cache']);

        // La pagina delle impostazioni ora è dentro Impostazioni → Staipa Prestazioni.
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_init', [$this, 'maybe_upgrade_or_heal']);

        // Ripianifica solo quando le date cambiano, non a ogni richiesta.
        add_action('add_option_' . self::OPTION, [$this, 'reschedule']);
        add_action('update_option_' . self::OPTION, [$this, 'reschedule']);
        add_action('delete_option_' . self::OPTION, [$this, 'reschedule']);
    }

    /* ------------------------------------------------------------------
     * Pianificazione
     * ------------------------------------------------------------------ */

    /**
     * Cancella ogni evento del plugin e pianifica un singolo evento
     * alla prossima data utile. Dopo l'esecuzione si ripianifica da solo.
     */
    public function reschedule() {
        wp_unschedule_hook(self::HOOK);

        $next = $this->next_timestamp(get_option(self::OPTION, []));
        if ($next) {
            wp_schedule_single_event($next, self::HOOK);
        }
    }

    /**
     * Restituisce il timestamp della prossima data configurata, alle HOUR
     * nel fuso orario del sito, oppure null se non ci sono date valide.
     */
    private function next_timestamp($dates) {
        if (empty($dates) || !is_array($dates)) {
            return null;
        }

        $tz   = wp_timezone();
        $now  = new DateTimeImmutable('now', $tz);
        $year = (int) $now->format('Y');
        $best = null;

        foreach ($dates as $date) {
            $day   = isset($date['day'])   ? (int) $date['day']   : 0;
            $month = isset($date['month']) ? (int) $date['month'] : 0;
            if ($day < 1 || $month < 1) {
                continue;
            }

            // Cerca il primo anno in cui la data esiste ed è nel futuro
            // (gestisce il 29 febbraio e le date impossibili come il 31/4).
            for ($y = $year; $y <= $year + 8; $y++) {
                if (!checkdate($month, $day, $y)) {
                    continue;
                }
                $candidate = $now->setDate($y, $month, $day)->setTime(self::HOUR, 0, 0);
                if ($candidate > $now) {
                    $ts = $candidate->getTimestamp();
                    if ($best === null || $ts < $best) {
                        $best = $ts;
                    }
                    break;
                }
            }
        }

        return $best;
    }

    /**
     * Solo in admin, a costo quasi nullo (il cron è già in memoria):
     * - alla prima esecuzione della 1.3 rimuove i vecchi eventi "yearly";
     * - se l'evento è sparito (es. cron non salvato) lo ricrea.
     */
    public function maybe_upgrade_or_heal() {
        if (get_option(self::VER_OPT) !== self::VERSION) {
            $this->reschedule();
            update_option(self::VER_OPT, self::VERSION, false);
            return;
        }

        if (!wp_next_scheduled(self::HOOK) && $this->next_timestamp(get_option(self::OPTION, []))) {
            $this->reschedule();
        }
    }

    public function clear_cache() {
        if (function_exists('wpfc_clear_all_cache')) {
            wpfc_clear_all_cache(true);
            error_log('[StaipaCacheScheduler] Cache svuotata: ' . wp_date('Y-m-d H:i:s'));
        }
        // Pianifica la prossima data.
        $this->reschedule();
    }

    public static function deactivate() {
        wp_unschedule_hook(self::HOOK);
        delete_option(self::VER_OPT);
    }

    /* ------------------------------------------------------------------
     * Impostazioni
     * ------------------------------------------------------------------ */

    public function add_admin_menu() {
        add_options_page(
            'Cache Scheduler',
            'Cache Scheduler',
            'manage_options',
            'staipa-cache-scheduler',
            [$this, 'settings_page']
        );
    }

    public function register_settings() {
        register_setting('staipa_cache_scheduler', self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_dates'],
            'default'           => [],
        ]);
    }

    /**
     * Tiene solo righe valide, toglie i doppioni, rinumera gli indici
     * e ordina per mese e giorno.
     */
    public function sanitize_dates($input) {
        $clean = [];
        if (is_array($input)) {
            foreach ($input as $row) {
                $day   = isset($row['day'])   ? (int) $row['day']   : 0;
                $month = isset($row['month']) ? (int) $row['month'] : 0;
                if ($day >= 1 && $day <= 31 && $month >= 1 && $month <= 12) {
                    $clean[$month . '-' . $day] = ['day' => $day, 'month' => $month];
                }
            }
        }
        uasort($clean, function ($a, $b) {
            return [$a['month'], $a['day']] <=> [$b['month'], $b['day']];
        });
        return array_values($clean);
    }

    public function settings_page() {
        $dates = get_option(self::OPTION, []);
        if (!is_array($dates)) {
            $dates = [];
        }
        $next = wp_next_scheduled(self::HOOK);
        $name = esc_attr(self::OPTION);
        ?>
        <div>
            <p>
                <?php if ($next): ?>
                    Prossimo svuotamento: <strong><?php echo esc_html(wp_date('j F Y, H:i', $next)); ?></strong>
                <?php else: ?>
                    Nessuno svuotamento pianificato.
                <?php endif; ?>
            </p>
            <form method="post" action="options.php">
                <?php settings_fields('staipa_cache_scheduler'); ?>
                <table class="form-table" id="staipa-dates-table">
                    <tr>
                        <th>Giorno</th>
                        <th>Mese</th>
                        <th>Azioni</th>
                    </tr>
                    <?php foreach ($dates as $i => $date): ?>
                    <tr>
                        <td><input type="number" name="<?php echo $name; ?>[<?php echo (int) $i; ?>][day]" min="1" max="31" value="<?php echo esc_attr($date['day']); ?>"></td>
                        <td><input type="number" name="<?php echo $name; ?>[<?php echo (int) $i; ?>][month]" min="1" max="12" value="<?php echo esc_attr($date['month']); ?>"></td>
                        <td><button class="button remove-row">Rimuovi</button></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <p><button type="button" class="button" id="add-row">Aggiungi data</button></p>
                <?php submit_button('Salva le date'); ?>
            </form>
        </div>
        <script>
        document.getElementById('add-row').addEventListener('click', function () {
            const table = document.getElementById('staipa-dates-table');
            const key = 'n' + Date.now(); // indice univoco: niente sovrascritture dopo una rimozione
            const row = table.insertRow(-1);
            row.innerHTML = `
                <td><input type="number" name="<?php echo $name; ?>[${key}][day]" min="1" max="31" value=""></td>
                <td><input type="number" name="<?php echo $name; ?>[${key}][month]" min="1" max="12" value=""></td>
                <td><button class="button remove-row">Rimuovi</button></td>
            `;
        });

        document.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('remove-row')) {
                e.preventDefault();
                e.target.closest('tr').remove();
            }
        });
        </script>
        <?php
    }
}

$GLOBALS['staipa_prestazioni_svuota_cache'] = new StaipaFastestCacheScheduler();