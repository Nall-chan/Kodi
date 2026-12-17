[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Favoriten (KodiFavorites)  <!-- omit in toc -->

Ermöglicht das Auslesen, Ausführen und Darstellen von Kodi-Favoriten in IP-Symcon.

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

- Anzeige aller Kodi-Favoriten.
- Ausführen von Favoriten (Medien, Skripte, Fenster).
- Eigene Instanz-Kachel mit Bildern, Auswahl und Suche für die Kachel-Visualisierung.
- HTML-Tabelle mit den Favoriten für das WebFront.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Eingerichtete Favoriten in Kodi

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft                    | Name                 |   Typ   | Standardwert | Beschreibung                            |
| :----------------------------- | :------------------- | :-----: | :----------: | :-------------------------------------- |
| Favoriten als HTML-Box anlegen | showFavlist          | boolean |    false     | HTML-Tabelle mit den Favoriten erzeugen |
| Aussehen der HTML-Box          | Table, Columns, Rows | string  | siehe unten  | Design der HTML-Tabelle                 |
| Breite der Vorschau            | ThumbSize            | integer |     100      | Breite der Thumbnails in Pixeln         |

**Aussehen der HTML-Box:**

Spalten, Farben und CSS der Favoriten-Tabelle werden in drei Listen eingestellt. Die Listen liegen im Formular im Bereich `HTML-Box (WebFront)` unter `Aussehen der HTML-Box` und sind nur sichtbar, wenn die HTML-Box eingeschaltet ist.

| Liste   | Inhalt                                                                                                                                             |
| :------ | :------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tabelle | CSS für die Tags `<table>`, `<thead>`, die Kopfzeile (`<thead><tr>`) und `<tbody>`                                                                 |
| Spalten | Je Datenfeld: sichtbar, Position, Überschrift, Breite (em), Ausrichtung, Textfarbe der Überschrift und zusätzliches CSS für Überschrift und Zellen |
| Zeilen  | Hintergrundfarbe, Textfarbe und zusätzliches CSS für gerade und ungerade Zeilen                                                                    |

Die Eigenschaften `Table`, `Columns` und `Rows` sind JSON-Strings (Arrays der Listeneinträge) und können per `IPS_SetProperty` gesetzt werden. Einfacher ist das Bearbeiten im Formular.

> [!NOTE]
> Bis Version 3.02 wurde das Aussehen über ein verstecktes Konfigurations-Skript unterhalb der Instanz eingestellt. Beim Update wird dessen Inhalt einmalig in die Listen übernommen. Das Skript wird danach nicht mehr benutzt und kann gelöscht werden.

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name      | Ident   |  Typ   | Beschreibung                                                                                    |
| :-------- | :------ | :----: | :---------------------------------------------------------------------------------------------- |
| Favoriten | Favlist | string | HTML-Box mit der Liste der Kodi-Favoriten (Profil `~HTMLBox`), nur bei eingeschalteter HTML-Box |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel mit Bild und Name der Favoriten. Ein Klick startet den Favoriten in Kodi.

- In der kleinsten Größe (1 × 1) zeigt sie nur die Anzahl der Favoriten.
- Mit genug Platz kommen die Auswahl `Alle`, `Medien`, `Fenster` und `Skripte`, die Suche und `↻` dazu.
- Kodi meldet Änderungen an den Favoriten nicht. Die Instanz liest sie deshalb alle 15 Minuten, `↻` liest sie sofort neu ein.
- Favoriten vom Typ `unknown` erscheinen nicht, weil Kodi für sie kein Ziel liefert.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.
- Die eigene Kachel hängt nicht von der Eigenschaft `Favoriten als HTML-Box anlegen` ab.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Favoriten 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Favoriten 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Favoriten 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Favoriten maximiert](imgs/tile_instance_max.png)  

**HTML-Box:**

![Kachel HTML-Box](imgs/tile_html.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheint die HTML-Box. Eingeschaltet wird sie in der Konfiguration im Bereich `HTML-Box (WebFront)` mit `Favoriten als HTML-Box anlegen`. Bei neu angelegten Instanzen ist sie ausgeschaltet.

![Favorites WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

```php
array|false KODIFAV_GetFavorites(integer $InstanzID, string $Type);
```

Liest die Eigenschaften der Favoriten aus, welche dem übergebenen Typ entsprechen (`all`, `media`, `window`, `script` oder `unknown`).  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$Type`: Typ der Favoriten: `all` (alle), `media` (Medien), `window` (Fenster), `script` (Skripte) oder `unknown` (unbekannt).

| Index           |  Typ   | Beschreibung                        |
| :-------------- | :----: | :---------------------------------- |
| thumbnail       | string | Pfad zum Cover                      |
| title           | string | Titel des Favoriten                 |
| type            | string | Typ des Favoriten                   |
| window          | string | Ziel-Fenster eines Window-Favoriten |
| windowparameter | string | Parameter für das Ziel-Fenster      |
| path            | string | Pfad zum Favoriten (Script & Media) |

Beispiel:

```php
$Favoriten = KODIFAV_GetFavorites(12345, 'window'); // 5 Einträge
// $Favoriten[0]: ['title' => 'AKB0048 Complete Vocal Collection', 'type' => 'window', 'window' => 'music', 'windowparameter' => 'musicdb://albums/235/', ...]
$Favoriten = KODIFAV_GetFavorites(12345, 'script');
// [['title' => 'Forum Browser', 'type' => 'script', 'path' => 'script.forum.browser', ...]]
```

---

```php
bool KODIFAV_LoadFavoriteMedia(integer $InstanzID, string $Path);
```

Lädt einen Favoriten vom Typ Media.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Path`: Der Wert `path` eines Favoriten vom Typ `media` aus `KODIFAV_GetFavorites`.

Hinweis: Ein leerer Pfad wird von Kodi abgelehnt (Fehler -32602 "Invalid params").

---

```php
bool KODIFAV_LoadFavoriteScript(integer $InstanzID, string $Script);
```

Lädt einen Favoriten vom Typ Script.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Script`: Der Wert `path` eines Favoriten vom Typ `script` aus `KODIFAV_GetFavorites` (Id des Skript-Addons, z. B. `script.forum.browser`).

Hinweis: Eine leere Addon-ID wird von Kodi abgelehnt (Fehler -32602 "Invalid params").

---

```php
bool KODIFAV_LoadFavoriteWindow(integer $InstanzID, string $Window, string $WindowParameter);
```

Lädt einen Favoriten vom Typ Window.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Window`: Der Wert `window` eines Favoriten vom Typ `window` aus `KODIFAV_GetFavorites`, z. B. `music`.
- `$WindowParameter`: Der Wert `windowparameter` desselben Favoriten, z. B. `musicdb://albums/235/`. Leer, wenn nur das Fenster geöffnet werden soll.

> [!WARNING]
> Die Funktionen `KODIFAV_LoadFavouriteMedia`, `KODIFAV_LoadFavouriteScript`, `KODIFAV_LoadFavouriteWindow`, `KODIFAV_GetFavourites` und `KODIFAV_RefreshFavouriteList` (Schreibweise „Favourite“) sind veraltet. Sie funktionieren bis Version 4.0 weiter, schreiben aber bei jedem Aufruf eine Warnung ins Log.

Beispiel:

```php
KODIFAV_LoadFavoriteWindow(12345, 'home', ''); // true
```

---

```php
bool KODIFAV_AddFavorite(integer $InstanzID, string $Title, string $Type, string $Path, string $Window, string $WindowParameter, string $Thumbnail);
```

Legt einen Favoriten in Kodi an.  
Achtung: Kodi schaltet um. Existiert der Favorit bereits, wird er entfernt.  

- `$Title`: Name des Favoriten.
- `$Type`: Typ des Favoriten: 'media', 'window', 'script' oder 'androidapp'.
- `$Path`: Pfad zur Datei, ID des Skript-Addons bzw. der Android-App (Pflicht bei media, script, androidapp).
- `$Window`: Ziel-Fenster (Pflicht bei window).
- `$WindowParameter`: Parameter für das Fenster (optional, nur bei window).
- `$Thumbnail`: Pfad zum Vorschaubild (optional).

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Kodi schaltet den Favoriten um: Ein zweiter Aufruf mit denselben Werten entfernt den Favoriten wieder. Bei `media` mit leerem Pfad meldet die Funktion "Der Pfad darf nicht leer sein.".

Beispiel:

```php
KODIFAV_AddFavorite(12345, 'Symcon Test', 'window', '', 'videos', 'movietitles', ''); // true
```

---

```php
bool KODIFAV_RefreshFavoriteList(integer $InstanzID);
```

Liest die Favoriten aus Kodi und aktualisiert die eigene Kachel sowie, falls aktiviert, die HTML-Tabelle (wird auch vom Timer aufgerufen).  

Rückgabe: True bei Erfolg, sonst false.

Beispiel:

```php
KODIFAV_RefreshFavoriteList(12345); // true
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Favoriten können direkt über die eigene Kachel und die HTML-Tabelle ausgeführt werden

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