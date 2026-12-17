[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Benutzeroberfläche (KodiGUI)  <!-- omit in toc -->

Ermöglicht die Steuerung sowie die Darstellung der Benutzeroberfläche (GUI) von Kodi in IP-Symcon.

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

- Anzeige und Steuerung des aktuellen Kodi-Fensters.
- Umschalten von Vollbildmodus und Fensterwechsel.
- Anzeige des aktuellen Skins.
- Statusüberwachung des Bildschirmschoners.
- Anzeige des Energiesparmodus des Bildschirms (DPMS).
- Versenden von Benachrichtigungen an den Bildschirm.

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

| Eigenschaft              | Name               |   Typ   | Standardwert | Beschreibung                                    |
| :----------------------- | :----------------- | :-----: | :----------: | :---------------------------------------------- |
| Zeige Aktuelles Fenster  | showCurrentWindow  | boolean |     true     | Statusvariable für aktuelles Fenster verwenden  |
| Zeige Aktuelle Steuerung | showCurrentControl | boolean |     true     | Statusvariable für aktuelle Steuerung verwenden |
| Zeige Skin               | showSkin           | boolean |     true     | Statusvariable für Skin verwenden               |
| Zeige Vollbildmodus      | showFullscreen     | boolean |     true     | Statusvariable für Vollbildmodus verwenden      |
| Zeige Bildschirmschoner  | showScreensaver    | boolean |     true     | Statusvariable für Bildschirmschoner verwenden  |
| Zeige DPMS               | showDpms           | boolean |    false     | Statusvariable für den Energiesparmodus des Bildschirms (DPMS) verwenden |

Beispiel:

```php
IPS_SetProperty(12345, 'showCurrentWindow', false);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name                   | Ident            |   Typ   | Beschreibung                                                     |
| :--------------------- | :--------------- | :-----: | :--------------------------------------------------------------- |
| Aktuelles Fenster      | currentwindow    | string  | Name des aktuell geöffneten Fensters                             |
| Aktuelles Fenster (id) | _currentwindowid | integer | ID des aktuellen Fensters (ausgeblendet)                         |
| Aktuelles Control      | currentcontrol   | string  | Aktuell fokussiertes Element (ausgeblendet)                      |
| Aktuelles Skin         | skin             | string  | Name des aktiven Skins                                           |
| Aktuelles Skin (id)    | _skinid          | string  | ID des aktiven Skins (ausgeblendet)                              |
| Vollbild               | fullscreen       | boolean | Vollbild ein / aus                                               |
| Bildschirmschoner      | screensaver      | boolean | Bildschirmschoner ein / aus                                      |
| Bildschirm aus (DPMS)  | dpms             | boolean | Bildschirm im Energiesparmodus (nur Anzeige, nicht live geprüft) |

## 6. Visualisierung

### Kachel Visualisierung

![Kachel Liste](imgs/tile_list.png)  

### WebFront Visualisierung

Das WebFront zeigt die Symbole der Variablen `Vollbild`, `Bildschirmschoner` und `Bildschirm aus (DPMS)` nicht an und beschriftet Schalter immer mit `Off` und `On`.  

![GUI WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

```php
bool KODIGUI_SetFullscreen(integer $InstanzID, bool $Value);
```

De-/Aktiviert den Vollbildmodus.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: True für Vollbild aktiv, False bei inaktiv.

Hinweis: Im Test lieferte `SetFullscreen(12345, true)` den Fehler "Fehler beim Setzen des Vollbildmodus." (Kodi zeigte das Fenster "Bilder" ohne Wiedergabe), `false` lieferte `true`.

Beispiel:

```php
KODIGUI_SetFullscreen(12345, false); // true
```

---

```php
bool KODIGUI_ActivateWindow(integer $InstanzID, string $Window);
```

Aktiviert ein bestimmtes Fenster in Kodi.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Window`: Name des Fensters, z. B. `home`, `videos`, `music`, `pictures`, `programs`, `tvchannels`, `tvguide`, `radiochannels`, `radioguide`, `favouritesbrowser`, `filemanager`, `weather`, `systeminfo`, `settings` oder `shutdownmenu`.

Hinweis: Ein unbekannter Fenstername wird von Kodi mit -32602 abgelehnt.

Beispiel:

```php
KODIGUI_ActivateWindow(12345, 'home'); // true
```

---

```php
bool KODIGUI_ActivateWindowEx(integer $InstanzID, string $Window, string $Parameter);
```

Aktiviert ein Fenster mit einem Parameter (z.B. einem Pfad oder einer Datenbank-URL wie musicdb://albums/).  

- `$Window`: Name des Fensters, z. B. `home`, `videos`, `music`, `pictures`, `programs`, `tvchannels`, `tvguide`, `radiochannels`, `radioguide`, `favouritesbrowser`, `filemanager`, `weather`, `systeminfo`, `settings` oder `shutdownmenu`.
- `$Parameter`: Ziel innerhalb des Fensters: ein Name wie `movietitles`, ein Pfad oder eine Datenbank-URL wie `musicdb://albums/235/`.

Rückgabe: true bei Erfolg, sonst false.

Beispiel:

```php
KODIGUI_ActivateWindowEx(12345, 'videos', 'movietitles'); // true
```

---

```php
bool KODIGUI_ShowNotification(integer $InstanzID, string $Title, string $Message, string $Image, integer $Timeout);
```

Erzeugt eine Benachrichtigung auf dem Kodi-Bildschirm.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Title`: Der Titel der Benachrichtigung.
- `$Message`: Der Text der Benachrichtigung.
- `$Image`: Symbol: `info`, `warning`, `error` oder der Pfad zu einem Bild; leer für kein Symbol.
- `$Timeout`: Anzeigedauer in Millisekunden (mindestens 1500); 0 für den Standard von Kodi (5000).

Beispiel:

```php
KODIGUI_ShowNotification(12345, 'Symcon', 'Testmeldung', '', 3000); // true
KODIGUI_ShowNotification(12345, 'Symcon', 'Mit Symbol', 'info', 3000); // true
```

---

```php
bool KODIGUI_ActivateScreenSaver(integer $InstanzID);
```

Startet den Bildschirmschoner von Kodi.  

Rückgabe: true bei erfolgreicher Ausführung, sonst false.

Beispiel:

```php
KODIGUI_ActivateScreenSaver(12345); // true
```

---

```php
bool KODIGUI_DeactivateScreenSaver(integer $InstanzID);
```

Beendet den Bildschirmschoner von Kodi. Kodi kennt dafür keine eigene Methode,  
jede Eingabe beendet ihn. Gesendet wird die Eingabeaktion 'noop', welche sonst nichts auslöst.  

Rückgabe: true bei erfolgreicher Ausführung, sonst false.

Beispiel:

```php
KODIGUI_DeactivateScreenSaver(12345); // true
```

---

```php
false|array KODIGUI_GetInfoLabels(integer $InstanzID, array $Labels);
```

Liest InfoLabels von Kodi aus (z.B. 'System.BuildVersion', 'Player.Title', 'Weather.Temperature').  

- `$Labels`: Array mit den Namen der InfoLabels. Alle Namen stehen in der [Dokumentation von Kodi](https://kodi.wiki/view/InfoLabels).

Rückgabe: Array InfoLabel => Wert (String) oder false bei Fehler.

Hinweis: Eine leere Liste meldet die Funktion mit "Keine Einträge zum Abfragen angegeben.".

Beispiel:

```php
$Labels = KODIGUI_GetInfoLabels(12345, ['System.Time', 'System.CurrentWindow', 'System.BuildVersion']);
// ['System.BuildVersion' => '21.3 (21.3.0) Git:20251031-a3a448d26b', 'System.CurrentWindow' => 'Bilder', 'System.Time' => '16:59']
```

---

```php
false|array KODIGUI_GetInfoBooleans(integer $InstanzID, array $Booleans);
```

Liest boolesche Bedingungen von Kodi aus (z.B. 'Player.Playing', 'System.ScreenSaverActive').  

- `$Booleans`: Array mit den Namen der Bedingungen. Alle Namen stehen in der [Dokumentation von Kodi](https://kodi.wiki/view/List_of_boolean_conditions).

Rückgabe: Array Bedingung => Wert oder false bei Fehler.

Beispiel:

```php
$Werte = KODIGUI_GetInfoBooleans(12345, ['System.ScreenSaverActive', 'Player.HasMedia', 'System.IsFullscreen']);
// ['Player.HasMedia' => false, 'System.IsFullscreen' => false, 'System.ScreenSaverActive' => true]
```

---

```php
bool KODIGUI_RequestState(integer $InstanzID, string $Ident);
```

Fragt Werte von Kodi ab und aktualisiert die zugehörigen Statusvariablen.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Ident`: `currentwindow`, `currentcontrol`, `skin`, `fullscreen` oder `ALL` für alle Werte (Groß- und Kleinschreibung beachten).

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Vollbildmodus über Checkbox
- Fensterwechsel über Auswahlmenü
- Benachrichtigungen versenden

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