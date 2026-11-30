# Albion Market Tracker

Pierwszy etap wtyczki WordPress do zapisywania i śledzenia własnych ofert
sprzedaży w Albion Online.

## Instalacja

1. Skopiuj `php-plugin.php` do osobnego katalogu
   `wp-content/plugins/albion-market-tracker/`.
2. Włącz **Albion Market Tracker** w panelu WordPress.
3. Utwórz stronę i dodaj shortcode `[albion_market_tracker]`.
4. Zalogowani użytkownicy mogą zapisywać swoje oferty i oznaczać je jako
   sprzedane lub anulowane.

Przy aktywacji wtyczki tabela `wp_albion_market_orders` (z prefiksem ustawionym
przez instalację WordPress) jest tworzona w tej samej bazie danych, z której
korzysta WordPress. Jeśli WordPress działa z bazą w kontenerze Docker, wtyczka
używa tej bazy przez `$wpdb` — nie wymaga osobnego połączenia ani kontenera.
Każda oferta jest przypisana do konta WordPress użytkownika, który ją dodał.
