[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Video Datenbank (KodiVideoLibrary)  <!-- omit in toc -->

Ermöglicht das Auslesen, Scannen, Bereinigen und Exportieren der Video-Datenbank von Kodi in IP-Symcon.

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
  - [Filme und Film-Sets](#filme-und-film-sets)
  - [Serien, Staffeln und Episoden](#serien-staffeln-und-episoden)
  - [Musikvideos](#musikvideos)
  - [Genres und Tags](#genres-und-tags)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Zugriff auf die Kodi-Video-Datenbank.
- Auslesen von Filmen, Serien, Episoden, Film-Sets und Musikvideos.
- Ausführen von Scannen und Bereinigen der Datenbank.
- Exportieren der Video-Datenbank.
- Eigene Instanz-Kachel zum Durchsuchen mit Suche, Wiedergabe und Anhängen an die Playlist für die Kachel-Visualisierung.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Eingerichtete Videobibliothek in Kodi

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft        | Name        |   Typ   | Standardwert | Beschreibung                                        |
| :----------------- | :---------- | :-----: | :----------: | :-------------------------------------------------- |
| Zeige Scan-Status  | showScan    | boolean |     true     | Statusvariable für DB-Scan anzeigen                 |
| Zeige Clean-Status | showClean   | boolean |     true     | Statusvariable für DB-Bereinigung anzeigen          |
| Zeige Scan-Aktion  | showDoScan  | boolean |     true     | Aktionsvariable zum Starten des Scans anlegen       |
| Zeige Clean-Aktion | showDoClean | boolean |     true     | Aktionsvariable zum Starten der Bereinigung anlegen |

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

Die Instanz hat eine eigene Kachel zum Durchsuchen der Video-Datenbank mit den Ansichten `Filme`, `Serien`, `Musikvideos` und `Zuletzt hinzugefügt`. Ein Klick auf eine Serie zeigt ihre Staffeln, ein Klick auf eine Staffel die Episoden. Ein Klick auf einen Film, eine Episode oder ein Musikvideo startet die Wiedergabe. Vorher fragt die Kachel nach, weil `Abspielen` die bisherige Playlist in Kodi ersetzt; `Anhängen` setzt den Eintrag stattdessen ans Ende der Playlist. `+` hängt den Eintrag an die Video-Playlist an, bei Serien und Staffeln alle Episoden.

- Der Pfad oben zeigt die geöffneten Ebenen (z. B. `Serien › Heidi`). Ein Klick auf einen Teil des Pfads springt dorthin, `←` geht eine Ebene zurück.
- In der kleinsten Größe (1 × 1) zeigt sie nur die Anzahl der Filme.
- Mit genug Platz kommen die Suche und `↻` dazu. Die Suche startet kurz nach der letzten Eingabe.
- Lange Listen lädt die Kachel beim Scrollen nach. Bei großen Datenbanken braucht Kodi dafür einige Sekunden.
- Ändert sich die Datenbank in Kodi (z. B. nach einer Wiedergabe), liest die Kachel die offene Ansicht nach 10 Sekunden neu, bei einer Suche nach neuen Inhalten erst nach deren Ende.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Video-Datenbank 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Video-Datenbank 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Video-Datenbank 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Video-Datenbank maximiert](imgs/tile_instance_max.png)  

Die Suche nach „dinner“ und die Rückfrage nach einem Klick auf den Treffer:

![Kachel Video-Datenbank Suche](imgs/tile_instance_search.png)  
![Kachel Video-Datenbank Rückfrage](imgs/tile_instance_play.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheinen die Statusvariablen, die Symbole der Variablen `Datenbanksuche läuft` und `Bereinigung der Datenbank läuft` zeigt es nicht an.

![VideoLibrary WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

### Bibliothek pflegen

```php
bool KODIVIDEOLIB_Scan(integer $InstanzID);
```

Startet das Scannen der Video-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

Beispiel:

```php
KODIVIDEOLIB_Scan(12345); // true
```

---

```php
bool KODIVIDEOLIB_Clean(integer $InstanzID);
```

Startet das Bereinigen der Video-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

Hinweis: Diese Funktion wurde bei den Tests nicht ausgeführt.

---

```php
bool KODIVIDEOLIB_Export(integer $InstanzID, string $Path, bool $Overwrite, bool $includeImages);
```

Exportiert die Video-Datenbank.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Path`: Ziel-Verzeichnis für den Export in eine Datei. Leer = Export in einzelne Dateien bei den Medien.
- `$Overwrite`: Vorhandene Dateien überschreiben (nur bei leerem $Path).
- `$includeImages`: Bilder mit exportieren (nur bei leerem $Path).

Hinweis: Diese Funktion wurde bei den Tests nicht ausgeführt.

### Filme und Film-Sets

```php
array|false KODIVIDEOLIB_GetMovies(integer $InstanzID);
```

Liest alle Filme aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIVIDEOLIB_GetMoviesEx` verwenden.

---

```php
false|array KODIVIDEOLIB_GetMoviesEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Filme (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; dann `$Count` verringern.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Filme = KODIVIDEOLIB_GetMoviesEx(12345, 0, 2);
// ['items' => [['movieid' => 50, 'label' => 'Queen Millennia Movie', 'originaltitle' => '1000年女王', 'country' => ['Japan'], ...], [...]], ...]
```

---

```php
array|false KODIVIDEOLIB_GetMovieDetails(integer $InstanzID, integer $MovieId);
```

Liest die Eigenschaften eines Films aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$MovieId`: Die Id des Films (`movieid`) aus `KODIVIDEOLIB_GetMovies`.

Hinweis: Eine unbekannte ID meldet Kodi als Fehler -32602 "Invalid params".

Beispiel:

```php
$Film = KODIVIDEOLIB_GetMovieDetails(12345, 40); // Array mit 35 Feldern
```

---

```php
false|array KODIVIDEOLIB_GetRecentlyAddedMovies(integer $InstanzID);
```

Liest die Eigenschaften der zuletzt hinzugefügten Filme aus.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Filme = KODIVIDEOLIB_GetRecentlyAddedMovies(12345); // 25 Einträge
// $Filme[0]: ['movieid' => 1638, 'label' => '特別編 響け！ユーフォニアム～アンサンブルコンテスト～', 'dateadded' => '2026-10-01 14:34:45', ...]
```

---

```php
false|array KODIVIDEOLIB_GetMovieSets(integer $InstanzID);
```

Liest die Eigenschaften aller Film-Sets.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Sets = KODIVIDEOLIB_GetMovieSets(12345); // 240 Einträge
// $Sets[0]: ['setid' => 3, 'label' => 'Attack on Titan Filmreihe', 'title' => 'Attack on Titan Filmreihe', ...]
```

---

```php
false|array KODIVIDEOLIB_GetMovieSetsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Film-Sets (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; dann `$Count` verringern.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Sets = KODIVIDEOLIB_GetMovieSetsEx(12345, 0, 2);
// ['items' => [['setid' => 3, 'label' => 'Attack on Titan Filmreihe', ...], [...]], 'total' => 240]
```

---

```php
false|array KODIVIDEOLIB_GetMovieSetDetails(integer $InstanzID, integer $SetId);
```

Liest die Eigenschaften eines Film-Sets aus.  

- `$SetId`: Die Id des Film-Sets (`setid`) aus `KODIVIDEOLIB_GetMovieSets`.

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Set = KODIVIDEOLIB_GetMovieSetDetails(12345, 3);
// ['setid' => 3, 'label' => 'Attack on Titan Filmreihe', ...] (9 Felder)
```

### Serien, Staffeln und Episoden

```php
array|false KODIVIDEOLIB_GetTVShows(integer $InstanzID);
```

Liest alle TV-Serien aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIVIDEOLIB_GetTVShowsEx` verwenden.

---

```php
false|array KODIVIDEOLIB_GetTVShowsEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der TV-Serien (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; dann `$Count` verringern.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Serien = KODIVIDEOLIB_GetTVShowsEx(12345, 0, 2);
// ['items' => [['label' => 'Accel World', 'episode' => 34, 'dateadded' => '2019-02-13 00:06:15', ...], [...]], ...]
```

---

```php
array|false KODIVIDEOLIB_GetTVShowDetails(integer $InstanzID, integer $TvShowId);
```

Liest die Eigenschaften einer TV-Serie aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$TvShowId`: Die Id der Serie (`tvshowid`) aus `KODIVIDEOLIB_GetTVShows`.

Beispiel:

```php
$Serie = KODIVIDEOLIB_GetTVShowDetails(12345, 13); // Array mit 27 Feldern
```

---

```php
false|array KODIVIDEOLIB_GetInProgressTVShows(integer $InstanzID);
```

Liest die Eigenschaften aller angefangenen TV-Serien aus.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Serien = KODIVIDEOLIB_GetInProgressTVShows(12345); // 294 Einträge
// $Serien[0]: ['label' => '.hack', 'episode' => 73, ...]
```

---

```php
false|array KODIVIDEOLIB_GetSeasons(integer $InstanzID, integer $TvShowId);
```

Liest die Eigenschaften aller Staffeln einer TV-Serie aus.  

- `$TvShowId`: Die Id der Serie (`tvshowid`) aus `KODIVIDEOLIB_GetTVShows`.

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Staffeln = KODIVIDEOLIB_GetSeasons(12345, 13);
// [['seasonid' => 41, 'season' => 1, 'label' => 'Staffel 1', 'showtitle' => 'Amazing Nuts!', 'episode' => 4, ...]]
```

---

```php
false|array KODIVIDEOLIB_GetSeasonDetails(integer $InstanzID, integer $SeasonId);
```

Liest die Eigenschaften einer Staffel aus.  

- `$SeasonId`: Die Id der Staffel (`seasonid`) aus `KODIVIDEOLIB_GetSeasons`, nicht die Staffelnummer.

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Staffel = KODIVIDEOLIB_GetSeasonDetails(12345, 41);
// ['seasonid' => 41, 'season' => 1, 'label' => 'Staffel 1', 'episode' => 4, ...] (12 Felder)
```

---

```php
array|false KODIVIDEOLIB_GetEpisodes(integer $InstanzID);
```

Liest alle Episoden aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Die Rückgabe von Instanz-Funktionen ist auf 1 MB begrenzt. Passt die Liste nicht hinein, meldet die Funktion „Die Liste mit … Einträgen ist zu groß“ und liefert `false`. Dann `KODIVIDEOLIB_GetEpisodesEx` verwenden. Bei sehr vielen Episoden dauert schon das Lesen einer Seite mehrere Sekunden.

---

```php
false|array KODIVIDEOLIB_GetEpisodesEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Episoden (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; dann `$Count` verringern.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Episoden = KODIVIDEOLIB_GetEpisodesEx(12345, 0, 2);
// ['items' => [['episodeid' => 26, 'title' => 'Reverberation', 'showtitle' => 'Accel World', 'episode' => 1, 'tvshowid' => 4, ...], [...]], ...]
```

---

```php
array|false KODIVIDEOLIB_GetEpisodeDetails(integer $InstanzID, integer $EpisodeId);
```

Liest die Eigenschaften einer Episode aus.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

- `$EpisodeId`: Die Id der Episode (`episodeid`) aus `KODIVIDEOLIB_GetEpisodes` bzw. `KODIVIDEOLIB_GetEpisodesEx`.

Beispiel:

```php
$Episode = KODIVIDEOLIB_GetEpisodeDetails(12345, 37); // Array mit 27 Feldern
```

---

```php
false|array KODIVIDEOLIB_GetRecentlyAddedEpisodes(integer $InstanzID);
```

Liest die Eigenschaften der zuletzt hinzugefügten Episoden aus.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Episoden = KODIVIDEOLIB_GetRecentlyAddedEpisodes(12345); // 25 Einträge
// $Episoden[0]: ['episodeid' => 100809, 'label' => '1x05. Infiltration', 'episode' => 5, 'dateadded' => '2026-11-06 17:12:07', ...]
```

### Musikvideos

```php
false|array KODIVIDEOLIB_GetMusicVideos(integer $InstanzID);
```

Liest die Eigenschaften aller Musikvideos.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Videos = KODIVIDEOLIB_GetMusicVideos(12345); // 3 Einträge
// $Videos[0]: ['musicvideoid' => 1, 'label' => 'Alles nur geklaut', 'artist' => ['Die Prinzen'], 'album' => 'Alles nur geklaut', ...]
```

---

```php
false|array KODIVIDEOLIB_GetMusicVideosEx(integer $InstanzID, integer $Start, integer $Count);
```

Liest eine Seite der Musikvideos (für große Bibliotheken).  

- `$Start`: Nummer des ersten Eintrags, `0` ist der Anfang der Liste. Für die nächste Seite `$Start` um `$Count` erhöhen, bis `total` erreicht ist.
- `$Count`: Höchstzahl der Einträge pro Seite (mindestens `1`). Passt die Seite nicht in die Rückgabe (1 MB), meldet die Funktion „Die Seite ist zu groß“; dann `$Count` verringern.

Rückgabe: Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.

Beispiel:

```php
$Videos = KODIVIDEOLIB_GetMusicVideosEx(12345, 0, 2);
// ['items' => [['album' => 'Alles nur geklaut', 'artist' => ['Die Prinzen'], ...], [...]], ...]
```

---

```php
false|array KODIVIDEOLIB_GetMusicVideoDetails(integer $InstanzID, integer $MusicVideoId);
```

Liest die Eigenschaften eines Musikvideos aus.  

- `$MusicVideoId`: Die Id des Musikvideos (`musicvideoid`) aus `KODIVIDEOLIB_GetMusicVideos`.

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Video = KODIVIDEOLIB_GetMusicVideoDetails(12345, 1); // Array mit 22 Feldern
```

---

```php
false|array KODIVIDEOLIB_GetRecentlyAddedMusicVideos(integer $InstanzID);
```

Liest die Eigenschaften der zuletzt hinzugefügten Filme aus.  

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Beispiel:

```php
$Videos = KODIVIDEOLIB_GetRecentlyAddedMusicVideos(12345); // 3 Einträge
// $Videos[0]: ['album' => 'Krone der Schöpfung', 'artist' => ['Die Prinzen'], 'dateadded' => '2021-04-05 11:36:38', ...]
```

### Genres und Tags

```php
false|array KODIVIDEOLIB_GetGenres(integer $InstanzID, string $Type);
```

Liest alle Genres eines Medientyps aus.  
Liefert ein Array bei Erfolg, sonst `false`.

- `$Type`: Medientyp: `movie` (Filme), `tvshow` (Serien) oder `musicvideo` (Musikvideos).

Hinweis: Ein anderer Wert wird von Kodi mit -32602 ("Received value does not match any of the defined enum values") abgelehnt.

Beispiel:

```php
$Genres = KODIVIDEOLIB_GetGenres(12345, 'movie'); // 19 Einträge
// $Genres[0]: ['genreid' => 1, 'label' => 'Animation', 'title' => 'Animation', 'thumbnail' => '']
```

---

```php
false|array KODIVIDEOLIB_GetTags(integer $InstanzID, string $Type);
```

Liest alle Tags eines Medientyps aus.  

- `$Type`: Medientyp: `movie` (Filme), `tvshow` (Serien) oder `musicvideo` (Musikvideos).

Rückgabe: Array mit den Daten oder `false` bei Fehler.

Hinweis: Gibt es keine Tags, ist die Rückgabe ein leeres Array (im Test bei `tvshow` und `musicvideo`).

Beispiel:

```php
$Tags = KODIVIDEOLIB_GetTags(12345, 'movie'); // 1692 Einträge
// $Tags[0]: ['tagid' => 1, 'label' => 'piloted robot', 'title' => 'piloted robot']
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