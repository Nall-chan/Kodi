[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Dateien (KodiFiles)  <!-- omit in toc -->

Ermöglicht das Auslesen von Medienquellen, Verzeichnissen und Datei-Eigenschaften von Kodi in IP-Symcon.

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

- Anzeige aller bekannten Medienquellen (`video`, `music`, `pictures`, `files`, `programs`).
- Navigation durch Verzeichnisstrukturen.
- Abruf von detaillierten Datei- und Verzeichniseigenschaften.
- Eigene Instanz-Kachel zum Durchsuchen der Quellen und zum Starten der Wiedergabe für die Kachel-Visualisierung.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Eingerichtete Quellen in Kodi

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

Keine spezifischen Eigenschaften vorhanden.

## 5. Statusvariablen

Keine automatischen Statusvariablen vorhanden.

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel zum Durchsuchen der Medienquellen von Kodi, getrennt nach `Video`, `Musik` und `Bilder`. Ein Klick auf eine Quelle oder einen Ordner öffnet den Inhalt, ein Klick auf eine Datei startet die Wiedergabe. Vorher fragt die Kachel nach, weil `Abspielen` die bisherige Playlist in Kodi ersetzt; `Anhängen` setzt den Eintrag stattdessen ans Ende der Playlist. `+` hängt eine Datei oder einen Ordner mit allen Unterordnern an die passende Playlist an.

- Der Pfad oben zeigt die geöffneten Ebenen (z. B. `Video › Filme`). Ein Klick auf einen Teil des Pfads springt dorthin, `←` geht eine Ebene zurück.
- In der kleinsten Größe (1 × 1) zeigt sie nur die Anzahl der Quellen.
- Mit genug Platz kommen die Suche und `↻` dazu. Die Suche findet Einträge im geöffneten Ordner, nicht in Unterordnern.
- Die Kachel zeigt Ordner und Dateien mit den üblichen Endungen des Medientyps. Ordner, deren Name mit einem Punkt beginnt (z. B. `.actors`), sind ausgeblendet.
- Kodi meldet Änderungen an Dateien nicht, `↻` liest den geöffneten Ordner neu ein.
- Ganze Quellen und Addons lassen sich nicht an die Playlist anhängen. Enthält ein Ordner keine passenden Dateien, meldet Kodi den Fehler „Invalid params“.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Dateien 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Dateien 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Dateien 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Dateien maximiert](imgs/tile_instance_max.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Das Modul legt auch keine Statusvariablen an, im WebFront erscheint daher nichts.

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

```php
array|false KODIFILES_GetSources(integer $InstanzID, string $Media);
```

Liefert alle bekannten Quellen nach Typ `$Media` (`video`, `music`, `pictures`, `files`, `programs`).  
Liefert ein Array mit den Quellen bei Erfolg, sonst `false`.

| Index |  Typ   | Beschreibung                |
| :---- | :----: | :-------------------------- |
| file  | string | Pfad/Verzeichnis der Quelle |
| label | string | Name der Quelle             |

Hinweis: Gültige Werte für `$Media`: `video`, `music`, `pictures`, `files` und `programs`; bei anderen Werten meldet die Funktion "Das Medium muss "video", "music", "pictures", "files" oder "programs" sein.". Für `files` liefert Kodi im Test eine leere Liste.

Beispiel:

```php
$Quellen = KODIFILES_GetSources(12345, 'music');
// [['label' => 'Musik', 'file' => 'smb://server/freigabe/'], ['label' => 'Musik-Addons', 'file' => 'addons://sources/audio/']]
```

---

```php
array|false KODIFILES_GetFileDetails(integer $InstanzID, string $File, string $Media);
```

Liefert alle Details einer Datei.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$File`: Vollständiger Pfad der Datei aus Sicht von Kodi, z. B. der Wert `file` aus `KODIFILES_GetDirectory`.
- `$Media`: Medientyp: `video`, `music`, `pictures`, `files` oder `programs`. Er bestimmt, welche Felder Kodi liefert.

Beispiel:

```php
$Datei = KODIFILES_GetFileDetails(12345, 'smb://server/freigabe/Bilder/bild.jpg', 'pictures');
// ['file' => 'smb://server/freigabe/Bilder/bild.jpg', 'mimetype' => 'image/jpeg', 'size' => 4018591, 'lastmodified' => '2010-06-17 20:42:23', ...] (10 Felder)
```

---

```php
array|false KODIFILES_GetDirectory(integer $InstanzID, string $Directory);
```

Liefert Inhaltsinformationen zu einem Verzeichnis.  
Liefert ein Array bei Erfolg, sonst `false`.

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z. B. der Wert `file` aus `KODIFILES_GetSources`.

Hinweis: Ein nicht erreichbarer oder unbekannter Pfad meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
$Eintraege = KODIFILES_GetDirectory(12345, 'smb://server/freigabe/Bilder/'); // 7 Einträge
// $Eintraege[0]: ['label' => 'Harry', 'file' => 'smb://server/freigabe/Bilder/Harry/', 'filetype' => 'directory', 'type' => 'unknown']
```

---

```php
array|false KODIFILES_GetDirectoryDetails(integer $InstanzID, string $Directory, string $Media);
```

Liefert den Inhalt eines Verzeichnisses mit allen Details.  
Liefert ein Array bei Erfolg, sonst `false`.

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z. B. der Wert `file` aus `KODIFILES_GetSources`.
- `$Media`: Medientyp: `video`, `music`, `pictures`, `files` oder `programs`. Kodi liefert nur passende Dateien und die Felder dieses Typs.

Beispiel:

```php
$Eintraege = KODIFILES_GetDirectoryDetails(12345, 'smb://server/freigabe/Bilder/', 'pictures'); // 7 Einträge
// $Eintraege[0]: ['label' => 'Harry', 'file' => 'smb://server/freigabe/Bilder/Harry/', 'filetype' => 'directory', 'thumbnail' => '', 'title' => '', 'type' => 'unknown']
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Keine Aktionen vorhanden.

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