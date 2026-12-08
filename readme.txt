=== IBF-Anmeldung ===
Contributors: ambulante-dienste-ev
Tags: fortbildung, training, registration, warteliste, internal
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Verwaltung innerbetrieblicher Fortbildungen mit öffentlicher Anmeldung, Warteliste und Auswahlmodus — ohne externe Dienste und ohne Composer.

== Description ==

IBF-Anmeldung verwaltet innerbetriebliche Fortbildungen (Custom Post Type `ibf_fortbildung`) mit frei konfigurierbaren Anmeldefeldern, Datum/Uhrzeit, Ort, Zielgruppe, Anmeldeschluss und Kapazität.

Teilnehmende melden sich ohne Login über Shortcode `[ibf_anmeldung]` oder den Gutenberg-Block `flz-ibf/anmeldung` an; auf der Fortbildungs-Einzelansicht erscheint das Formular automatisch, sobald die Fortbildung sichtbar ist. Es wird kein Platzlimit beim Anmelden durchgesetzt; das Formular schließt automatisch am Anmeldeschluss. Doppelte Anmeldungen mit gleicher E-Mail werden pro Fortbildung verhindert, eine Eingangsbestätigung geht automatisch per E-Mail raus, und die Abmeldung erfolgt über einen token-gesicherten Link.

Die Verwaltung (Capability `ibf_verwaltung`) sieht je Fortbildung eine sortier- und filterbare Tabelle aller Anmeldungen mit Bulk-Aktionen, Kapazitätsanzeige und CSV-Export. Pro Anmeldung kann eine interne Notiz mit Tags vergeben werden (z. B. „mehrfach teilgenommen“); beim Fokus des Feldes stehen die Tags als Badges zur Verfügung, und die Tabelle lässt sich nach Notiz-Tags filtern und sortieren. Nach dem Anmeldeschluss (Auswahlmodus) können Anmeldungen bestätigt werden, bis die Kapazität erreicht ist; weitere Bestätigungen werden abgelehnt, die übrigen Anmeldungen auf die Warteliste gesetzt. Beim Abmelden einer bestätigten Person wird die älteste Wartelisten-Anmeldung vorgeschlagen und informiert.

Alle Daten bleiben auf dem eigenen Server; E-Mails laufen über die WordPress-eigene Mailfunktion mit konfigurierbarem Absender.

== Installation ==

1. Plugin installieren und aktivieren (legt die Rolle `ibf_verwalter` mit der Capability `ibf_verwaltung` an).
2. Fortbildungen unter „Fortbildungen" anlegen, Anmeldefelder konfigurieren.
3. Shortcode `[ibf_anmeldung]` oder Block `flz-ibf/anmeldung` auf einer Seite einfügen.
4. Absender für E-Mails unter „IBF-Einstellungen" konfigurieren.
