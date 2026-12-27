# HexaAddOns

Moduły-dodatki do HexaBuildera (wymaga HexaBuilder 1.8.0+ / PRO 2.2.0+, API rozszerzeń `HEXA_API_VERSION` 1).

## Repozytoria
- `rockettom/hexaaddons` (publiczne) – wersja Free, gałąź `main`.
- `rockettom/hexaaddons-pro` (prywatne) – wersja PRO: Free + `freemius/`, `src/Licensing/`, `src/Pro/`, `assets/pro/`. Zmiany Free robimy tutaj i przenosimy do PRO.

## Moduł
- Klasa dziedzicząca po `HexaAddOns\Module` (`slug()`, `title()`, `description()`, `tier()` free|pro, `problem()`, `widgets()`, `init()`, `activate()`, `deactivate()`), wpisana w `Modules::CLASSES`.
- Moduły Free: `src/Modules/<Nazwa>/`, zasoby `assets/<slug>/`. Moduły PRO: `src/Pro/<Nazwa>/`, zasoby `assets/pro/<slug>/` (build Free ich nie zawiera).
- Widgety modułu: klasy `HexaBuilder\Widgets\Widget_Base`, ID `hxa/<nazwa>`, klasy CSS `hxa-*`, `pack()` = `hxa-<slug modułu>`, `asset_base()` wskazuje folder zasobów modułu, `preview_mode()` = server.
- Licencja: HexaBuilder pyta filtrem `hexa_can_edit_pack`; moduły Free zawsze tak, PRO tylko z aktywną licencją HexaAddOns. Strony z widgetami zawsze się renderują.

## Ustawienia modułu
`Module::options()` opisuje pola (typy w `Admin\Options`), ekran ustawień buduje się sam. Odczyt: `Options::get( slug )` na stronie, `Options::stored( slug )` w `init()` (przed akcją `init` nie wolno wczytywać tłumaczeń). Własne opcje i pliki modułu sprząta `Module::uninstall()`.

Pole `url` widgetu z kluczem `'media' => array( 'audio' )` (typy MIME) dostaje w edytorze przycisk wyboru z biblioteki mediów (`Admin\Media_Field`). Przyciski w rogu ekranu mają w CSS dodawać `var(--hxa-lift, 0px)`, czyli wysokość paska ogłoszeń na dole.

## Formularze: punkty rozszerzeń
`hexa_addons_form_skip_fields`, `hexa_addons_form_check_field`, `hexa_addons_form_deliver`, `hexa_addons_form_attachments`, `hexa_addons_form_submitted` (opis w `Modules/Forms/Submit.php`); w przeglądarce zdarzenia `hxa:form-sent` i `hxa:form-invalid`.

## Zgody cookies
Cookie `hxa_consent=1.<wersja>.<preferencje><statystyka><marketing>.<czas>`, `window.hxaConsent.has( 'a' )`, zdarzenie `hxa:consent`. Skrypty z atrybutem `data-hxa-keep` nie są blokowane.

## Narzędzia
- `python3 tools/build-zip.py <folder>` – paczka ZIP ze sprawdzeniem zawartości (Free bez plików PRO i bez languages/).
- `python3 tools/make-mo.py` – kompiluje `languages/*.po` do `.mo`.
- `wp eval-file tests/limits_test.php` – test liczników prób i pobierania z cudzych adresów (0.8.2).
- `wp eval-file tests/forms_test.php` – test integracyjny modułu Formularze (WordPress z HexaBuilderem 1.8.0+).
- `wp eval-file tests/modules_test.php` – test pozostałych modułów Free.
- `wp eval-file tests/media_test.php` – test modułów Free z wersji 0.4.0.
- `wp eval-file tests/p6free_test.php` – kolejność wpisów, podmiana pliku, wyłączone komentarze i informacje o produkcie wymagane w UE (te ostatnie wymagają WooCommerce).
- `wp eval-file tests/p7free_test.php` – kontrola dostępności i deklaracja.
- `wp eval-file tests/tools_test.php` – test modułów Free z wersji 0.7.0 i 0.8.0 (część Omnibus wymaga WooCommerce).
