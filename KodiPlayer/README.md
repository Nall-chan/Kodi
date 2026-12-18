[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi Player (KodiPlayer)  <!-- omit in toc -->

Ermöglicht die Steuerung der Wiedergabe sowie die Darstellung von Medieninhalten von Kodi in IP-Symcon.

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
  - [Aktueller Eintrag und Player](#aktueller-eintrag-und-player)
  - [Wiedergabesteuerung](#wiedergabesteuerung)
  - [Medien laden](#medien-laden)
  - [Audiospur, Videospur und Untertitel](#audiospur-videospur-und-untertitel)
  - [Bildformat](#bildformat)
  - [Bilder-Player](#bilder-player)
  - [Mediaplayer-Kachel](#mediaplayer-kachel)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Steuerung der Wiedergabe (Play, Pause, Stop, Geschwindigkeit, Position).
- Navigation in Medien und Playlists.
- Anzeige des aktuellen Medieninhalts (Cover, Titel, Album, Interpret, Fortschritt).
- Steuerung von Untertiteln, Audiospuren und Wiedergabemodi (Repeat, Shuffle, Partymodus).

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Konfigurierter Player-Typ (Audio, Video oder Bilder)

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite Audio](imgs/config.png)  
![Konfigurationsseite Bilder](imgs/config_picture.png)  
![Konfigurationsseite Video](imgs/config_video.png)  

| Eigenschaft                   | Name            |   Typ   | Standardwert | Beschreibung                                                                                                                                                                                                                                        |
| :---------------------------- | :-------------- | :-----: | :----------: | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Player-Typ                    | PlayerID        | integer |      0       | `0` = Audio, `1` = Video, `2` = Bilder                                                                                                                                                                                                              |
| Höhe Cover                    | CoverSize       | integer |     300      | Höhe des Covers in Pixeln                                                                                                                                                                                                                           |
| Cover                         | CoverTyp        | string  |    thumb     | Bevorzugte Bildart: `thumb` (Vorschaubild, alle), `album` (Album vor Interpret, Audio), `artist` (Interpret vor Vorschaubild, Audio), `fanart` (Fanart vor Poster, Video), `poster` (Poster vor Banner, Video), `banner` (Banner vor Poster, Video) |
| Videospur (nur Video)         | showVideoStream | boolean |     true     | Legt die Variable `videostream` an                                                                                                                                                                                                                  |
| Audio-Verzögerung (nur Video) | showAudioDelay  | boolean |     true     | Legt die Variable `audiodelay` an                                                                                                                                                                                                                   |
| Bildformat (nur Video)        | showViewMode    | boolean |     true     | Legt die Variable `viewmode` an                                                                                                                                                                                                                     |
| Tempo (nur Video)             | showTempo       | boolean |     true     | Legt die Variable `tempo` an                                                                                                                                                                                                                        |

> [!NOTE]  
> Bei der Wiedergabe von Bildern legt Kodi keine Playlist an. Eine [Playlist-Instanz](../KodiPlaylist/README.md) vom Typ `Bilder` bleibt dabei leer.

> [!WARNING]
> Ein Wechsel des Player-Typs löscht die Statusvariablen, die der neue Typ nicht benötigt.

Beispiel:

```php
IPS_SetProperty(12345, 'PlayerID', 1);
IPS_SetProperty(12345, 'showTempo', true);
IPS_ApplyChanges(12345);
```

Die Schaltflächen im Bereich `Mediaplayer-Kachel` des Formulars (Funktionen [KODIPLAYER_CreateTileLinks](#7-php-befehlsreferenz) und `KODIPLAYER_RemoveTileLinks`) legen Links auf die Lautstärke, die Stummschaltung (Instanz Kodi Application) und die Playlist unterhalb der Player-Instanz an bzw. entfernen sie wieder, damit die Mediaplayer-Kachel alle Elemente zeigt (siehe [Kachel Visualisierung](#kachel-visualisierung)).

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Welche Variablen existieren, hängt vom Player-Typ ab.

| Name               | Ident       |     Typ      |    Player    | Beschreibung                                                              |
| :----------------- | :---------- | :----------: | :----------: | :------------------------------------------------------------------------ |
| Status             | Status      |   integer    |     alle     | Wiedergabe steuern (Zurück, Stopp, Pause, Play, Weiter)                   |
| Geschwindigkeit    | speed       |   integer    |     alle     | Abspielgeschwindigkeit, bei Bildern nur Zurück/Pause/Vorwärts             |
| Position           | percentage  |    float     |     alle     | Wiedergabeposition in Prozent, schaltbar                                  |
| Zufall             | shuffled    |   boolean    |     alle     | Zufallswiedergabe                                                         |
| Titel              | label       |    string    |     alle     | Titel des aktuellen Eintrags                                              |
| Wiederholen        | repeat      |   integer    | Audio, Video | Wiederholmodus                                                            |
| Partymodus         | partymode   |   boolean    | Audio, Video | Partymodus                                                                |
| Jahr               | year        |   integer    | Audio, Video | Erscheinungsjahr                                                          |
| Genre              | genre       |    string    | Audio, Video | Genre                                                                     |
| Dauer              | duration    |    string    | Audio, Video | Gesamtdauer als Text                                                      |
| Spielzeit          | time        |    string    | Audio, Video | Aktuelle Spielzeit als Text                                               |
| Tempo              | tempo       |    float     |    Video     | Wiedergabetempo 0,8 bis 1,5 (optional, Eigenschaft `showTempo`)           |
| Album              | album       |    string    |    Audio     | Album                                                                     |
| Track              | track       |   integer    |    Audio     | Titelnummer                                                               |
| Disc               | disc        |   integer    |    Audio     | Datenträgernummer                                                         |
| Artist             | artist      |    string    |    Audio     | Interpret                                                                 |
| Lyrics             | lyrics      |    string    |    Audio     | Liedtext                                                                  |
| Serie              | showtitle   |    string    |    Video     | Titel der Serie                                                           |
| Kanal              | channel     |    string    |    Video     | Sender bei Live-TV                                                        |
| Staffel            | season      |   integer    |    Video     | Staffel                                                                   |
| Episode            | episode     |   integer    |    Video     | Folge                                                                     |
| Handlung           | plot        |    string    |    Video     | Beschreibung                                                              |
| Audiospur          | audiostream |   integer    |    Video     | Auswahl der Audiospur                                                     |
| Aktiver Untertitel | subtitle    |   integer    |    Video     | Auswahl des Untertitels                                                   |
| Videospur          | videostream |   integer    |    Video     | Auswahl der Videospur (optional, Eigenschaft `showVideoStream`)           |
| Audio-Verzögerung  | audiodelay  |    float     |    Video     | Verzögerung des Tons in Sekunden (optional, Eigenschaft `showAudioDelay`) |
| Bildformat         | viewmode    |   integer    |    Video     | Bildformat (optional, Eigenschaft `showViewMode`)                         |
| Cover              | CoverIMG    | Medienobjekt |     alle     | Cover bzw. Vorschaubild des aktuellen Eintrags                            |

Folgende Profile werden genutzt:

| Ident    | Profil                  |
| :------- | :---------------------- |
| artist   | `~Artist`               |
| repeat   | `~Repeat`               |
| shuffled | `~Shuffle`              |
| label    | `~Song`                 |
| Status   | `~PlaybackPreviousNext` |

> [!NOTE]
> Das Cover ist ein Medienobjekt, das die Instanz selbst anlegt (Größe und Bildart siehe Eigenschaften).

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz wird in der Kachel-Visualisierung als Mediaplayer dargestellt, da sie die Variable `Status` mit dem Profil `~PlaybackPreviousNext` enthält.  
Zusätzlich nutzt die Mediaplayer-Kachel die Variablen `Position` (Schieberegler mit der Verwendung „Fortschritt“), `Wiederholen` (`~Repeat`), `Zufall` (`~Shuffle`), `Titel` (`~Song`) und beim Audio-Player `Artist` (`~Artist`).  

![Mediaplayer-Kachel Audio-Player](imgs/tile_instance.png)  
![Mediaplayer-Kachel Video-Player](imgs/tile_instance_video.png)  
![Mediaplayer-Kachel Bilder-Player](imgs/tile_instance_picture.png)  

Maximiert und in der Darstellung `Liste` zeigt die Kachel alle Variablen der Instanz, hier beim Audio-Player, Video-Player und beim Bilder-Player. Das Cover erscheint in der Liste nur als Symbol zum Öffnen.  

![Kachel Liste Audio-Player](imgs/tile_list.png)  
![Kachel Liste Video-Player](imgs/tile_list_video.png)  
![Kachel Liste Bilder-Player](imgs/tile_list_picture.png)  

> [!NOTE]
> Lautstärke und Stummschaltung gehören in Kodi zur Anwendung und liegen deshalb in der Instanz [Kodi Anwendung](../KodiApplication/README.md). Die aktuelle Wiedergabeliste liegt in der Instanz [Kodi Playlist](../KodiPlaylist/README.md). Die Mediaplayer-Kachel des Players zeigt diese Elemente daher nicht an.

> [!TIP]
> Eine Mediaplayer-Kachel mit allen Elementen lässt sich mit einer Instanz `Dummy Modul` erreichen. Darunter Links auf die Variablen `Status`, `Position`, `Wiederholen`, `Zufall`, `Titel` und `Artist` dieser Instanz anlegen, außerdem auf `Mute` und `Volume` der Instanz Kodi Application sowie auf die Variable `Playlist` (Profil `~Playlist`) der passenden Instanz Kodi Playlist.

### WebFront Visualisierung

Das WebFront zeigt die Symbole der Variablen `Partymodus`, `Position`, `Geschwindigkeit`, `Tempo`, `Audio-Verzögerung` und `Bildformat` nicht an und beschriftet den Schalter `Partymodus` mit `Off` und `On`.  

![WebFront Audio-Player](imgs/webfront.png)  
![WebFront Bilder-Player](imgs/webfront_picture.png)  
![WebFront Video-Player](imgs/webfront_video.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

### Aktueller Eintrag und Player

```php
array|false KODIPLAYER_GetItem(integer $InstanzID);
```

Holt die Daten des aktuell wiedergegebenen Eintrags und gibt diese als assoziatives Array zurück.  
Liefert ein Array bei Erfolg, sonst `false`.

Beispiel:

```php
$Item = KODIPLAYER_GetItem(12345); // Audio-Player während der Wiedergabe
// ['album' => 'Kibou ni Tsuite', 'albumartist' => ['NO NAME'], 'albumid' => 251, ...] (33 Felder)
```

---

```php
false|array KODIPLAYER_GetPlayers(integer $InstanzID, string $Media);
```

Liefert alle Player von Kodi (intern, extern, UPnP-Renderer).  

- `$Media`: Filter: 'all', 'video' oder 'audio'.

Rückgabe: Array mit den Playern (name, type, playsvideo, playsaudio) oder false bei Fehler.

Hinweis: Getestete Werte für `$Media`: `audio`, `video` und `all`. `picture` und `pictures` lehnt die Funktion mit "Ungültiger Typ" ab.

Beispiel:

```php
$Player = KODIPLAYER_GetPlayers(12345, 'audio');
// [['name' => 'PAPlayer', 'playsaudio' => true, 'playsvideo' => false, 'type' => 'music']]
```

### Wiedergabesteuerung

```php
bool KODIPLAYER_Play(integer $InstanzID);
bool KODIPLAYER_Pause(integer $InstanzID);
bool KODIPLAYER_Stop(integer $InstanzID);
```

Steuert die Wiedergabe. `Play` setzt eine pausierte Wiedergabe fort. Läuft nichts, startet `Play` die Playlist des Players.  
Liefert `true` bei Erfolg, sonst `false`.

Hinweis: Ohne laufende oder pausierte Wiedergabe melden `Pause` und `Stop` „Player nicht aktiv“, `Play` nur bei leerer Playlist.

Beispiel:

```php
KODIPLAYER_Pause(12345); // true
KODIPLAYER_Play(12345); // true
```

---

```php
bool KODIPLAYER_GoToNext(integer $InstanzID);
bool KODIPLAYER_GoToPrevious(integer $InstanzID);
bool KODIPLAYER_GoToTrack(integer $InstanzID, integer $Value);
```

Springt zum nächsten, vorherigen oder einem bestimmten Titel in der Playlist.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: Nummer des Titels in der Wiedergabeliste (1 = erster Eintrag).

Beispiel:

```php
KODIPLAYER_GoToNext(12345); // true
```

Hinweis: Der Index wird nicht geprüft: auch `GoToTrack(12345, 999)` lieferte `true`.

Beispiel:

```php
KODIPLAYER_GoToTrack(12345, 2); // true
```

---

```php
bool KODIPLAYER_SetPosition(integer $InstanzID, integer $Value);
```

Springt auf eine Position innerhalb der Wiedergabe.  

- `$Value`: Position als Anteil der Gesamtlaufzeit in Prozent, ganze Zahl von `0` (Anfang) bis `100` (Ende). Bei einem Titel von 4 Minuten springt `50` auf 2:00.

Liefert `true` bei Erfolg, sonst `false`.

Beispiel:

```php
KODIPLAYER_SetPosition(12345, 30); // true
```

---

```php
bool KODIPLAYER_SetSpeed(integer $InstanzID, integer $Value);
```

Setzt die Abspielgeschwindigkeit (`-32`, `-16`, `-8`, `-4`, `-2`, `0`, `1`, `2`, `4`, `8`, `16`, `32`).  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: Faktor der Geschwindigkeit: `1` = normal, `2` bis `32` = Vorlauf, negative Werte = Rücklauf, `0` = Pause.

Hinweis: Beim Bilder-Player meldet `SetSpeed` den Fehler "Fehler beim senden von Play.".

Beispiel:

```php
KODIPLAYER_SetSpeed(12345, 2); // true
```

---

```php
bool KODIPLAYER_SetTempo(integer $InstanzID, float $Value);
```

Setzt das Wiedergabetempo mit Tonhöhenkorrektur.  

- `$Value`: Tempo, z.B. 1.0 für normal. Kodi bietet 0.8 bis 1.5 an.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Kodi bietet das Tempo nur für Video an, und nur, wenn in Kodi unter `Einstellungen` → `Player` → `Videos` die Option `Wiedergabe mit Bildschirm synchronisieren` eingeschaltet ist. Sonst meldet Kodi den Fehler -32100 "Failed to execute method" (auch für 1.0) und die Funktion liefert `false`. Der Audio-Player meldet diesen Fehler immer. Eine neue Wiedergabe beginnt wieder mit Tempo 1.0.

---

```php
bool KODIPLAYER_SetRepeat(integer $InstanzID, integer $Value);
```

Setzt den Wiederholungsmodus (`0` = aus, `1` = Titel, `2` = Alle).  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: `0` = aus, `1` = aktueller Titel, `2` = gesamte Playlist.

Hinweis: Werte außerhalb von 0 bis 2 meldet die Funktion mit "Value muss zwischen 0 und 2 liegen.".

Beispiel:

```php
KODIPLAYER_SetRepeat(12345, 1); // true
```

---

```php
bool KODIPLAYER_SetShuffle(integer $InstanzID, bool $Value);
```

De-/Aktiviert den Zufallsmodus.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: True für Zufallswiedergabe aktiv, false für inaktiv.

Beispiel:

```php
KODIPLAYER_SetShuffle(12345, true); // true
```

---

```php
bool KODIPLAYER_SetPartymode(integer $InstanzID, bool $Value);
```

De-/Aktiviert den Partymodus.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: True für Partymodus aktiv, false für inaktiv.

Beispiel:

```php
KODIPLAYER_SetPartymode(12345, false); // true
```

### Medien laden

```php
bool KODIPLAYER_LoadAlbum(integer $InstanzID, integer $AlbumId);
```

Lädt ein Album und startet die Wiedergabe.  

- `$AlbumId`: Die Id des Albums (`albumid`) aus `KODIAUDIOLIB_GetAlbums`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Bei einem defekten Bibliothekseintrag meldet Kodi -32602 "Invalid params" (im Test bei einem einzelnen Album). Bei einer Wiedergabe aus SMB-Quellen kann es vorkommen, dass die Funktion "Keine Antwort von Kodi." meldet, obwohl Kodi die Wiedergabe startet (gilt für alle `Load*`-Funktionen).

Beispiel:

```php
KODIPLAYER_LoadAlbum(12345, 251); // true
```

---

```php
bool KODIPLAYER_LoadArtist(integer $InstanzID, integer $ArtistId);
```

Lädt alle Item eines Artist und startet die Wiedergabe.  

- `$ArtistId`: Die Id des Künstlers (`artistid`) aus `KODIAUDIOLIB_GetArtists`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Im Test meldete die Funktion "Keine Antwort von Kodi." nach ca. 5 Sekunden, obwohl Kodi die Wiedergabe startete (Quelle: SMB-Freigabe).

Beispiel:

```php
KODIPLAYER_LoadArtist(12345, 196);
```

---

```php
bool KODIPLAYER_LoadChannel(integer $InstanzID, integer $ChannelId);
```

Lädt einen PVR-Kanal und startet die Wiedergabe.  

- `$ChannelId`: Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Ohne PVR-Addon meldet die Funktion "Keine Antwort von Kodi.".

---

```php
bool KODIPLAYER_LoadDirectory(integer $InstanzID, string $Directory);
```

Lädt alle Item eines Verzeichnisses und startet die Wiedergabe.  

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadDirectory(12345, 'smb://server/freigabe/Musik/Album/'); // true
```

---

```php
bool KODIPLAYER_LoadDirectoryRecursive(integer $InstanzID, string $Directory);
```

Lädt alle Item eines Verzeichnisses, sowie dessen Unterverzeichnisse, und startet die Wiedergabe.  

- `$Directory`: Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadDirectoryRecursive(12345, 'smb://server/freigabe/Musik/'); // true
```

---

```php
bool KODIPLAYER_LoadEpisode(integer $InstanzID, integer $EpisodeId);
```

Lädt eine Episode und startet die Wiedergabe.  

- `$EpisodeId`: Die Id der Episode (`episodeid`) aus `KODIVIDEOLIB_GetEpisodes`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadEpisode(12345, 37); // true
```

---

```php
bool KODIPLAYER_LoadFile(integer $InstanzID, string $File);
```

Lädt eine Datei und startet die Wiedergabe.  

- `$File`: Pfad der Datei aus Sicht von Kodi, z.B. aus `KODIFILES_GetDirectory`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadFile(12345, 'smb://server/freigabe/Musik/Album/Titel.mp3'); // true
```

---

```php
bool KODIPLAYER_LoadGenre(integer $InstanzID, integer $GenreId);
```

Lädt eine komplettes Genre und startet die Wiedergabe.  

- `$GenreId`: Die Id des Genres (`genreid`) aus `KODIAUDIOLIB_GetGenres` bzw. `KODIVIDEOLIB_GetGenres`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Im Test meldete die Funktion "Keine Antwort von Kodi.", obwohl Kodi die Wiedergabe startete (Quelle: SMB-Freigabe, 1875 Titel). Der Splitter wechselte dabei kurz in den Status 203.

---

```php
bool KODIPLAYER_LoadMovie(integer $InstanzID, integer $MovieId);
```

Lädt ein Film und startet die Wiedergabe.  

- `$MovieId`: Die Id des Films (`movieid`) aus `KODIVIDEOLIB_GetMovies`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadMovie(12345, 40); // true
```

---

```php
bool KODIPLAYER_LoadMusicvideo(integer $InstanzID, integer $MusicvideoId);
```

Lädt ein Musikvideo und startet die Wiedergabe.  

- `$MusicvideoId`: Die Id des Musikvideos (`musicvideoid`) aus `KODIVIDEOLIB_GetMusicVideos`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadMusicvideo(12345, 1); // true
```

---

```php
bool KODIPLAYER_LoadPlaylist(integer $InstanzID);
```

Lädt die Playlist und startet die Wiedergabe.  

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Beispiel:

```php
KODIPLAYER_LoadPlaylist(12345); // true
```

---

```php
bool KODIPLAYER_LoadRecording(integer $InstanzID, integer $RecordingId);
```

Lädt eine Aufzeichnung und startet die Wiedergabe.  

- `$RecordingId`: Die Id der Aufnahme (`recordingid`) aus `KODIPVR_GetRecordings`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Ohne PVR-Addon meldet Kodi -32602 "Invalid params".

---

```php
bool KODIPLAYER_LoadSong(integer $InstanzID, integer $SongId);
```

Lädt ein Songs und startet die Wiedergabe.  

- `$SongId`: Die Id des Songs (`songid`) aus `KODIAUDIOLIB_GetSongs`.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Im Test meldete die Funktion beim ersten Aufruf "Keine Antwort von Kodi.", obwohl Kodi die Wiedergabe startete (Quelle: SMB-Freigabe).

Beispiel:

```php
KODIPLAYER_LoadSong(12345, 224761);
```

---

```php
bool KODIPLAYER_LoadEx(integer $InstanzID, string $Type, string $Value, integer $Shuffle, integer $Repeat, bool $Resume);
```

Lädt ein Medium mit Optionen für Zufall, Wiederholung und Fortsetzen und startet die Wiedergabe.  

- `$Type`: Medientyp: Album, Artist, Genre, Song, Movie, Episode, Musicvideo, Channel, Recording, File, Directory, DirectoryRecursive oder Playlist.
- `$Value`: ID aus der Kodi-Datenbank oder Pfad. Bei Playlist die Startposition ab 1 (leer = Anfang).
- `$Shuffle`: Zufallswiedergabe: -1 = unverändert, 0 = aus, 1 = an.
- `$Repeat`: Wiederholung: -1 = unverändert, 0 = aus, 1 = Titel, 2 = Alle (wie SetRepeat).
- `$Resume`: True, um ab dem gespeicherten Fortsetzungspunkt zu starten.

Rückgabe: TRUE bei erfolgreicher Ausführung, sonst FALSE.

Hinweis: Ein unbekannter Medientyp wird mit "Ungültiger Medientyp" gemeldet.

Beispiel:

```php
KODIPLAYER_LoadEx(12345, 'Song', '224761', 1, 2, false); // true
```

### Audiospur, Videospur und Untertitel

```php
bool KODIPLAYER_SetAudioStream(integer $InstanzID, integer $Value);
```

Aktiviert die Audiospur mit dem übergebenen Index.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: Index der Audiospur, beginnend bei `0`. Er entspricht dem Wert der Statusvariable „Audiospur“.

Hinweis: Beim Audio-Player meldet Kodi -32100 "Failed to execute method".

Beispiel:

```php
KODIPLAYER_SetAudioStream(12345, 0); // true (Video-Player)
```

---

```php
bool KODIPLAYER_SetVideoStream(integer $InstanzID, integer $Value);
```

Wechselt die Videospur (nur bei Medien mit mehreren Videospuren).  

- `$Value`: Index der Videospur, beginnend bei `0`. Er entspricht dem Wert der Statusvariable „Videospur“.

Rückgabe: True bei Erfolg, sonst false.

Beispiel:

```php
KODIPLAYER_SetVideoStream(12345, 0); // true (Video-Player)
```

---

```php
bool KODIPLAYER_SetSubtitle(integer $InstanzID, integer $Value);
```

Aktiviert den Untertitel mit dem übergebenen Index. `-1` deaktiviert den Untertitel.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Value`: Index des Untertitels, beginnend bei `0`, oder `-1` für keinen. Er entspricht dem Wert der Statusvariable „Untertitel“.

Hinweis: Beim Audio-Player meldet Kodi -32100 "Failed to execute method". Beim Video-Player lehnte Kodi `SetSubtitle(12345, 0)` mit -32602 "Invalid params" ab.

---

```php
bool KODIPLAYER_AddSubtitle(integer $InstanzID, string $Subtitle);
```

Lädt eine zusätzliche Untertiteldatei zur aktuellen Wiedergabe.  

- `$Subtitle`: Lokaler Pfad (aus Sicht von Kodi) oder URL der Untertiteldatei.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Video-Player verfügbar, sonst "Nur beim Video-Player verfügbar.".

Beispiel:

```php
KODIPLAYER_AddSubtitle(12345, 'smb://server/freigabe/Untertitel.srt'); // true
```

---

```php
bool KODIPLAYER_SetAudioDelay(integer $InstanzID, float $Value);
```

Setzt die Verzögerung des Tons zum Bild.  

- `$Value`: Verzögerung in Sekunden, Vielfache von 0,025. Standardbereich von Kodi -10 bis 10.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Video-Player verfügbar.

Beispiel:

```php
KODIPLAYER_SetAudioDelay(12345, 0.1); // true
```

---

```php
false|float KODIPLAYER_GetAudioDelay(integer $InstanzID);
```

Liest die aktuelle Verzögerung des Tons zum Bild.  

Rückgabe: Verzögerung in Sekunden oder false bei Fehler.

Hinweis: Nur beim Video-Player verfügbar, sonst "Nur beim Video-Player verfügbar.".

Beispiel:

```php
$Delay = KODIPLAYER_GetAudioDelay(12345); // 0.0
```

### Bildformat

```php
bool KODIPLAYER_SetViewMode(integer $InstanzID, string $Value);
```

Setzt das Bildformat der Videowiedergabe.  

- `$Value`: Bildformat: normal, zoom, stretch4x3, widezoom, stretch16x9, original, stretch16x9nonlin, zoom120width oder zoom110width.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Video-Player verfügbar. Gültige Werte: `normal`, `zoom`, `stretch4x3`, `widezoom`, `stretch16x9`, `original`, `stretch16x9nonlin`, `zoom120width`, `zoom110width`.

Beispiel:

```php
KODIPLAYER_SetViewMode(12345, 'stretch4x3'); // true
```

---

```php
false|array KODIPLAYER_GetViewMode(integer $InstanzID);
```

Liest das Bildformat und die Bildeinstellungen der Videowiedergabe.  

Rückgabe: Array mit viewmode, zoom, pixelratio, verticalshift und nonlinearstretch oder false bei Fehler.

Beispiel:

```php
$Modus = KODIPLAYER_GetViewMode(12345);
// ['viewmode' => 'normal', 'zoom' => 1, 'pixelratio' => 1, 'verticalshift' => 0, 'nonlinearstretch' => false]
```

### Bilder-Player

```php
bool KODIPLAYER_Zoom(integer $InstanzID, integer $Level);
```

Setzt die Zoomstufe des aktuellen Bildes (nur Bilder-Player).  

- `$Level`: Zoomstufe 1 (kein Zoom) bis 10.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Bilder-Player verfügbar. Gültig sind Werte von 1 bis 10 (sonst "Level muss zwischen 1 und 10 liegen."). Im Test kam bei `Zoom` und `ZoomIn` häufig keine Antwort von Kodi ("Keine Antwort von Kodi."), `ZoomOut` lieferte `true`.

---

```php
bool KODIPLAYER_ZoomIn(integer $InstanzID);
```

Vergrößert das aktuelle Bild um eine Stufe (nur Bilder-Player).  

Rückgabe: True bei Erfolg, sonst false.

---

```php
bool KODIPLAYER_ZoomOut(integer $InstanzID);
```

Verkleinert das aktuelle Bild um eine Stufe (nur Bilder-Player).  

Rückgabe: True bei Erfolg, sonst false.

Beispiel:

```php
KODIPLAYER_ZoomOut(12345); // true
```

---

```php
bool KODIPLAYER_Rotate(integer $InstanzID, bool $Clockwise);
```

Dreht das aktuelle Bild um 90 Grad (nur Bilder-Player).  

- `$Clockwise`: True im Uhrzeigersinn, false gegen den Uhrzeigersinn.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Bilder-Player verfügbar.

Beispiel:

```php
KODIPLAYER_Rotate(12345, true); // true
```

---

```php
bool KODIPLAYER_Move(integer $InstanzID, string $Direction);
```

Verschiebt den sichtbaren Ausschnitt des gezoomten Bildes (nur Bilder-Player).  

- `$Direction`: Richtung: 'left', 'right', 'up' oder 'down'.

Rückgabe: True bei Erfolg, sonst false.

Hinweis: Nur beim Bilder-Player verfügbar. Eine ungültige Richtung meldet die Funktion mit "Ungültige Richtung".

Beispiel:

```php
KODIPLAYER_Move(12345, 'left'); // true
```

### Mediaplayer-Kachel

```php
string|false KODIPLAYER_CreateTileLinks(integer $InstanzID);
```

Legt unterhalb der Player-Instanz Links auf `Volume` und `Mute` der Instanz Kodi Application sowie auf die Variable `Playlist` der passenden Instanz Kodi Playlist an, damit die Mediaplayer-Kachel alle Elemente zeigt. Gesucht wird nur bei Instanzen am selben Kodi-Splitter. Bereits vorhandene Links bleiben erhalten und erhalten das aktuelle Ziel.  
Die Funktion wird auch von der Schaltfläche `Links anlegen` im Formular aufgerufen.

Rückgabe: Meldung als Text bei Erfolg, sonst FALSE (z.B. wenn die Instanz keinen Splitter hat oder die Instanzen Application bzw. Playlist fehlen).

**Beispiel:**

```php
echo KODIPLAYER_CreateTileLinks(12345);
```

---

```php
string KODIPLAYER_RemoveTileLinks(integer $InstanzID);
```

Löscht die von `KODIPLAYER_CreateTileLinks` angelegten Links unterhalb der Player-Instanz. Die Ziele der Links bleiben unverändert.  
Die Funktion wird auch von der Schaltfläche `Links entfernen` im Formular aufgerufen.

Rückgabe: Meldung als Text.

**Beispiel:**

```php
echo KODIPLAYER_RemoveTileLinks(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Wiedergabe steuern über Buttons
- Position in der Wiedergabe anpassen
- Audiospur und Untertitel auswählen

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