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

## Narzędzia
- `python3 tools/build-zip.py <folder>` – paczka ZIP ze sprawdzeniem zawartości (Free bez plików PRO i bez languages/).
- `python3 tools/make-mo.py` – kompiluje `languages/*.po` do `.mo`.
- `wp eval-file tests/forms_test.php` – test integracyjny modułu Formularze (WordPress z HexaBuilderem 1.8.0+).
