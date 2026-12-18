[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Kodi für Symcon <!-- omit in toc -->

Implementierung der Kodi JSON-RPC API in IP-Symcon.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [Vorbemerkungen](#vorbemerkungen)
  - [Zur Library](#zur-library)
  - [Zur Integration von Geräten](#zur-integration-von-geräten)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltende Module](#4-enthaltende-module)
  - [Kodi Discovery:](#kodi-discovery)
  - [Kodi Konfigurator:](#kodi-konfigurator)
  - [Kodi Splitter:](#kodi-splitter)
  - [Kodi Erweiterungen:](#kodi-erweiterungen)
  - [Kodi Anwendung:](#kodi-anwendung)
  - [Kodi Audio Datenbank:](#kodi-audio-datenbank)
  - [Kodi Favoriten:](#kodi-favoriten)
  - [Kodi Dateien:](#kodi-dateien)
  - [Kodi Benutzeroberfläche:](#kodi-benutzeroberfläche)
  - [Kodi Fernbedienung:](#kodi-fernbedienung)
  - [Kodi TV/Radio:](#kodi-tvradio)
  - [Kodi Player:](#kodi-player)
  - [Kodi Playlist:](#kodi-playlist)
  - [Kodi Einstellungen:](#kodi-einstellungen)
  - [Kodi System:](#kodi-system)
  - [Kodi Video Datenbank:](#kodi-video-datenbank)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

Ermöglicht das Steuern und das Empfangen von Statusänderungen von der Mediacenter-Software Kodi über das Netzwerk.  
Direkte Bedienung in der Kachel-Visualisierung (eigene Kacheln für Playlist, Favoriten, Erweiterungen, TV/Radio, Fernbedienung, Audio-Datenbank, Video-Datenbank und Dateien) und im WebFront.  
Abbilden fast der gesamten Kodi-API im vollen Funktionsumfang in PHP-Befehlen für eigene Scripte in IPS.

So kann eine Übersicht mit allen Kacheln in der Kachel-Visualisierung aussehen:  

![Übersicht aller Kacheln in der Kachel-Visualisierung](imgs/tile_overview.png)  

## Vorbemerkungen

### Zur Library

Die Kodi Library implementiert die Kodi JSON-RPC API in IP-Symcon. Sie ermöglicht die Steuerung und Überwachung von Kodi-Medienzentren über das Netzwerk. Die Bibliothek ist modular aufgebaut und besteht aus folgenden Komponenten:

- **KodiSplitter** – Zentrale Kommunikationsinstanz für die JSON-RPC-Verbindung zu Kodi
- **Geräte-Module** – Jeweils eine Instanz pro Funktionsbereich der Kodi-API (z. B. Player, Playlist, System)
- **KodiDiscovery** – Automatische Erkennung von Kodi-Geräten im Netzwerk per mDNS
- **KodiConfigurator** – Unterstützung bei der Einrichtung der Geräte-Instanzen

### Zur Integration von Geräten

Die Integration eines Kodi-Geräts erfolgt in mehreren Schritten:

1. **Discovery** – Die Discovery-Instanz findet Kodi-Geräte im lokalen Netzwerk automatisch.
2. **Konfigurator** – Der Konfigurator legt alle benötigten Instanzen für ein gefundenes Gerät an.
3. **Splitter + IO** – Der Splitter stellt die Verbindung zum Kodi JSON-RPC Server her und verteilt Events an die Device-Instanzen.
4. **Device-Instanzen** – Jede Device-Instanz bildet einen Funktionsbereich der Kodi-API ab und stellt Statusvariablen sowie Aktionsmöglichkeiten bereit.

In den Kodi-Systemen müssen vorab folgende Einstellungen vorgenommen werden:

- In Einstellungen/Dienste/Steuerung/Webserver
   - Steuerung über HTTP erlauben.
   - Username und Password nach eigenem Ermessen.
- In Einstellungen/Dienste/Steuerung/Anwendungskontrolle
   - Fernsteuerung durch Anwendungen anderer Rechner erlauben.
- In Einstellungen/Dienste/UpnP/DLNA
   - UPnP-Support aktivieren.

![Kodi Einstellungen Steuerung](imgs/kodi1.png)  
![Kodi Einstellungen UPnP / DLNA](imgs/kodi2.png)  

> [!NOTE]
> Damit Geräte über die Discovery-Instanz gefunden werden können, müssen bei gerouteten Netzen und bei NAT-Systemen Multicast-Pakete korrekt weitergeleitet werden.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Kodi-Installation auf einem unterstützten System

## 3. Software-Installation

Über den 'Module-Store' in IPS das Modul 'Kodi' hinzufügen.  

![Module-Store](imgs/install.png)  

## 4. Enthaltende Module

### [Kodi Discovery:](KodiDiscovery/)

- Automatische Erkennung von Kodi-Geräten im Netzwerk per mDNS (Bonjour).
- Einfaches Einrichten von Konfiguratoren für gefundene Kodi-Instanzen.

### [Kodi Konfigurator:](KodiConfigurator/)

- Auslesen und Darstellen aller in Kodi und IPS bekannten Geräte und Instanzen.
- Einfaches Anlegen und Konfigurieren von neuen Geräte-Instanzen in IPS.

### [Kodi Splitter:](KodiSplitter/)

- Zentrale Kommunikationsinstanz für die JSON-RPC-Verbindung zu Kodi.
- Verwaltung der TCP-Verbindung, KeepAlive und Watchdog.

### [Kodi Erweiterungen:](KodiAddons/)

- Addons de-/aktivieren, lesen und ausführen, mit eigener Kachel.

### [Kodi Anwendung:](KodiApplication/)

- Steuerung der Lautstärke, Stummschaltung, Software beenden und Statusanzeige.

### [Kodi Audio Datenbank:](KodiAudioLibrary/)

- Audio-Datenbank lesen, Künstler/Alben/Songs abfragen, Scannen und Bereinigen, mit eigener Kachel zum Durchsuchen.

### [Kodi Favoriten:](KodiFavorites/)

- Favoriten lesen und ausführen, mit eigener Kachel.

### [Kodi Dateien:](KodiFiles/)

- Medienquellen, Verzeichnisse und Datei-Eigenschaften auslesen, mit eigener Kachel zum Durchsuchen.

### [Kodi Benutzeroberfläche:](KodiGUI/)

- Aktuelles Fenster, Steuerung, Skin, Vollbildmodus und Benachrichtigungen verwalten.

### [Kodi Fernbedienung:](KodiInput/)

- Tastendrücke, Aktionen und Texteingaben an Kodi senden, mit eigener Kachel als Fernbedienung.

### [Kodi Player:](KodiPlayer/)

- Playerstatus und aktuelle Wiedergabe steuern und visualisieren.

### [Kodi Playlist:](KodiPlaylist/)

- Playlists beschreiben, lesen und bearbeiten, mit eigener Kachel.

### [Kodi TV/Radio:](KodiPVR/)

- TV- und Radio-Kanäle, Aufnahmen und Timer verwalten sowie Kanalsuche ausführen, mit eigener Kachel.

### [Kodi Einstellungen:](KodiSettings/)

- Einstellungen von Kodi lesen, schreiben und verwalten.

### [Kodi System:](KodiSystem/)

- Systemzustand steuern (Ein/Aus, Neustart, Standby) und optische Laufwerke verwalten.

### [Kodi Video Datenbank:](KodiVideoLibrary/)

- Video-Datenbank lesen, Filme/Serien/Musikvideos abfragen, Scannen und Bereinigen, mit eigener Kachel zum Durchsuchen.

## 5. Anhang

### 1. GUID der Module

|     Instanz      |     Typ      |    Prefix    |                  GUID                  |
| :--------------: | :----------: | :----------: | :------------------------------------: |
|  KodiDiscovery   |  Discovery   |     KODI     | {D297668E-5D80-4A77-9F37-A33AA35F4F4B} |
|   KodiSplitter   |   Splitter   |   KODIRPC    | {D2F106B5-4473-4C19-A48F-812E8BAA316C} |
| KodiConfigurator | Konfigurator |   KODICONF   | {7B4F8B62-7AB4-4877-AD60-F3B294DDB43E} |
|    KodiAddons    |    Device    |  KODIADDONS  | {0731DD94-99E6-43D8-9BE3-2854B0C6EF24} |
| KodiApplication  |    Device    |   KODIAPP    | {3AF936C4-9B31-48EC-84D8-A30F0BEF104C} |
| KodiAudioLibrary |    Device    | KODIAUDIOLIB | {AA078FB4-30C1-4EF1-A2DE-5F957F58BDDC} |
|  KodiFavorites   |    Device    |   KODIFAV    | {DA2C90A2-3863-4454-9B07-FBD083420E10} |
|    KodiFiles     |    Device    |  KODIFILES   | {54827867-BB3B-4ACC-A453-7A8D4DC78130} |
|     KodiGUI      |    Device    |   KODIGUI    | {E15F2C11-0B28-4CFB-AEE6-463BD313A964} |
|    KodiInput     |    Device    |  KODIINPUT   | {9F3BE8BB-4610-49F4-A41A-40E14F641F43} |
|    KodiPlayer    |    Device    |  KODIPLAYER  | {BA014AD9-9568-4F12-BE31-17D37BFED06D} |
|   KodiPlaylist   |    Device    | KODIPLAYLIST | {7D73D0FF-0CC7-43D0-A196-0D6143E52756} |
|     KodiPVR      |    Device    |   KODIPVR    | {9D73D46E-7B80-4814-A7B2-31768DC6AB7E} |
|   KodiSettings   |    Device    | KODISETTINGS | {310E1F8B-D1B2-460C-9DBB-C7C500B28658} |
|    KodiSystem    |    Device    |   KODISYS    | {03E18A60-02FD-45E8-8A2C-1F8E247C92D0} |
| KodiVideoLibrary |    Device    | KODIVIDEOLIB | {07943DF4-FAB9-454F-AA9E-702A5F9C9D57} |

### 2. Changelog

**Version 3.52:**  

**Änderungen**

- Audio-Datenbank, Video-Datenbank, Dateien: Die Kachel merkt sich den geöffneten Pfad, die Suche und die Scrollposition. Beim Maximieren und beim Zurück begann sie bisher wieder auf der obersten Ebene.  

**Fehlerbehebungen**

- Alle Kacheln: In der Symcon-App ließ sich eine Kachel mit zwei Fingern vergrößern und danach verschieben, der Inhalt lag dann unter der Überschrift.  

**Version 3.51:**  

**Änderungen**

- Alle Module: Fehlermeldungen von Instanz-Funktionen enthalten beim Aufruf aus Skripten, Ereignissen und Timern nur noch den Meldungstext, ohne die zusätzliche Zeile mit Datei und Zeilennummer des Moduls.  
- Alle Module: Die bis Version 3.12 genutzten Profile werden beim Update auch dann entfernt, wenn sie an einer Variable der eigenen Instanz als eigenes Profil eingetragen sind. Eine solche Variable meldet danach ein fehlendes Profil und braucht eine neue Darstellung.  
- Player: Die Variable `Tempo` gibt es nur noch beim Video-Player, beim Audio-Player wird sie beim Update entfernt. Kodi bietet das Tempo für Audio nicht an, für Video nur mit der Kodi-Einstellung `Wiedergabe mit Bildschirm synchronisieren`.  

**Fehlerbehebungen**

- Player: Nach einem Fehler von Kodi erschien beim Setzen von Untertitel, Audiospur, Videospur, Audio-Verzögerung, Bildformat und Tempo eine zweite Fehlermeldung.  
- Fernbedienung: Nach einem Fehler einer Taste erschien zusätzlich die Meldung „Fehler beim ausführen der Aktion“.  

**Version 3.50:**  

> [!IMPORTANT]
> **Vor dem Update beachten:**
> - Vorhandene Links auf Playlist, Favoriten, Erweiterungen, TV/Radio, Fernbedienung, Audio-Datenbank, Video-Datenbank und Dateien zeigen in der Kachel-Visualisierung die neue Kachel statt der Variablenliste.
> - Neu angelegte Instanzen haben keine HTML-Boxen mehr. Für das WebFront lassen sie sich in der Konfiguration im Bereich `HTML-Box (WebFront)` einschalten. Bestehende Instanzen behalten ihre HTML-Boxen.
> - Im Konfigurator ist die Zeile vorhandener Fernbedienungen grau, bis dort die Instanz `Kodi System` ausgewählt ist.
> - Die in Version 3.10 umbenannten Funktionen (`KODIFAV_*Favourite*`, `KODIADDONS_EnableAddon`) bleiben bis Version 4.0 erhalten statt bis 3.20.
> - `KODIRPC_GetImage` ist veraltet und entfällt mit Version 4.0. Skripte auf `KODIRPC_GetImageBase64` umstellen.
> - Die Ordner der Module heißen anders, Lesezeichen auf die bisherigen Modul-Dokumentationen anpassen.

**Neue Funktionen und Aktionen**

- Playlist: Eigene Instanz-Kachel mit Titelliste und Suche, ein Klick springt zum Titel. Titel lassen sich einzeln entfernen, die Playlist lässt sich leeren.  
- Favoriten: Eigene Instanz-Kachel mit Bildern, Filter (Medien, Fenster, Skripte) und Suche, ein Klick startet den Favoriten.  
- Erweiterungen: Eigene Instanz-Kachel mit Bildern, Filter (Aktiv, Inaktiv), Suche und Schaltern zum Aktivieren und Ausführen.  
- TV/Radio: Eigene Instanz-Kachel mit Kanälen, laufender und folgender Sendung, Aufnahmen und Suche, ein Klick schaltet um.  
- Fernbedienung: Eigene Instanz-Kachel mit Steuerkreuz, Lautstärke, Medientasten, Schnellwahl (Filme, Serien, Musik, Favoriten) und Texteingabe. Die Taste für Ein/Aus öffnet das Ausschaltmenü von Kodi und schaltet bei ausgeschaltetem Kodi über die neu auswählbare Instanz `Kodi System` ein.  
- Audio-Datenbank: Eigene Instanz-Kachel zum Durchsuchen nach Künstler, Album und Titel mit Suche, Wiedergabe und Anhängen an die Playlist.  
- Video-Datenbank: Eigene Instanz-Kachel zum Durchsuchen von Filmen, Serien und Musikvideos mit Suche, Wiedergabe und Anhängen an die Playlist.  
- Dateien: Eigene Instanz-Kachel zum Durchsuchen der Medienquellen mit Wiedergabe und Anhängen an die Playlist.  
- Konfigurator: Gibt der Fernbedienung die Instanz `Kodi System` am gleichen Splitter vor.  
- Konfigurator: Die Zusammenfassung zeigt den Host des verbundenen Splitters.  
- Audio-Datenbank: `KODIAUDIOLIB_GetRecentlyPlayedSongsEx` liest die zuletzt gespielten Songs seitenweise.  

**Änderungen**

- Die Geräte-Module heißen ohne „Device“ (z. B. `Kodi Player` statt `KodiDevicePlayer`), die Modulnamen sind übersetzt. Das bisherige Modul „Kodi Eingabe“ heißt „Kodi Fernbedienung“. Bestehende Instanzen, Variablen und Funktionsnamen bleiben unverändert.  
- Die Einstellungen der HTML-Boxen stehen in den Formularen im Bereich `HTML-Box (WebFront)`. Favoriten, Erweiterungen, Playlist und TV/Radio lesen ihre Daten jetzt auch bei ausgeschalteter HTML-Box, `KODIFAV_RefreshFavoriteList` liefert dann `true` statt `false`.  
- Splitter: Beim Neuladen des Moduls (z. B. nach einem Update) erscheint nur noch dann ein Fehler, wenn vorher eine Verbindung zu Kodi bestand.  
- System: `KODISYS_WakeUp` und `KODISYS_Power` melden einen Fehler, wenn keine Aktion zum Einschalten ausgewählt ist.  
- Player: `Play`, `Pause` und `Stop` melden ohne Wiedergabe einheitlich „Player nicht aktiv“. `Play` startet dann die Playlist des Players, sofern sie nicht leer ist.  
- Audio- und Video-Datenbank: Ist eine Liste (z. B. `GetSongs`, `GetMovies`, `GetEpisodes`) zu groß für die Rückgabe, nennt die Fehlermeldung die Funktion zum seitenweisen Lesen. Bisher endeten die Aufrufe mit einem Speicherfehler oder liefen sehr lange.  
- Statusvariablen nutzen Darstellungen statt Profile. Systemprofile haben nur noch die Variablen, bei denen die Mediaplayer-Kachel sie benötigt: `~PlaybackPreviousNext`, `~Repeat`, `~Shuffle`, `~Song`, `~Artist` und `~Playlist`. Nicht mehr verwendete Profile des Moduls werden entfernt, selbst eingetragene Profile bleiben erhalten.  
- Schalter: Das klassische WebFront beschriftet sie mit „Off“ und „On“ und zeigt ihre Symbole nicht an. Wer das bisherige Aussehen möchte, trägt bei der Variable das Profil `~Switch` ein.  
- Player: Die Variable „Position“ bleibt immer bedienbar. Erlaubt Kodi bei der laufenden Wiedergabe kein Springen, erscheint eine Meldung.  
- Einstellungen: Vorhandene Statusvariablen behalten ihr Profil, neu angelegte erhalten eine Darstellung.  

**Behobene falsche Werte in Statusvariablen**

- Fernbedienung „Eingabe erwartet“ blieb nach dem Ende der Eingabe eingeschaltet.  
- Player: Die Laufzeit blieb stehen, wenn beim Verbinden schon eine Wiedergabe lief.  
- Player: „Aktiver Untertitel“ zeigte ohne laufende Wiedergabe und bei Videos ohne Untertitel „0“ statt „Aus“.  
- TV/Radio: Die HTML-Box der Aufnahmen zeigte die Startzeit in UTC statt in Ortszeit.  

**Fehlerbehebungen**

- TV/Radio: `KODIPVR_GetChannelGroupDetails` endete mit einer Warnung statt die Kanalgruppe zu liefern, `KODIPVR_GetBroadcastDetails` lieferte nur ID und Titel der Sendung.  
- TV/Radio: Nach dem Start von Kodi blieben die Listen leer und es erschienen Fehler (-32100), weil Kodi TV und Radio erst einige Sekunden später bereitstellt. Das Modul wartet jetzt darauf und meldet erst nach 60 Sekunden einen Fehler.  
- Playlist: Die Liste war nach dem Verbinden leer, obwohl Kodi eine Playlist abspielte.  
- Player und Playlist: Beim Stoppen eines Musikvideos erschienen Warnungen im Log, Video-Player und Video-Playlist zeigten es weiter als laufend an.  
- Player und Playlist: Beim Wechsel zwischen Musik und Video oder beim Stoppen erschienen Fehler (-32100) bei `Player.GetProperties` im Log.  
- Playlist: Nach dem Entfernen eines Eintrags stimmten die Positionen der folgenden Einträge nicht mehr.  
- Fernbedienung: „Menü“ der Statusvariable „Steuerung“ und die Auswurftaste der HTML-Box hatten keine Funktion.  
- System: Die Schaltfläche „Ausschalten“ im Formular schaltete ein.  
- Einstellungen: Die Profile gelöschter Statusvariablen blieben zurück.  
- Player: Nach dem Verbinden galt jeder Player als aktiv, auch wenn nichts lief. Liefen Diashow und Musik gleichzeitig, wurde nur ein Player erkannt.  
- TV/Radio: `KODIPVR_Record` mit einer Kanal-ID lehnte Kodi ab.  

**Version 3.12:**  

**Neue Funktionen und Aktionen**

- Player: `KODIPLAYER_CreateTileLinks` und `KODIPLAYER_RemoveTileLinks` zum Anlegen und Entfernen der Links für die Mediaplayer-Kachel. Die Schaltflächen im Formular nutzen diese Funktionen.
- Einstellungen: Die Liste im Formular zeigt Symbole für Hilfe, Variable erzeugen und Variable löschen. Die Variablen-ID steht in einer eigenen Spalte, vorhandene Variablen lassen sich direkt aus der Liste löschen.  

**Änderungen**

- Neu angelegte Statusvariablen des Players, der Anwendung, des Inputs, des Systems, der Addons und der Playlist haben übersetzte Namen (Bestehende Variablen werden nicht umbenannt).  
- Player: `KODIPLAYER_GetItemInternal` ist nicht mehr öffentlich (interne Funktion).  
- GUI: Optionale Statusvariable „Bildschirm aus (DPMS)“ (Anzeige, im Formular einschaltbar).  
- Splitter: Die Eigenschaft „JSON-RPC TCP-Port“ entfällt. Der Port wird nur noch im übergeordneten Client Socket eingestellt und vom Splitter nicht mehr überschrieben (bei bestehenden Instanzen steht er dort bereits).  

**Fehlerbehebungen**

- Player: Änderungen von `repeat`, `shuffled`, Untertitel und weiteren Eigenschaften, die Kodi per Ereignis meldet (`OnPropertyChanged`), werden jetzt in die Variablen übernommen.  
- AudioLibrary: `GetAlbumDetails`, `GetRecentlyAddedAlbums` und `GetRecentlyPlayedAlbums` lieferten einen Kodi-Fehler (nicht unterstützte Eigenschaft `genreid`).  
- PVR: `GetChannelGroups`, `GetChannelGroupDetails`, `GetTimers` und `GetTimerDetails` sendeten ungültige Parameter an Kodi.  
- Player: `GetItem` brach beim Bilder-Player mit einem Fehler ab und liefert ohne laufende Wiedergabe jetzt `false`.  
- Einstellungen: `SetSkinSettingValueBoolean` und `SetSkinSettingValueString` meldeten einen Fehler, obwohl Kodi den Wert übernommen hatte.  
- Splitter: Die Wartezeit auf die Antwort von Kodi beträgt jetzt 10 Sekunden (vorher 5). Dadurch melden Befehle, die Kodi langsam ausführt (z. B. Öffnen von Medien auf Netzwerkfreigaben), seltener „Keine Antwort von Kodi“.  
- Splitter: Die Zerlegung des Datenstroms von Kodi beachtet Zeichenketten, ein `}{` im Text (z. B. in einem Titel) zerstört keine Nachricht mehr. Ungültige Daten blockieren nachfolgende Nachrichten nicht mehr.  
- Splitter: Der KeepAlive-Ping wartet bis zu 15 Sekunden und wird einmal wiederholt. Dadurch geht der Splitter bei kurzzeitig ausgelasteten Kodi-Geräten (z. B. langsame Netzwerkfreigaben) nicht mehr fälschlich in den Fehlerstatus.  
  
**Version 3.10:**  

> [!IMPORTANT]
> **Vor dem Update beachten:**
> - Voraussetzung ist jetzt Symcon ab Version 9.0.
> - Die alten Konfigurations-Skripte der HTML-Tabellen (Addons, Favoriten, Playlist, PVR) werden einmalig übernommen und danach nicht mehr benutzt. Sie können manuell gelöscht werden. War ein Skript nicht lesbar, gilt das Standard-Design (Warnung im Log).
> - Veraltete Statusvariablen des Players werden umbenannt (Ident) oder gelöscht, wenn es eine Nachfolgevariable gibt bzw. keine Nachfolge existiert. Skripte, Ereignisse und Links, die diese Variablen nutzen, prüfen.
> - Die neuen optionalen Player-Variablen (Videospur, Audio-Verzögerung, Bildformat, Tempo) sind bei bestehenden Instanzen ausgeschaltet und im Formular unter „Zusätzliche Statusvariablen“ einschaltbar.
> - Umbenannte Funktionen: `KODIFAV_*Favourite*` heißen jetzt `KODIFAV_*Favorite*`, `KODIADDONS_EnableAddon` heißt `KODIADDONS_SetAddonEnabled`. Die alten Namen funktionieren bis Version 3.20 mit Warnung im Log. Skripte anpassen.
> - `KODIPLAYER_GoToTrack` zählt ab 1. Skripte, die bisher den um eins kleineren Wert übergeben, anpassen.
> - `KODIINPUT_ExecuteAction` lehnt Aktionen alter Kodi-Versionen ab (z.B. `analogmovex`, `osdleft`).
> - Listen der Video-Datenbank enthalten kein `cast`, `streamdetails` und `art` mehr (über `Get*Details` lesen). Bei großen Bibliotheken liefern die Listen `false`, dann die `Ex`-Funktionen nutzen.
> - Zeiten aus Sekunden (z.B. Dauer) haben keine führende Null bei den Stunden (`1:30:00` statt `01:30:00`). Staffel und Episode stehen nach dem Stoppen auf `-1` statt `0`. Skripte, die diese Werte auswerten, prüfen.
> - System: Aktionen, die Kodi auf dem Gerät nicht unterstützt (Ausschalten, Ruhezustand, Standby, Neustart), sind nicht mehr bedienbar.
> - `KODIFAV_AddFavorite` schaltet um: Ein vorhandener Favorit wird entfernt.
> - Die neuen Funktionen setzen Kodi 21 (JSON-RPC 13.5) voraus.

Neue Funktionen und Aktionen:  
- Aktionen: Addon aktivieren/deaktivieren und ausführen, Favorit laden, Fenster aktivieren, Vollbild, Benachrichtigung, Eingabeaktion, Text senden, Datenbank durchsuchen/bereinigen/exportieren, Wiedergabe steuern, zu Titel springen, Medium laden, Lautstärke, Stumm, Kodi beenden, Systemsteuerung, Status abfragen.  
- Anwendung: `KODIAPP_VolumeUp`, `KODIAPP_VolumeDown`, `KODIAPP_GetProfiles`, `KODIAPP_GetCurrentProfile`.  
- Audio-Datenbank: `KODIAUDIOLIB_GetLibraryProperties`, `KODIAUDIOLIB_GetSources`, `KODIAUDIOLIB_GetRoles`, `KODIAUDIOLIB_GetAlbumsEx`, `KODIAUDIOLIB_GetArtistsEx`, `KODIAUDIOLIB_GetSongsEx`.  
- Video-Datenbank: `KODIVIDEOLIB_GetInProgressTVShows`, `KODIVIDEOLIB_GetSeasonDetails`, `KODIVIDEOLIB_GetTags`, `KODIVIDEOLIB_GetMoviesEx`, `KODIVIDEOLIB_GetTVShowsEx`, `KODIVIDEOLIB_GetEpisodesEx`, `KODIVIDEOLIB_GetMusicVideosEx`, `KODIVIDEOLIB_GetMovieSetsEx`.  
- Player: `KODIPLAYER_LoadEx`, `KODIPLAYER_GetPlayers`, `KODIPLAYER_SetVideoStream`, `KODIPLAYER_AddSubtitle`, `KODIPLAYER_SetAudioDelay`, `KODIPLAYER_GetAudioDelay`, `KODIPLAYER_SetViewMode`, `KODIPLAYER_GetViewMode`, `KODIPLAYER_SetTempo`, `KODIPLAYER_Zoom`, `KODIPLAYER_ZoomIn`, `KODIPLAYER_ZoomOut`, `KODIPLAYER_Rotate`, `KODIPLAYER_Move`.  
- Player: optionale Statusvariablen Videospur, Audio-Verzögerung, Bildformat und Tempo; Schaltflächen zum Anlegen der Links für die Mediaplayer-Kachel (Lautstärke, Stumm, Playlist).  
- Playlist: `KODIPLAYLIST_GetPlaylists`.  
- GUI: `KODIGUI_ActivateWindowEx`, `KODIGUI_ActivateScreenSaver`, `KODIGUI_DeactivateScreenSaver`, `KODIGUI_GetInfoLabels`, `KODIGUI_GetInfoBooleans`; Statusvariable „Bildschirmschoner“ ist bedienbar.  
- Input: `KODIINPUT_ButtonEvent`, `KODIINPUT_ShowPlayerProcessInfo`.  
- PVR: `KODIPVR_AddTimer`, `KODIPVR_DeleteTimer`, `KODIPVR_ToggleTimer`, `KODIPVR_GetClients`, `KODIPVR_GetBroadcastIsPlayable`.  
- Favoriten: `KODIFAV_AddFavorite`.  
- Einstellungen: `KODISETTINGS_SetSettingValueFloat` und Statusvariablen für Kommazahl-Einstellungen, `KODISETTINGS_GetSkinSettings`, `KODISETTINGS_GetSkinSettingValue`, `KODISETTINGS_SetSkinSettingValueBoolean`, `KODISETTINGS_SetSkinSettingValueString`.  
- Splitter: `KODIRPC_GetImageBase64`.  
- Discovery: Benutzername und Passwort für neue Splitter direkt in der Discovery eingeben.  

Änderungen:  
- Voraussetzung ist Symcon ab Version 9.0.  
- Modul „KodiDeviceFavourites“ heißt jetzt „KodiDeviceFavorites“, Modulnamen einheitlich englisch. Bestehende Instanzen bleiben erhalten.  
- Discovery sucht nur noch per mDNS, vorhandene Konfiguratoren werden über den Host erkannt, die Spalte „Version“ entfällt.  
- Player: Audiospuren zeigen Sprache und Name.  
- Das Aussehen der HTML-Tabellen (Addons, Favoriten, Playlist, PVR) wird im Konfigurationsformular eingestellt. Die bisherigen Konfigurations-Skripte werden beim Update übernommen und danach nicht mehr benutzt.  
- Einstellungen und Statusvariablen älterer Versionen werden beim Update automatisch übernommen bzw. bereinigt.  
- Funktionsnamen der Favoriten einheitlich „Favorite“ (`KODIFAV_LoadFavoriteMedia`, `KODIFAV_LoadFavoriteScript`, `KODIFAV_LoadFavoriteWindow`, `KODIFAV_GetFavorites`, `KODIFAV_RefreshFavoriteList`). Die alten Namen sowie `KODIADDONS_EnableAddon` (ersetzt durch `KODIADDONS_SetAddonEnabled`) sind veraltet, schreiben eine Warnung ins Log und werden in Version 3.20 entfernt.  
- `KODIPLAYER_GoToTrack` zählt die Titel ab 1.  
- `KODIINPUT_ExecuteAction` kennt die Eingabeaktionen von Kodi 21, nicht mehr vorhandene Aktionen werden abgelehnt.  
- Listen der Video-Datenbank (`KODIVIDEOLIB_GetMovies`, `GetTVShows`, `GetRecentlyAdded*` usw.) enthalten keine Darsteller, Stream-Details und Grafiken (`art`) mehr, diese liefern die `Get*Details`-Funktionen. Für große Bibliotheken gibt es die `Ex`-Funktionen zum seitenweisen Lesen.  
- `*_RequestState` liefert `true` bei Erfolg, sonst `false`.  
- System: Ausschalten, Ruhezustand, Standby und Neustart sind nur bedienbar, wenn Kodi sie auf dem Gerät unterstützt.  
- Addons: Die Addon-Liste wird beim Verbinden und nach `KODIADDONS_SetAddonEnabled` erneuert.  
- Player: Audio-, Untertitel- und Videospuren werden bei Start und Wechsel der Wiedergabe neu gelesen.  

Behobene falsche Werte in Statusvariablen:  
- Player „Geschwindigkeit“ zeigte nie die tatsächliche Geschwindigkeit.  
- Player „Artist“ blieb leer, wenn Kodi nur den Album-Interpreten lieferte.  
- Player „Dauer“ und Zeiten aus Sekunden hingen von Zeitzone und Sommerzeit ab (jetzt rechnerisch, Stunden ohne führende Null, z.B. `1:30:00`).  
- Player „Staffel“ und „Episode“ standen nach dem Stoppen auf `0` statt `-1`.  
- Player „Untertitel“ zeigte nach einem Wechsel nicht den aktiven Untertitel.  
- System „Batterie schwach“ wurde nie zurückgesetzt (jetzt beim Verbinden und Aufwachen).  
- Addons: Texte „An“, „Aus“ und „Ausführen“ in der Tabelle waren nicht übersetzt.  

Fehlerbehebungen:  
- Vorschaubilder der HTML-Tabellen und das Player-Cover fehlten.  
- `KODIGUI_ShowNotification` und `KODIGUI_ActivateWindow` meldeten auch bei Erfolg `false`.  
- `KODIPLAYER_Play` meldete bei inaktivem Player nach dem Laden der Playlist `false`.  
- `KODIPLAYER_GoToTrack` sprang einen Eintrag zu weit.  
- Player las die Daten nach Start oder Wechsel der Wiedergabe teilweise zu früh und unvollständig.  
- `KODIPLAYER_SetSubtitle(-1)` schaltete die Untertitel nicht aus.  
- `KODIPVR_Record` endete bei Erfolg mit einem Typfehler.  
- `KODIAUDIOLIB_Export` und `KODIVIDEOLIB_Export` sendeten eine von Kodi nicht unterstützte Kombination der Optionen.  
- `LoadDirectoryRecursive` (Player), `AddDirectoryRecursive` und `InsertDirectoryRecursive` (Playlist) sendeten ein ungültiges Item.  
- Favoriten-Funktionen sendeten URL-kodierte Pfade an Kodi.  
- Ganzzahlige Kommawerte (z.B. Audio-Verzögerung 0) wurden als Ganzzahl gesendet und von Kodi abgelehnt.  
- Video-Listen waren bei großen Bibliotheken zu groß für Symcon (Rückgabe `false`).  
- Beim Abwählen von „Texteingabe anzeigen“ wurde die falsche Variable gelöscht.  
- `KODIPVR_ProcessHookdata` wurde als Instanz-Funktion angeboten.  
- Konfigurator ohne Splitter und Discovery bei Geräten ohne UUID erzeugten Warnungen.  
- Die Discovery gab das Passwort im Klartext im Debug aus.  

**Version 3.02:**  
- Fix: WOL-Port in `KodiDeviceSystem` korrigiert.  
- Fix: Absturz der Discovery-Instanz verhindert, wenn keine mDNS-Instanz vorhanden ist.  
- Fix: Docker-Erkennung in der Discovery-Instanz korrigiert.  

**Version 3.00:**  
- Change: Positionsvariable (seek) ist jetzt float, die VariableID ändert sich beim Update!  
- Fix: Fehlermeldungen beim Anspringen einer Position (seek).  
- Fix: Position des aktuellen Titels war in der Playlist falsch, wenn Shuffle aktiviert/deaktiviert wurde.  
- Fix: PVR-Instanz hat versucht Daten abzufragen, auch wenn kein PVR-Addon aktiv war.  
- Neu: Statusvariablen nutzen die neuen Profile von Symcon.  
- Neu: Eingebautes WOL und alternativ eigene Aktion, um Hardware einzuschalten.  
- Neu: Diverse Konfigurationsformulare überarbeitet und mit Dynamik versehen.  
- Neu: Settings-Instanz unterstützt mehr Typen und somit mehr Statusvariablen.  
- Neu: Discovery-Instanz zeigt Hinweis bei Nutzung von Docker + NAT an.  
- Fix: Fehlermeldung, wenn Logindaten im Splitter nicht korrekt sind.  

**Version 2.98:**  
- Fix: `KODIVIDEOLIB_GetMovieDetails` war defekt.  
- Fix: Verhalten des Splitters bei Verbindungsauf-/abbau und Konfigurationsänderungen verbessert.  

**Version 2.97:**  
- Fix: ClientSocket wollte immer Änderungen übernehmen, auch wenn keine da waren.  
- Fix: Verbindungstimeout beim Prüfen der Verfügbarkeit von Kodi auf 2000ms erhöht.  
- Fix: Änderungen des Hosts im ClientSocket wurden nicht erkannt.  
- Fix: Fehlermeldung beim Verbindungsaufbau, wenn Kodi nicht geantwortet hat.  

**Version 2.96:**  
- Neu: `KodiDeviceSettings`-Instanz.  

**Version 2.90:**  
- Neu: Discovery kann auch mit Hostnamen umgehen.  
- Fix: Links zur Dokumentation korrigiert.  
- Neu: Testcenter ergänzt.  
- Neu: Neue Statusvariablen nutzen englische Namen.  
- Neu: Übersetzungen der Statusvariablen.  
- Neu: Profile nutzen englische Namen.  
- Neu: Übersetzungen der Profile.  
- Fix: Fehlende Übersetzungen der Konfiguration ergänzt.  
- Neu: Übersetzungen der Fehlermeldungen.  
- Neu: Konfigurationsformulare optisch angepasst.  
- Fix: Config-Scripte werden nur beim Erzeugen initial versteckt.  
- Fix: Diverse Schreibfehler korrigiert.  
- Neu: Alle Webhooks der HTML-Tabellen werden mit einem Hash abgesichert.  

**Version 2.17:**  
- Fix: Fehlermeldung im Debug, wenn Splitter mehr als 256KB Daten hat.  
- Fix: RPC-Funktionen mit Punkt im Namen wurden nicht korrekt verarbeitet.  
- Fix: RPC-Namespace 'Other' wird ignoriert, dieser liefert keine verwertbaren Daten.  

**Version 2.16:**  
- Fix: Fehler in Debug-Ausgabe behoben.  

**Version 2.15:**  
- Fix: Splitter verlor die Verbindung, wenn Kodi mehr als 256KB Daten sendet. Daten dieser Größe werden jetzt verworfen.  
- Fix: Input-Device sendet Kommandos jetzt direkt, damit beim Empfang großer Daten kein Timeout auftritt.  
- Fix: Discovery-Instanz sucht nicht mehr selbstständig nach neuen Geräten.  

**Version 2.10:**  
- Fix: Fehlermeldung VariablenProfil in `KodiDevicePlaylist`.  
- Fix: Traits in neuen Namespace überführt.  
- Neu: Strict-Types.  

**Version 2.05:**  
- Neu: Konfigurator meldet, wenn IO nicht aktiv ist.  

**Version 2.01:**  
- Fix: HTTP-Port 80 wurde von der Discovery-Instanz nicht erkannt.  

**Version 2.0:**  
- Fix: Fehler beim Starten eines Favoriten über das WebFront.  
- Fix: Player-Instanz hat Variablen nicht aktualisiert, wenn der Player von Stop/Pause mit Resume fortgesetzt wurde.  
- Fix: Fehlende Übersetzungen ergänzt.  
- Fix: Fehlende Screenshots ergänzt.  
- Neu: Kodi Discovery im lokalen Netzwerk.  
- Neu: Kodi Konfigurator nutzt Listen.  

**Version 1.6:**  
- Fix: Splitter war bei IPS Neustart im falschen Zustand (verbunden), auch wenn Kodi nicht erreichbar war.  

**Version 1.5:**  
- Fix: Fehler im Timer der PVR-Instanz, wenn Kodi nicht erreichbar war.  
- Fix: Fehler in Playlist bei IPS 5.0.  

**Version 1.4:**  
- Fix: Für IPS 5.0.  

**Version 1.3:**  
- Fix: Konfig-Formular für Input-Modul war nicht übersetzt.  
- Fix: Konfig-Formular für Input-Modul fehlte eine Checkbox.  

**Version 1.2:**  
- Fix: Timer in Create verschoben.  
- Fix: PlayerModul hat IPS Start verhindert.  
- Neu: Input-Modul hat ein Eingabefeld im WebFront, um Zeichenfolgen an Kodi zu senden.  

**Version 1.1:**  
- Diverse Bugfixes.  
- Horizontale Remote hinzugefügt.  
- PVR zeigt TV & Radio-Kanäle sowie Aufzeichnungen an und kann diese wiedergeben.  
- Rückkanal für HTML-Tabellen hinzugefügt.  

**Version 1.0:**  
- Erstes offizielles Release.  

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 6. Lizenz

IPS-Modul:  
[Custom NC-SA](LICENSE)  