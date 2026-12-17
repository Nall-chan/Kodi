[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Playlist (KodiPlaylist)  <!-- omit in toc -->

Ermöglicht das Verwalten, Bearbeiten und Darstellen von Kodi-Wiedergabelisten in IP-Symcon.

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
  - [Playlist lesen und Eintrag wählen](#playlist-lesen-und-eintrag-wählen)
  - [Einträge hinzufügen (Add)](#einträge-hinzufügen-add)
  - [Einträge einfügen (Insert)](#einträge-einfügen-insert)
  - [Einträge entfernen und tauschen](#einträge-entfernen-und-tauschen)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Anzeige und Verwaltung der Kodi-Wiedergabelisten.
- Hinzufügen, Einfügen, Tauschen und Entfernen von Einträgen.
- Leeren und Abfragen von Playlists.
- Eigene Instanz-Kachel mit Titelliste und Suche für die Kachel-Visualisierung.
- HTML-Tabelle mit der Playlist für das WebFront.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Konfigurierter Playlist-Typ (Audio, Video oder Bilder)

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite Audio-Playlist](imgs/config.png)  
![Konfigurationsseite Bilder-Playlist](imgs/config_picture.png)  
![Konfigurationsseite Video-Playlist](imgs/config_video.png)  

| Eigenschaft                   | Name                 |   Typ   | Standardwert | Beschreibung                           |
| :---------------------------- | :------------------- | :-----: | :----------: | :------------------------------------- |
| Playlist Typ                  | PlaylistID           | integer |      0       | 0 = Audio, 1 = Video, 2 = Bilder       |
| Playlist als HTML-Box anlegen | showPlaylist         | boolean |    false     | HTML-Tabelle mit der Playlist erzeugen |
| Aussehen der HTML-Box         | Table, Columns, Rows | string  | siehe unten  | Design der HTML-Tabelle                |

> [!NOTE]  
> Bei der Wiedergabe von Bildern legt Kodi keine Playlist an, die Instanz mit dem Playlist-Typ `Bilder` bleibt dabei leer. Dieser Typ ist nur für Bilder-Playlists gedacht, die in Kodi selbst vorhanden sind. Was Kodi bei gemischten Playlists (z. B. Audio und Bilder) tut, wurde nicht geprüft.  

**Aussehen der HTML-Box:**

Spalten, Farben und CSS der Playlist-Tabelle werden in drei Listen eingestellt. Die Listen liegen im Formular im Bereich `HTML-Box (WebFront)` unter `Aussehen der HTML-Box` und sind nur sichtbar, wenn die HTML-Box eingeschaltet ist.

| Liste   | Inhalt                                                                                                                                             |
| :------ | :------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tabelle | CSS für die Tags `<table>`, `<thead>`, die Kopfzeile (`<thead><tr>`) und `<tbody>`                                                                 |
| Spalten | Je Datenfeld: sichtbar, Position, Überschrift, Breite (em), Ausrichtung, Textfarbe der Überschrift und zusätzliches CSS für Überschrift und Zellen |
| Zeilen  | Hintergrundfarbe, Textfarbe und zusätzliches CSS für gerade und ungerade Zeilen sowie für den aktuell gespielten Eintrag                           |

Die Eigenschaften `Table`, `Columns` und `Rows` sind JSON-Strings (Arrays der Listeneinträge) und können per `IPS_SetProperty` gesetzt werden. Einfacher ist das Bearbeiten im Formular.

> [!NOTE]
> Bis Version 3.02 wurde das Aussehen über ein verstecktes Konfigurations-Skript unterhalb der Instanz eingestellt. Beim Update wird dessen Inhalt einmalig in die Listen übernommen. Das Skript wird danach nicht mehr benutzt und kann gelöscht werden.

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name              | Ident           |   Typ   | Beschreibung                                                              |
| :---------------- | :-------------- | :-----: | :------------------------------------------------------------------------ |
| Playlist          | Playlist        | string  | HTML-Box mit den Einträgen der Playlist, nur bei eingeschalteter HTML-Box |
| Playlist Position | position        | integer | Position des aktuellen Eintrags in der Playlist, schaltbar                |
| Playlist          | CurrentPlaylist | string  | Playlist für die Mediaplayer-Kachel, schaltbar                            |

Folgende Profile werden genutzt:

| Ident           | Profil      |
| :-------------- | :---------- |
| CurrentPlaylist | `~Playlist` |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel:

- Klein zeigt sie den laufenden Titel, seine Position und die Anzahl der Titel.
- Maximiert und im Raster ab 3 Zeilen Höhe (300 Pixel) zeigt sie die Titelliste mit Suche, Auswahl der angezeigten Einträge und Gesamtdauer. In schmalen Kacheln (unter 330 Pixel) entfallen Suche und Auswahl. Ein Klick auf einen Titel startet dessen Wiedergabe, der laufende Titel ist hervorgehoben.
- `×` entfernt einen Titel aus der Playlist. Beim laufenden Titel fehlt die Taste, weil Kodi ihn nicht entfernen lässt. `Leeren` entfernt nach einer Rückfrage alle Titel, in schmalen Kacheln fehlt die Taste.
- Cover und Bedienung zeigt die Mediaplayer-Kachel der Instanz [Kodi Player](../KodiPlayer/README.md#kachel-visualisierung).
- Die Schaltfläche `↻` liest die Playlist neu ein. Das ist nach `KODIPLAYLIST_Swap` und nach dem Einfügen mitten in die Playlist nötig, weil Kodi diese Änderungen nicht vollständig meldet.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.
- Ist die Aktion der Statusvariable `Playlist Position` deaktiviert, zeigt die Kachel die Titel nur an, `×` und `Leeren` fehlen.
- Die eigene Kachel hängt nicht von der Eigenschaft `Playlist als HTML-Box anlegen` ab.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel Playlist 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel Playlist 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel Playlist 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel Playlist maximiert](imgs/tile_instance_max.png)  

**Variablenliste:**

Statt der eigenen Kachel lassen sich auch die Statusvariablen als Liste anzeigen (Audio-, Video- und Bilder-Playlist). Die Playlist als HTML-Box erscheint in der Liste nur als Symbol zum Öffnen, deshalb ist sie zusätzlich geöffnet abgebildet (Audio und Video). Die Bilder-Playlist war beim Screenshot leer.  

![Kachel Liste Audio-Playlist](imgs/tile_list.png)  
![Kachel Liste Video-Playlist](imgs/tile_list_video.png)  
![Kachel Liste Bilder-Playlist](imgs/tile_list_picture.png)  
![Kachel HTML-Box Audio-Playlist](imgs/tile_html.png)  
![Kachel HTML-Box Video-Playlist](imgs/tile_html_video.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheint die HTML-Box. Eingeschaltet wird sie in der Konfiguration im Bereich `HTML-Box (WebFront)` mit `Playlist als HTML-Box anlegen`. Bei neu angelegten Instanzen ist sie ausgeschaltet.

![WebFront Audio-Playlist](imgs/webfront.png)  
![WebFront Bilder-Playlist](imgs/webfront_picture.png)  
![WebFront Video-Playlist](imgs/webfront_video.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.  

> [!NOTE]
> Ein Mischen verschiedener Medienarten (Audio, Video, Bilder) in einer Playlist ist nicht möglich.

### Playlist lesen und Eintrag wählen

```php
array|false KODIPLAYLIST_Get(integer $InstanzID);
```

Gibt alle Einträge der Playlist als Array zurück.  
Liefert ein assoziatives Array bei Erfolg, sonst `false`.

Beispiel:

```php
$Liste = KODIPLAYLIST_Get(12345);
// [['id' => 224761, 'type' => 'song', 'title' => 'Kibou ni Tsuite (off vocal ver.)', 'artist' => ['NO NAME'], 'album' => 'Kibou ni Tsuite', 'duration' => 245, 'year' => 2012, ...]]
// Bei leerer Playlist: []
```

---

```php
false|array KODIPLAYLIST_GetPlaylists(integer $InstanzID);
```

Gibt alle Playlisten von Kodi mit ihrer ID und ihrem Typ zurück.  

Rückgabe: Array mit den Playlisten (playlistid, type) oder false bei Fehler.

Beispiel:

```php
$Listen = KODIPLAYLIST_GetPlaylists(12345); // 3 Einträge
// [['playlistid' => 0, 'type' => 'audio'], ['playlistid' => 1, 'type' => 'video'], ...]
```

---

```php
false|array KODIPLAYLIST_GetItem(integer $InstanzID, integer $Index);
```

Liest einen Eintrag der Playlist.  

- `$Index`: Position des Eintrags in der Playlist (beginnend bei `0`).

Rückgabe: Array mit einem Element, das die Eigenschaften des Eintrags enthält, im Fehlerfall `false`.

Beispiel:

```php
$Item = KODIPLAYLIST_GetItem(12345, 1);
// [['id' => 314714, 'type' => 'song', 'title' => 'Kibou ni Tsuite', 'artist' => ['NO NAME'], 'duration' => 246]]
```

---

```php
bool KODIPLAYLIST_GoTo(integer $InstanzID, integer $Index);
```

Springt zu einem Eintrag der Playlist und startet die Wiedergabe.  

- `$Index`: Position des Eintrags in der Playlist (beginnend bei 0).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYLIST_GoTo(12345, 1); // true
```

### Einträge hinzufügen (Add)

```php
bool KODIPLAYLIST_AddGenre(integer $InstanzID, integer $GenreId);
```

Fügt der Playlist eine komplettes Genre hinzu.  

- `$GenreId`: Die Id des Genres (`genreid`) aus `KODIAUDIOLIB_GetGenres` bzw. `KODIVIDEOLIB_GetGenres`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYLIST_AddGenre(12345, 2); // true
```

---

```php
bool KODIPLAYLIST_AddSong(integer $InstanzID, integer $SongId);
bool KODIPLAYLIST_AddAlbum(integer $InstanzID, integer $AlbumId);
bool KODIPLAYLIST_AddArtist(integer $InstanzID, integer $ArtistId);
bool KODIPLAYLIST_AddMovie(integer $InstanzID, integer $MovieId);
bool KODIPLAYLIST_AddEpisode(integer $InstanzID, integer $EpisodeId);
bool KODIPLAYLIST_AddMusicVideo(integer $InstanzID, integer $MusicvideoId);
bool KODIPLAYLIST_AddFile(integer $InstanzID, string $File);
bool KODIPLAYLIST_AddDirectory(integer $InstanzID, string $Directory);
bool KODIPLAYLIST_AddDirectoryRecursive(integer $InstanzID, string $Directory);
```

Fügt Einträge ans Ende der Playlist an.  
Liefert `true` bei Erfolg, sonst `false`.

- `$SongId`: Die Id des Songs (`songid`) aus `KODIAUDIOLIB_GetSongs`.
- `$AlbumId`: Die Id des Albums (`albumid`) aus `KODIAUDIOLIB_GetAlbums`.
- `$ArtistId`: Die Id des Künstlers (`artistid`) aus `KODIAUDIOLIB_GetArtists`.
- `$MovieId`: Die Id des Films (`movieid`) aus `KODIVIDEOLIB_GetMovies`.
- `$EpisodeId`: Die Id der Episode (`episodeid`) aus `KODIVIDEOLIB_GetEpisodes`.
- `$MusicvideoId`: Die Id des Musikvideos (`musicvideoid`) aus `KODIVIDEOLIB_GetMusicVideos`.
- `$File`: Pfad der Datei aus Sicht von Kodi, z.B. aus `KODIFILES_GetDirectory`.
- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.

Hinweis: Bei einem defekten Bibliothekseintrag meldet Kodi -32602 "Invalid params" (im Test bei `AddAlbum` mit einem einzelnen Album).

Beispiel:

```php
KODIPLAYLIST_AddSong(12345, 224761); // true
KODIPLAYLIST_AddAlbum(12345, 251); // true
KODIPLAYLIST_AddArtist(12345, 196); // true
KODIPLAYLIST_AddFile(12345, 'smb://server/freigabe/Musik/Album/Titel.mp3'); // true
KODIPLAYLIST_AddDirectory(12345, 'smb://server/freigabe/Musik/Album/'); // true
KODIPLAYLIST_AddDirectoryRecursive(12345, 'smb://server/freigabe/Musik/'); // true
```

### Einträge einfügen (Insert)

```php
bool KODIPLAYLIST_InsertArtist(integer $InstanzID, integer $ArtistId, integer $Position);
```

Fügt in der Playlist alle Items eines Artist ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$ArtistId`: Die Id des Künstlers (`artistid`) aus `KODIAUDIOLIB_GetArtists`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYLIST_InsertArtist(12345, 196, 0); // true
KODIPLAYLIST_InsertAlbum(12345, 251, 0); // true
KODIPLAYLIST_InsertSong(12345, 224761, 1); // true
KODIPLAYLIST_InsertFile(12345, 'smb://server/freigabe/Musik/Album/Titel.mp3', 0); // true
```

---

```php
bool KODIPLAYLIST_InsertDirectory(integer $InstanzID, string $Directory, integer $Position);
```

Fügt in der Playlist alle Item eines Verzeichnisses ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertDirectoryRecursive(integer $InstanzID, string $Directory, integer $Position);
```

Fügt in der Playlist alle Item eines Verzeichnisses, sowie dessen Unterverzeichnisse, ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertEpisode(integer $InstanzID, integer $EpisodeId, integer $Position);
```

Fügt in der Playlist eine Episode ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$EpisodeId`: Die Id der Episode (`episodeid`) aus `KODIVIDEOLIB_GetEpisodes`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertGenre(integer $InstanzID, integer $GenreId, integer $Position);
```

Fügt in der Playlist eine komplettes Genre ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$GenreId`: Die Id des Genres (`genreid`) aus `KODIAUDIOLIB_GetGenres` bzw. `KODIVIDEOLIB_GetGenres`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertMovie(integer $InstanzID, integer $MovieId, integer $Position);
```

Fügt in der Playlist ein Filme ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$MovieId`: Die Id des Films (`movieid`) aus `KODIVIDEOLIB_GetMovies`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertMusicVideo(integer $InstanzID, integer $MusicvideoId, integer $Position);
```

Fügt in der Playlist ein Musicvideo ein.  
Alle anderen Einträge werden automatisch nach hinten verschoben.  

- `$MusicvideoId`: Die Id des Musikvideos (`musicvideoid`) aus `KODIVIDEOLIB_GetMusicVideos`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

---

```php
bool KODIPLAYLIST_InsertSong(integer $InstanzID, integer $SongId, integer $Position);
bool KODIPLAYLIST_InsertAlbum(integer $InstanzID, integer $AlbumId, integer $Position);
bool KODIPLAYLIST_InsertFile(integer $InstanzID, string $File, integer $Position);
```

Fügt Einträge an einer bestimmten Position in die Playlist ein.  
Liefert `true` bei Erfolg, sonst `false`.

- `$SongId`: Die Id des Songs (`songid`) aus `KODIAUDIOLIB_GetSongs`.
- `$Position`: Position, ab der eingefügt wird (beginnend bei `0`, `0` = vor dem ersten Titel).
- `$AlbumId`: Die Id des Albums (`albumid`) aus `KODIAUDIOLIB_GetAlbums`.
- `$File`: Pfad der Datei aus Sicht von Kodi, z.B. aus `KODIFILES_GetDirectory`.

### Einträge entfernen und tauschen

```php
bool KODIPLAYLIST_Remove(integer $InstanzID, integer $Position);
```

Entfernt einen Eintrag an der angegebenen Position aus der Playlist.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Position`: Position des zu entfernenden Eintrags (beginnend bei `0`).

Hinweis: Der Index wird nicht geprüft: auch `Remove(12345, 99999)` lieferte `true`.

Beispiel:

```php
KODIPLAYLIST_Remove(12345, 3); // true
```

---

```php
bool KODIPLAYLIST_Swap(integer $InstanzID, integer $Position1, integer $Position2);
```

Tauscht zwei Einträge innerhalb der Playlist.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Position1`: Position des ersten Eintrags (beginnend bei `0`).
- `$Position2`: Position des zweiten Eintrags (beginnend bei `0`).

Beispiel:

```php
KODIPLAYLIST_Swap(12345, 1, 2); // true
```

---

```php
bool KODIPLAYLIST_Clear(integer $InstanzID);
```

Leert die gesamte Playlist.  
Liefert `true` bei Erfolg, sonst `false`.

Beispiel:

```php
KODIPLAYLIST_Clear(12345); // true
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Playlist-Inhalte über Buttons verwalten
- Direktes Springen zu Einträgen
- Sortieren und Verändern der Playlist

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