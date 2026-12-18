[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Einstellungen (KodiSettings)  <!-- omit in toc -->

Ermöglicht das Auslesen, Ändern und Zurücksetzen von Kodi-Einstellungen in IP-Symcon.

## Inhaltsverzeichnis  <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in IP-Symcon](#4-einrichten-der-instanzen-in-ip-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Lesen und Schreiben von Kodi-System- und Dienst-Einstellungen.
- Zurücksetzen von Einstellungen auf Werkseinstellungen.
- Anzeige von Einstellungen als Statusvariablen in IP-Symcon.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft       | Name         |   Typ   | Standardwert | Beschreibung                            |
| :---------------- | :----------- | :-----: | :----------: | :-------------------------------------- |
| Abfrage-Intervall | RefreshState | integer |      60      | Intervall der Werte-Abfrage in Sekunden |

Beispiel:

```php
IPS_SetProperty(12345, 'RefreshState', 60);
IPS_ApplyChanges(12345);
```

**Liste der Einstellungen:**

Die Liste im Aktionsbereich zeigt alle von Kodi gemeldeten und von Symcon steuerbaren Einstellungen:

- Das Symbol in der Spalte `Hilfe` zeigt bei einem Klick die Hilfe von Kodi zu dieser Einstellung an (nur vorhanden, wenn Kodi einen Hilfetext liefert).
- Die Spalte `Variablen-ID` zeigt die ID der Statusvariable, sofern eine angelegt wurde.
- Das Stift-Symbol in der Spalte `Erzeugen` legt nach einer Rückfrage die Statusvariable zur Einstellung an. Es wird nur angezeigt, wenn noch keine Variable existiert und die Einstellung als Variable abbildbar ist.
- Das Mülleimer-Symbol in der Spalte `Löschen` löscht nach einer Rückfrage die Statusvariable der Einstellung wieder. Es wird nur angezeigt, wenn eine Variable existiert. Ein von einer älteren Version dazu angelegtes Profil wird mit entfernt.

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch je nach ausgewählter Konfiguration angelegt.

| Name                     |  Typ  | Ident      | Beschreibung                               |
| :----------------------- | :---: | :--------- | :----------------------------------------- |
| Abgefragte Einstellungen | mixed | *Variiert* | Je nach konfigurierter Einstellung in Kodi |

## 6. Visualisierung

### Kachel Visualisierung

![Kachel Liste](imgs/tile_list.png)  

### WebFront Visualisierung

Das WebFront beschriftet Schalter immer mit `Off` und `On`.  

![Settings WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

```php
array|false KODISETTINGS_GetSettings(integer $InstanzID);
```

Liefert alle Einstellungen als Array.

Beispiel:

```php
$Settings = KODISETTINGS_GetSettings(12345); // 175 Einträge
// $Settings[0]: ['id' => 'gamesgeneral.enableautosave', 'label' => 'Autosave aktivieren (falls unterstützt)', 'enabled' => true, 'control' => ['type' => 'toggle', 'format' => 'boolean', ...], ...]
```

---

```php
bool|integer|string|array KODISETTINGS_GetSettingValue(integer $InstanzID, string $Setting);
```

Liefert den Wert der übergebenen Einstellung (z. B. `services.devicename`).

- `$Setting`: Die Id der Einstellung (`id`) aus `KODISETTINGS_GetSettings`.

Hinweis: Eine unbekannte Einstellung meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
$Wert = KODISETTINGS_GetSettingValue(12345, 'slideshow.staytime'); // 3
```

---

```php
bool KODISETTINGS_ResetSettingValue(integer $InstanzID, string $Setting);
```

Setzt eine Einstellung (z. B. `services.devicename`) auf Werkseinstellung zurück.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Setting`: Die Id der Einstellung (`id`) aus `KODISETTINGS_GetSettings`.

Hinweis: Diese Funktion wurde bei den Tests nicht ausgeführt.

---

```php
bool KODISETTINGS_SetSettingValueBoolean(integer $InstanzID, string $Setting, bool $Value);
bool KODISETTINGS_SetSettingValueInteger(integer $InstanzID, string $Setting, integer $Value);
bool KODISETTINGS_SetSettingValueString(integer $InstanzID, string $Setting, string $Value);
```

Schreibt den Wert in die angegebene Einstellung (`$Setting`).  
Liefert `true` bei Erfolg, sonst `false`.

- `$Setting`: Die Id der Einstellung (`id`) aus `KODISETTINGS_GetSettings`.
- `$Value`: Der neue Wert. Erlaubte Werte und Grenzen stehen in `KODISETTINGS_GetSettings` bei der Einstellung.

Hinweis: Der Typ muss zur Einstellung passen: `slideshow.staytime` ist eine Ganzzahl, `SetSettingValueBoolean`, `SetSettingValueString` und `SetSettingValueFloat` wurden von Kodi mit -32602 "Invalid params" abgelehnt. Ein Wert außerhalb des erlaubten Bereichs (getestet: 9999) meldet die Funktion mit "Fehler beim setzen der Einstellung.".

Beispiel:

```php
KODISETTINGS_SetSettingValueInteger(12345, 'slideshow.staytime', 5); // true
// KODISETTINGS_GetSettingValue(12345, 'slideshow.staytime') liefert danach 5
```

---

```php
bool KODISETTINGS_SetSettingValueFloat(integer $InstanzID, string $Setting, float $Value);
```

Setzt eine Einstellung vom Typ number (Kommazahl).  

- `$Setting`: Die Id der Einstellung (`id`) aus `KODISETTINGS_GetSettings`.
- `$Value`: Der neue Wert als Kommazahl. Erlaubte Grenzen stehen in `KODISETTINGS_GetSettings` bei der Einstellung.

Rückgabe: True bei Erfolg, false bei Fehler.

---

```php
false|array KODISETTINGS_GetSkinSettings(integer $InstanzID);
```

Liefert den aktiven Skin und dessen Einstellungen.  

Rückgabe: Array mit 'skin' und 'settings' (id, type, value) oder false bei Fehler.

Beispiel:

```php
$Skin = KODISETTINGS_GetSkinSettings(12345);
// ['skin' => 'skin.estuary', 'settings' => [['id' => 'MovieGenreFanart.path', 'type' => 'string', 'value' => ''], ...]] (53 Einstellungen)
```

---

```php
mixed KODISETTINGS_GetSkinSettingValue(integer $InstanzID, string $Setting);
```

Liefert den Wert einer Einstellung des aktiven Skins.  

- `$Setting`: Die Id der Skin-Einstellung (`id`) aus `KODISETTINGS_GetSkinSettings`. Welche es gibt, hängt vom aktiven Skin ab.

Rückgabe: Wert (bool oder string) oder NULL bei Fehler.

Hinweis: Eine unbekannte Skin-Einstellung meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
$Wert = KODISETTINGS_GetSkinSettingValue(12345, 'AutoScroll'); // false
```

---

```php
bool KODISETTINGS_SetSkinSettingValueBoolean(integer $InstanzID, string $Setting, bool $Value);
```

Setzt eine boolesche Einstellung des aktiven Skins.  

- `$Setting`: Die Id der Skin-Einstellung (`id`) aus `KODISETTINGS_GetSkinSettings`. Welche es gibt, hängt vom aktiven Skin ab.
- `$Value`: `true` oder `false`. Nur für Einstellungen mit `type` = `boolean`.

Rückgabe: True bei Erfolg, false bei Fehler.

Beispiel:

```php
KODISETTINGS_SetSkinSettingValueBoolean(12345, 'AutoScroll', true); // true
// KODISETTINGS_GetSkinSettingValue(12345, 'AutoScroll') liefert danach true
```

---

```php
bool KODISETTINGS_SetSkinSettingValueString(integer $InstanzID, string $Setting, string $Value);
```

Setzt eine Text-Einstellung des aktiven Skins.  

- `$Setting`: Die Id der Skin-Einstellung (`id`) aus `KODISETTINGS_GetSkinSettings`. Welche es gibt, hängt vom aktiven Skin ab.
- `$Value`: Der neue Text. Nur für Einstellungen mit `type` = `string`.

Rückgabe: True bei Erfolg, false bei Fehler.

Beispiel:

```php
KODISETTINGS_SetSkinSettingValueString(12345, 'MovieGenreFanart.path', 'special://profile/genres/'); // true
// KODISETTINGS_GetSkinSettingValue(12345, 'MovieGenreFanart.path') liefert danach 'special://profile/genres/'
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Einstellungen über Variablen im WebFront/Kachel verändern

## 9. Anhang

### 1. Changelog

[Changelog der Library](../README.md#2-changelog)

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

IPS-Modul:  
[Custom NC-SA](../LICENSE)