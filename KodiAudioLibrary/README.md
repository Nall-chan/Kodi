[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Audio Datenbank (KodiAudioLibrary)  <!-- omit in toc -->

Ermöglicht das Auslesen, Scannen, Bereinigen und Exportieren der Audio-Datenbank von Kodi in IP-Symcon.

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
  - [Bibliothek pflegen](#bibliothek-pflegen)
  - [Alben](#alben)
  - [Künstler](#künstler)
  - [Songs](#songs)
  - [Genres, Rollen, Quellen und Eigenschaften](#genres-rollen-quellen-und-eigenschaften)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Zugriff auf die Kodi-Audio-Datenbank.
- Auslesen von Künstlern, Alben, Songs und Genres.
- Ausführen von Scannen und Bereinigen der Datenbank.
- Exportieren der Datenbank.
- Eigene Instanz-Kachel zum Durchsuchen mit Suche, Wiedergabe und Anhängen an die Playlist für die Kachel-Visualisierung.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Eingerichtete Musikbibliothek in Kodi

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft        | Name        |   Typ   | Standardwert | Beschreibung                                         |
| :----------------- | :---------- | :-----: | :----------: | :--------------------------------------------------- |
| Zeige Scan-Status  | showScan    | boolean |     true     | Statusvariable für DB-Scan anzeigen                  |
| Zeige Clean-Status | showClean   | boolean |     true     | Statusvariable für DB-Bereinigung anzeigen           |
| Zeige Scan-Aktion  | showDoScan  | boolean |     true     | Aktions-Variable zum Starten des Scans anlegen       |
| Zeige Clean-Aktion | showDoClean | boolean |     true     | Aktions-Variable zum Starten der Bereinigung anlegen |

Beispiel:

```php
IPS_SetProperty(12345, 'showScan', false);
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name                                    | Ident   |   Typ   | Beschreibung                         |
| :-------------------------------------- | :------ | :-----: | :----------------------------------- |
| Suche nach neuen / veränderten Inhalten | doscan  | integer | Schaltfläche: Datenbanksuche starten |
| Datenbanksuche läuft                    | scan    | boolean | Datenbanksuche aktiv                 |
| Bereinigen der Datenbank                | doclean | integer | Schaltfläche: Datenbank bereinigen   |
| Bereinigung der Datenbank läuft         | clean   | boolean | Bereinigung aktiv                    |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel zum Durchsuchen der Audio-Datenbank mit den Ansichten `Künstler`, `Alben` und `Zuletzt hinzugefügt`. Ein Klick auf einen Künstler zeigt seine Alben, ein Klick auf ein Album die Titel. Ein Klick auf einen Titel startet die Wiedergabe. Vorher fragt die Kachel nach, weil `Abspielen` die bisherige Playlist in Kodi ersetzt; `Anhängen` setzt den Eintrag stattdessen ans Ende der Playlist. `+` hängt einen Künstler, ein Album oder einen Titel an die Audio-Playlist an.

- Der Pfad oben zeigt die geöffneten Ebenen (z. B. `Künstler › AKB48`). Ein Klick auf einen Teil des Pfads springt dorthin, `←` geht eine Ebene zurück.
- In der kleinsten Größe (1 × 1) zeigt sie nur die Anzahl der Alben.
- Mit genug Platz kommen die Suche und `↻` dazu. Die Suche startet kurz nach der letzten Eingabe. Bei den Alben findet sie auch den Interpreten.
- Lange Listen lädt die Kachel beim Scrollen nach. Bei großen Datenbanken braucht Kodi dafür einige Sekunden.
- Ändert sich die Datenbank in Kodi, liest die Kachel die offene Ansicht nach 10 Sekunden neu, bei einer Suche nach neuen Inhalten erst nach deren Ende.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Audio-Datenbank 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Audio-Datenbank 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Audio-Datenbank 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Audio-Datenbank maximiert](imgs/tile_instance_max.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheinen die Statusvariablen, die Symbole der Variablen `Datenbanksuche läuft` und `Bereinigung der Datenbank läuft` zeigt es nicht an.

![AudioLibrary WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

### Bibliothek pflegen

```php
bool KODIAUDIOLIB_Scan(integer $InstanzID);
```

Startet das Scannen der Audio-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

Beispiel:

```php
KODIAUDIOLIB_Scan(12345); // true
```

---

```php
bool KODIAUDIOLIB_Clean(integer $InstanzID);
```

Startet das Bereinigen der Audio-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

Hinweis: Diese Funktion wurde bei den Tests nicht ausgeführt.

---

```php
bool KODIAUDIOLIB_Export(integer $InstanzID, string $Path, bool $Overwrite, bool $includeImages);
```

Exportiert die Audio-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Path`: Ziel-Verzeichnis für den Export in eine Datei. Leer = Export in einzelne Dateien bei den Medien.
- `$Overwrite`: Vorhandene Dateien überschreiben (nur bei leerem $Path).
- `$includeImages`: Bilder mit exportieren (nur bei leerem $Path).

Hinweis: Diese Funktion wurde bei den Tests nicht ausgeführt.

### Alben

```php
array|false KODIAUDIOLIB_GetAlbums(integer $InstanzID);
```

Liest alle Alben aus der Datenbank aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIAUDIOLIB_GetAlbumsEx` verwenden. 1806 Alben ergeben rund 760 KB.

Beispiel:

```php
$Alben = KODIAUDIOLIB_GetAlbums(12345); // 1806 Einträge
// $Alben[0]: ['albumid' => 251, 'label' => 'Kibou ni Tsuite', 'displayartist' => 'NO NAME', 'year' => 2012, ...]
```

---

```php
false|array KODIAUDIOLIB_GetAlbumsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Alben (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; 500 Einträge sind bei Alben, Künstlern und Songs unkritisch.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Alben = KODIAUDIOLIB_GetAlbumsEx(12345, 0, 2);
// ['items' => [['albumid' => 251, 'label' => 'Kibou ni Tsuite', 'year' => 2012, ...], [...]], ...]
```

---

```php
array|false KODIAUDIOLIB_GetAlbumDetails(integer $InstanzID, integer $AlbumID);
```

Liest die Eigenschaften eines Albums aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$AlbumID`: Die Id des Albums (`albumid`) aus `KODIAUDIOLIB_GetAlbums`.

| Index                    |   Typ    | Beschreibung              |
| :----------------------- | :------: | :------------------------ |
| theme                    | string[] | Themen                    |
| description              |  string  | Beschreibung              |
| type                     |  string  | Typ                       |
| style                    | string[] | Stilrichtungen            |
| albumid                  |   int    | ID des Albums             |
| playcount                |   int    | Anzahl der Wiedergaben    |
| albumlabel               |  string  | Plattenlabel              |
| mood                     | string[] | Stimmungen                |
| displayartist            |  string  | Angezeigter Künstler      |
| artist                   | string[] | Künstler                  |
| genreid                  |  int[]   | Genre-IDs                 |
| musicbrainzalbumartistid |  string  | MusicBrainz AlbumArtistID |
| year                     |   int    | Erscheinungsjahr          |
| rating                   |   int    | Bewertung                 |
| artistid                 |  int[]   | Künstler-IDs              |
| title                    |  string  | Titel des Albums          |
| musicbrainzalbumid       |  string  | MusicBrainz AlbumID       |
| genre                    | string[] | Genres                    |
| fanart                   |  string  | Pfad zum Fanart           |
| thumbnail                |  string  | Pfad zum Cover            |

Beispiel:

```php
$Album = KODIAUDIOLIB_GetAlbumDetails(12345, 251);
// ['albumid' => 251, 'title' => 'Kibou ni Tsuite', 'displayartist' => 'NO NAME', 'artistid' => [201], 'genre' => ['Jpop'], 'year' => 2012, ...] (20 Felder)
```

---

```php
array|false KODIAUDIOLIB_GetRecentlyAddedAlbums(integer $InstanzID);
```

Liest die zuletzt hinzugefügten Alben aus, das neueste zuerst. Die Anzahl begrenzt Kodi (im Test 25).  
Liefert ein Array bei Erfolg, sonst `false`. Die Felder sind dieselben wie bei `KODIAUDIOLIB_GetAlbumDetails`.

Beispiel:

```php
$Alben = KODIAUDIOLIB_GetRecentlyAddedAlbums(12345); // 25 Einträge
// $Alben[0]: ['albumid' => 8055, 'label' => 'Die dunklen Fälle des Harry Dresden 17: Titanenkampf', 'displayartist' => 'Jim Butcher', 'year' => 2024, ...]
```

---

```php
array|false KODIAUDIOLIB_GetRecentlyPlayedAlbums(integer $InstanzID);
```

Liest die zuletzt abgespielten Alben aus, das zuletzt gespielte zuerst. Die Anzahl begrenzt Kodi (im Test 20).  
Liefert ein Array bei Erfolg, sonst `false`. Die Felder sind dieselben wie bei `KODIAUDIOLIB_GetAlbumDetails`.

Beispiel:

```php
$Alben = KODIAUDIOLIB_GetRecentlyPlayedAlbums(12345); // 20 Einträge
// $Alben[0]: ['albumid' => 251, 'label' => 'Kibou ni Tsuite', 'displayartist' => 'NO NAME', 'playcount' => 2, ...]
```

### Künstler

```php
array|false KODIAUDIOLIB_GetArtists(integer $InstanzID);
```

Liest alle Künstler aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Beispiel:

```php
$Interpreten = KODIAUDIOLIB_GetArtists(12345); // 1450 Einträge
// $Interpreten[0]: ['artist' => '[Missing Tag]', 'artistid' => 1, ...]
```

---

```php
false|array KODIAUDIOLIB_GetArtistsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Interpreten (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; 500 Einträge sind bei Alben, Künstlern und Songs unkritisch.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Interpreten = KODIAUDIOLIB_GetArtistsEx(12345, 0, 2);
// ['items' => [['artist' => '[Missing Tag]', 'artistid' => 1, ...], [...]], ...]
```

---

```php
array|false KODIAUDIOLIB_GetArtistDetails(integer $InstanzID, integer $ArtistID);
```

Liest die Eigenschaften eines Künstlers aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$ArtistID`: Die Id des Künstlers (`artistid`) aus `KODIAUDIOLIB_GetArtists`.

| Index               |   Typ    | Beschreibung         |
| :------------------ | :------: | :------------------- |
| born                |  string  | Geburtsdatum         |
| formed              |  string  | Gründungsdatum       |
| died                |  string  | Todesdatum           |
| style               | string[] | Stilrichtungen       |
| yearsactive         | string[] | Aktive Jahre         |
| mood                | string[] | Stimmungen           |
| musicbrainzartistid | string[] | MusicBrainz ArtistID |
| disbanded           |  string  | Auflösungsdatum      |
| description         |  string  | Beschreibung         |
| artist              |  string  | Name des Künstlers   |
| instrument          | string[] | Instrumente          |
| artistid            |   int    | ID des Künstlers     |
| genre               | string[] | Genres               |
| fanart              |  string  | Pfad zum Fanart      |
| thumbnail           |  string  | Pfad zum Cover       |

Beispiel:

```php
$Interpret = KODIAUDIOLIB_GetArtistDetails(12345, 196);
// ['artist' => 'AKB48', 'artistid' => 196, 'label' => 'AKB48', ...] (16 Felder)
```

### Songs

```php
array|false KODIAUDIOLIB_GetSongs(integer $InstanzID);
```

Liest alle Songs aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIAUDIOLIB_GetSongsEx` verwenden. Das ist ab etwa 1100 Songs der Fall.

---

```php
false|array KODIAUDIOLIB_GetSongsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Lieder (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; 500 Einträge sind bei Alben, Künstlern und Songs unkritisch.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Titel = KODIAUDIOLIB_GetSongsEx(12345, 0, 2);
// ['items' => [['label' => 'Kagami no Naka no Actress', 'artist' => ['中原めいこ', 'Various'], 'duration' => 216, ...], [...]], ...]
```

---

```php
array|false KODIAUDIOLIB_GetSongDetails(integer $InstanzID, integer $SongID);
```

Liest die Eigenschaften eines Songs aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$SongID`: Die Id des Songs (`songid`) aus `KODIAUDIOLIB_GetSongs` bzw. `KODIAUDIOLIB_GetSongsEx`.

Beispiel:

```php
$Titel = KODIAUDIOLIB_GetSongDetails(12345, 224761);
// ['label' => 'Kibou ni Tsuite (off vocal ver.)', 'artist' => ['NO NAME'], 'album' => 'Kibou ni Tsuite', 'duration' => 245, ...] (28 Felder)
```

---

```php
array|false KODIAUDIOLIB_GetRecentlyAddedSongs(integer $InstanzID);
```

Liest die zuletzt hinzugefügten Songs aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Beispiel:

```php
$Titel = KODIAUDIOLIB_GetRecentlyAddedSongs(12345); // 403 Einträge
// $Titel[0]: ['artist' => ['Jim Butcher'], 'album' => 'Die dunklen Fälle des Harry Dresden 17: Titanenkampf', ...]
```

---

```php
array|false KODIAUDIOLIB_GetRecentlyPlayedSongs(integer $InstanzID);
```

Liest die zuletzt abgespielten Songs aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIAUDIOLIB_GetRecentlyPlayedSongsEx` verwenden.

---

```php
false|array KODIAUDIOLIB_GetRecentlyPlayedSongsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der zuletzt abgespielten Songs (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; 500 Einträge sind unkritisch.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Songs = KODIAUDIOLIB_GetRecentlyPlayedSongsEx(12345, 0, 2);
// ['items' => [['songid' => 224758, 'label' => 'Kibou ni Tsuite', 'album' => 'Kibou ni Tsuite', 'playcount' => 2, ...], [...]], 'total' => 2382]
```

### Genres, Rollen, Quellen und Eigenschaften

```php
array|false KODIAUDIOLIB_GetGenres(integer $InstanzID);
```

Liest alle Genres aus.  
Liefert ein Array bei Erfolg, sonst `false`.

| Index     |  Typ   | Beschreibung    |
| :-------- | :----: | :-------------- |
| genreid   |  int   | ID des Genres   |
| fanart    | string | Pfad zum Fanart |
| thumbnail | string | Pfad zum Cover  |

Beispiel:

```php
$Genres = KODIAUDIOLIB_GetGenres(12345); // 84 Einträge
// $Genres[0]: ['genreid' => 2, 'label' => 'Blues', 'title' => 'Blues', 'thumbnail' => '']
```

---

```php
false|array KODIAUDIOLIB_GetRoles(integer $InstanzID);
```

Liest alle Rollen von Mitwirkenden aus (z.B. Komponist, Dirigent).  

Rückgabe: | bool Array mit den Daten oder false bei Fehlern.

Beispiel:

```php
$Rollen = KODIAUDIOLIB_GetRoles(12345); // 72 Einträge
// $Rollen[0]: ['roleid' => 1, 'label' => 'Artist', 'title' => 'Artist']
```

---

```php
false|array KODIAUDIOLIB_GetSources(integer $InstanzID);
```

Liest alle Musikquellen aus.  

Rückgabe: | bool Array mit den Daten oder false bei Fehlern.

Beispiel:

```php
$Quellen = KODIAUDIOLIB_GetSources(12345);
// [['sourceid' => 53, 'label' => 'Musik', 'file' => 'smb://server/freigabe/', 'paths' => ['smb://server/freigabe/']]]
```

---

```php
false|array KODIAUDIOLIB_GetLibraryProperties(integer $InstanzID);
```

Liest den Zustand der Musikdatenbank aus (letzte Aktualisierung, letzte Bereinigung, zuletzt hinzugefügt usw.).  

Rückgabe: | bool Array mit den Daten oder false bei Fehlern.

Beispiel:

```php
$Properties = KODIAUDIOLIB_GetLibraryProperties(12345);
// ['librarylastupdated' => '2026-11-06 20:54:09', 'songsmodified' => '2026-11-08 13:50:21', 'missingartistid' => 1, ...] (11 Felder)
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Scan und Clean über Buttons startbar
- Export über PHP-Befehl möglich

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