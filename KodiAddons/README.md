[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Erweiterungen (KodiAddons)  <!-- omit in toc -->

Ermöglicht das Verwalten, Ausführen und Darstellen von Kodi-Addons in IP-Symcon.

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

- Verwaltung von Kodi-Addons (Anzeige, Aktivierung/Deaktivierung).
- Ausführen von Addons mit optionalen Parametern.
- Eigene Instanz-Kachel mit Schaltern, Auswahl und Suche für die Kachel-Visualisierung.
- HTML-Tabelle mit den Addons für das WebFront.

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

| Eigenschaft                 | Name                          |   Typ   | Standardwert | Beschreibung                         |
| :-------------------------- | :---------------------------- | :-----: | :----------: | :----------------------------------- |
| Addons als HTML-Box anlegen | showAddonlist                 | boolean |    false     | HTML-Tabelle mit den Addons erzeugen |
| Aussehen der HTML-Box       | Table, Columns, Rows, Buttons | string  | siehe unten  | Design der HTML-Tabelle              |
| Breite der Vorschau         | ThumbSize                     | integer |     100      | Breite der Thumbnails in Pixeln      |

**Aussehen der HTML-Box:**

Spalten, Farben und CSS der Addon-Tabelle werden in vier Listen eingestellt. Die Listen liegen im Formular im Bereich `HTML-Box (WebFront)` unter `Aussehen der HTML-Box` und sind nur sichtbar, wenn die HTML-Box eingeschaltet ist.

| Liste   | Inhalt                                                                                                                                                      |
| :------ | :---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tabelle | CSS für die Tags `<table>`, `<thead>`, die Kopfzeile (`<thead><tr>`) und `<tbody>`                                                                          |
| Spalten | Je Datenfeld: sichtbar, Position, Überschrift, Breite (em), Ausrichtung, Textfarbe der Überschrift und zusätzliches CSS für Überschrift und Zellen          |
| Zeilen  | Hintergrundfarbe, Textfarbe und zusätzliches CSS für gerade und ungerade Zeilen                                                                             |
| Buttons | CSS der Klassen für die Schaltflächen in der Tabelle: `isenabled`/`isdisabled` (Zustand), `doenabled`/`dodisabled` (schalten) und `execute` (Addon starten) |

Die Eigenschaften `Table`, `Columns`, `Rows` und `Buttons` sind JSON-Strings (Arrays der Listeneinträge) und können per `IPS_SetProperty` gesetzt werden. Einfacher ist das Bearbeiten im Formular.

> [!NOTE]
> Bis Version 3.02 wurde das Aussehen über ein verstecktes Konfigurations-Skript unterhalb der Instanz eingestellt. Beim Update wird dessen Inhalt einmalig in die Listen übernommen. Das Skript wird danach nicht mehr benutzt und kann gelöscht werden.

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name   | Ident     |  Typ   | Beschreibung                                                                                          |
| :----- | :-------- | :----: | :---------------------------------------------------------------------------------------------------- |
| Addons | Addonlist | string | HTML-Box mit der Liste der installierten Addons (Profil `~HTMLBox`), nur bei eingeschalteter HTML-Box |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel mit den startbaren Addons (Plugins und Skripte). Der Schalter aktiviert oder deaktiviert ein Addon, `Ausführen` startet es. Deaktivierte Addons lassen sich nicht starten.

- In der kleinsten Größe (1 × 1) zeigt sie nur die Anzahl der aktiven und aller Addons.
- Mit genug Platz kommen die Auswahl `Alle`, `Aktiv` und `Inaktiv`, die Suche und `↻` dazu.
- Werden Addons in Kodi selbst geändert, liest `↻` die Liste neu ein.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.
- Die eigene Kachel hängt nicht von der Eigenschaft `Addons als HTML-Box anlegen` ab.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Addons 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Addons 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Addons 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Addons maximiert](imgs/tile_instance_max.png)  

**HTML-Box:**

![Kachel HTML-Box](imgs/tile_html.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheint die HTML-Box. Eingeschaltet wird sie in der Konfiguration im Bereich `HTML-Box (WebFront)` mit `Addons als HTML-Box anlegen`. Bei neu angelegten Instanzen ist sie ausgeschaltet.

![Addon WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

```php
bool KODIADDONS_ExecuteAddon(integer $InstanzID, string $AddonId);
```

Startet das in `$AddonId` übergebene Addon.  
Liefert `true` bei Erfolg, sonst `false`.

Hinweis: Eine unbekannte Addon-ID meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
KODIADDONS_ExecuteAddon(12345, 'plugin.audio.shoutcast'); // true
```

---

```php
bool KODIADDONS_ExecuteAddonWait(integer $InstanzID, string $AddonId);
```

Startet das in `$AddonId` übergebene Addon und wartet auf die Ausführung.  
Liefert `true` bei Erfolg, sonst `false`.

Beispiel:

```php
KODIADDONS_ExecuteAddonWait(12345, 'plugin.audio.shoutcast'); // true
```

---

```php
bool KODIADDONS_ExecuteAddonEx(integer $InstanzID, string $AddonId, string $Params);
```

Startet das in `$AddonId` übergebene Addon mit Parametern.  
Die zu übergebenden Parameter an das Addon müssen als JSON-String in `$Params` übergeben werden.  
Liefert `true` bei Erfolg, sonst `false`.

- `$AddonId`: Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
- `$Params`: Parameter als JSON-Text. Welche Parameter es gibt, legt das jeweilige Addon fest.

Hinweis: Ein leerer String als `$Parameter` lehnt Kodi ab (Fehler -32602 "Received value is null"), die Funktion liefert dann `false`. Gilt auch für `KODIADDONS_ExecuteAddonExWait`.

---

```php
bool KODIADDONS_ExecuteAddonExWait(integer $InstanzID, string $AddonId, string $Params);
```

Startet das in `$AddonId` übergebene Addon mit Parametern und wartet auf die Ausführung.  
Liefert `true` bei Erfolg, sonst `false`.

- `$AddonId`: Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
- `$Params`: Parameter als JSON-Text. Welche Parameter es gibt, legt das jeweilige Addon fest.

---

```php
array|false KODIADDONS_GetAddons(integer $InstanzID);
```

Liest die Eigenschaften aller Addons aus.  
Liefert ein Array aller Addons bei Erfolg, sonst `false`.

Beispiel:

```php
$Addons = KODIADDONS_GetAddons(12345); // 140 Einträge
// $Addons[0]: ['addonid' => 'audioencoder.kodi.builtin.aac', 'name' => 'AAC encoder', 'type' => 'kodi.audioencoder', 'enabled' => true, 'version' => '1.0.2', ...]
```

---

```php
array|false KODIADDONS_GetAddonDetails(integer $InstanzID, string $AddonId);
```

Liest die Eigenschaften eines Addons aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$AddonId`: Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.

| Index        |  Typ   | Beschreibung                        |
| :----------- | :----: | :---------------------------------- |
| addonid      | string | Eindeutige ID des Addons            |
| disclaimer   | string | Haftungsausschluss                  |
| fanart       | string | Pfad zum Fanart                     |
| broken       | mixed  | Status, ob das Addon fehlerhaft ist |
| author       | string | Autor des Addons                    |
| enabled      |  bool  | Status, ob das Addon aktiviert ist  |
| extrainfo    | array  | Zusatzinformationen                 |
| thumbnail    | string | Pfad zum Cover/Thumbnail            |
| path         | string | Dateipfad                           |
| dependencies | array  | Abhängigkeiten                      |
| type         | array  | Addon-Typ                           |
| description  | string | Beschreibung                        |
| name         | string | Name des Addons                     |
| version      | string | Version des Addons                  |
| summary      | string | Zusammenfassung                     |
| rating       |  int   | Bewertung                           |

Hinweis: Eine unbekannte Addon-ID meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
$Addon = KODIADDONS_GetAddonDetails(12345, 'metadata.local');
// ['addonid' => 'metadata.local', 'name' => 'Local information only', 'type' => 'xbmc.metadata.scraper.albums', 'enabled' => true, 'version' => '1.0.1', ...]
```

---

```php
bool KODIADDONS_SetAddonEnabled(integer $InstanzID, string $AddonId, bool $Value);
```

De-/Aktiviert ein Addon.  
Liefert `true` bei Erfolg, sonst `false`.

- `$AddonId`: Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
- `$Value`: True zum aktivieren, false zum deaktivieren des Addon.

Hinweis: Eine unbekannte Addon-ID meldet Kodi als Fehler -32602 "Invalid params". Auch das Deaktivieren des eingebauten Addons `audioencoder.kodi.builtin.wma` wurde von Kodi mit -32602 abgelehnt.

---

```php
bool KODIADDONS_RequestState(integer $InstanzID, string $Ident);
```

Liest die Liste der Erweiterungen neu ein.  

- `$Ident`: Ohne Bedeutung, z. B. `ALL`.

Rückgabe: true bei erfolgreicher Ausführung, sonst false.

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Addons können direkt über die HTML-Tabelle ausgeführt werden
- Enable/Disable über Checkboxen in der Tabelle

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