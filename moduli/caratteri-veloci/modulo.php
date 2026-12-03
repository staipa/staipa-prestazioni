<?php
/**
 * Era il plugin: Staipa Caratteri Veloci
 * Description: Mostra subito il testo con un carattere di sistema mentre si caricano quelli del tema (font-display: swap) e fa scaricare per primi i due caratteri usati in apertura di pagina.
 * Version: 1.0.1
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

class StaipaCaratteriVeloci {

    /**
     * Valore predefinito dell'elenco (modificabile in Impostazioni → Staipa Prestazioni).
     * Caratteri da scaricare subito: quello del titolo principale (Oswald Bold)
     * e quello del testo (Roboto Regular). Percorsi relativi alla cartella del tema.
     * Meglio pochi: ogni preload toglie banda al resto della pagina.
     */
    const PRELOAD = [
        'assets/fonts/oswald/Oswald-Bold.woff2',
        'assets/fonts/roboto/Roboto-Regular.woff2',
    ];

    public function __construct() {
        // Caratteri definiti dal tema (theme.json) e dalla Libreria font di WordPress.
        add_filter('wp_theme_json_data_theme', [$this, 'swap']);
        add_filter('wp_theme_json_data_user', [$this, 'swap']);
        add_action('wp_head', [$this, 'preload'], 1);
    }

    /** Imposta font-display: swap su tutti i caratteri dichiarati. */
    public function swap($theme_json) {
        $data = $theme_json->get_data();
        if (empty($data['settings']['typography']['fontFamilies'])) {
            return $theme_json;
        }
        $changed = false;
        $data['settings']['typography']['fontFamilies'] = $this->walk($data['settings']['typography']['fontFamilies'], $changed);

        if (!$changed) {
            return $theme_json;
        }
        return $theme_json->update_with([
            'version'  => $data['version'] ?? 3,
            'settings' => ['typography' => ['fontFamilies' => $data['settings']['typography']['fontFamilies']]],
        ]);
    }

    /**
     * Cerca ovunque nella struttura gli elenchi "fontFace" e imposta swap.
     * Funziona sia con l'elenco piatto sia con quello diviso per origine (theme/custom).
     */
    private function walk($node, &$changed) {
        if (!is_array($node)) {
            return $node;
        }
        foreach ($node as $key => $value) {
            if ($key === 'fontFace' && is_array($value)) {
                foreach ($value as $i => $face) {
                    if (is_array($face) && ($face['fontDisplay'] ?? '') !== 'swap') {
                        $node[$key][$i]['fontDisplay'] = 'swap';
                        $changed = true;
                    }
                }
            } elseif (is_array($value)) {
                $node[$key] = $this->walk($value, $changed);
            }
        }
        return $node;
    }

    public function preload() {
        if (is_admin()) {
            return;
        }
        foreach (Staipa_Prestazioni::preload() as $file) {
            if (!file_exists(get_stylesheet_directory() . '/' . $file) && !file_exists(get_template_directory() . '/' . $file)) {
                continue; // tema cambiato o file spostato: non chiediamo file inesistenti
            }
            printf(
                '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
                esc_url(get_theme_file_uri($file))
            );
        }
    }
}

new StaipaCaratteriVeloci();
