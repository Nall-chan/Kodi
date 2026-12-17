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

Dieses Modul bietet keine direkte Darstellung in der Visualisierung.

### Kachel Visualisierung

Keine Kachel-Visualisierung vorhanden.

### WebFront Visualisierung

Keine WebFront-Visualisierung vorhanden.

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