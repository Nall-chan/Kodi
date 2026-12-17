[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-kodi/41646)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FKodi%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Kodi/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Kodi/actions)
[![Run Tests](https://github.com/Nall-chan/Kodi/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Kodi/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)
# Kodi TV/Radio (KodiPVR)  <!-- omit in toc -->

Ermöglicht das Verwalten, Steuern und Darstellen von Live-TV/Radio, Aufnahmen und Timern von Kodi in IP-Symcon.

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
  - [Kanäle und Kanalgruppen](#kanäle-und-kanalgruppen)
  - [Sendungen, Aufnahmen und Timer lesen](#sendungen-aufnahmen-und-timer-lesen)
  - [Timer und Aufnahmen steuern](#timer-und-aufnahmen-steuern)
  - [Sonstiges](#sonstiges)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Verwaltung und Anzeige von TV- und Radio-Kanälen.
- Auslesen und Wiedergeben von Aufnahmen.
- Steuern und Überwachen von Aufnahmen und Timern.
- Kanalsuche / Scan ausführen.
- Eigene Instanz-Kachel mit Kanälen, laufender und folgender Sendung und Aufnahmen für die Kachel-Visualisierung.
- HTML-Tabellen mit Kanälen und Aufnahmen für das WebFront.

## 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundener [Kodi-Splitter](../KodiSplitter/README.md)
- Aktiviertes PVR-Addon in Kodi

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Kodi-Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in IP-Symcon

Eine einfache Einrichtung ist über den Konfigurator [Kodi Konfigurator](../KodiConfigurator/README.md) möglich.  
Bei der manuellen Einrichtung ist die Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Kodi` zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft                      | Name                                                                                                             |   Typ   | Standardwert | Beschreibung                                            |
| :------------------------------- | :--------------------------------------------------------------------------------------------------------------- | :-----: | :----------: | :------------------------------------------------------ |
| Zeige PVR-Verfügbarkeit          | showIsAvailable                                                                                                  | boolean |     true     | Statusvariable für Verfügbarkeit erzeugen               |
| Zeige Aufnahmestatus             | showIsRecording                                                                                                  | boolean |     true     | Statusvariable für aktive Aufnahme erzeugen             |
| Zeige Aufnahme-Aktion            | showDoRecording                                                                                                  | boolean |     true     | Aktionsvariable zur Aufnahmesteuerung erzeugen          |
| Zeige Suchlauf-Status            | showIsScanning                                                                                                   | boolean |     true     | Statusvariable für Kanalsuchlauf erzeugen               |
| Zeige Suchlauf-Aktion            | showDoScanning                                                                                                   | boolean |     true     | Aktionsvariable zum Starten des Kanalsuchlaufs erzeugen |
| TV Kanäle als HTML-Box anlegen   | showTVChannellist                                                                                                | boolean |    false     | HTML-Tabelle mit TV-Kanälen erzeugen                    |
| Max. TV-Kanäle                   | showMaxTVChannels                                                                                                | integer |      20      | Maximale Anzahl darzustellender TV-Kanäle               |
| Größe TV-Logos                   | TVThumbSize                                                                                                      | integer |     100      | Größe der Senderlogos in der TV-Kanalliste in Pixeln    |
| Radiokanäle als HTML-Box anlegen | showRadioChannellist                                                                                             | boolean |    false     | HTML-Tabelle mit Radio-Kanälen erzeugen                 |
| Max. Radio-Kanäle                | showMaxRadioChannels                                                                                             | integer |      20      | Maximale Anzahl darzustellender Radio-Kanäle            |
| Größe Radio-Logos                | RadioThumbSize                                                                                                   | integer |     100      | Größe der Senderlogos in der Radio-Kanalliste in Pixeln |
| Aufnahmen als HTML-Box anlegen   | showRecordinglist                                                                                                | boolean |    false     | HTML-Tabelle mit Aufnahmen erzeugen                     |
| Max. Aufnahmen                   | showMaxRecording                                                                                                 | integer |      20      | Maximale Anzahl darzustellender Aufnahmen               |
| Größe Aufnahme-Bilder            | RecordingThumbSize                                                                                               | integer |     100      | Größe der Bilder in der Aufnahmeliste in Pixeln         |
| Aussehen der HTML-Boxen          | TVTable, TVColumns, TVRows, RadioTable, RadioColumns, RadioRows, RecordingTable, RecordingColumns, RecordingRows | string  | siehe unten  | Design der drei HTML-Tabellen                           |

**Aussehen der HTML-Box:**

Spalten, Farben und CSS werden für jede der drei Tabellen (TV, Radio, Aufnahmen) getrennt in drei Listen eingestellt. Die Listen liegen im Formular im Bereich `HTML-Box (WebFront)` unter `Aussehen der HTML-Box` und sind nur sichtbar, wenn die HTML-Box eingeschaltet ist.

| Liste   | Inhalt                                                                                                                                             |
| :------ | :------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tabelle | CSS für die Tags `<table>`, `<thead>`, die Kopfzeile (`<thead><tr>`) und `<tbody>`                                                                 |
| Spalten | Je Datenfeld: sichtbar, Position, Überschrift, Breite (em), Ausrichtung, Textfarbe der Überschrift und zusätzliches CSS für Überschrift und Zellen |
| Zeilen  | Hintergrundfarbe, Textfarbe und zusätzliches CSS für gerade und ungerade Zeilen                                                                    |

Die Eigenschaften mit den Präfixen `TV`, `Radio` und `Recording` (z.B. `TVTable`, `TVColumns`, `TVRows`) sind JSON-Strings (Arrays der Listeneinträge) und können per `IPS_SetProperty` gesetzt werden. Einfacher ist das Bearbeiten im Formular.

> [!NOTE]
> Bis Version 3.02 wurde das Aussehen über ein verstecktes Konfigurations-Skript unterhalb der Instanz eingestellt. Beim Update wird dessen Inhalt einmalig in die Listen übernommen. Das Skript wird danach nicht mehr benutzt und kann gelöscht werden.

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Je nach Konfiguration der Instanz werden einzelne Variablen nicht angelegt.

| Name                     | Ident            |   Typ   | Beschreibung                                                      |
| :----------------------- | :--------------- | :-----: | :---------------------------------------------------------------- |
| Verfügbar                | available        | boolean | Kodi meldet, dass PVR-Funktionen verfügbar sind                   |
| Aufnahme läuft           | recording        | boolean | Eine Aufnahme ist aktiv                                           |
| Aufnahme aktueller Kanal | record           | boolean | Aufnahme des aktuellen Kanals starten / stoppen                   |
| Kanalsuche aktiv         | scanning         | boolean | Kanalsuchlauf läuft                                               |
| Kanalsuche starten       | scan             | integer | Schaltfläche: Kanalsuchlauf starten                               |
| TV Kanäle                | TVChannellist    | string  | HTML-Box mit den TV-Kanälen, nur bei eingeschalteter HTML-Box     |
| Radio Kanäle             | RadioChannellist | string  | HTML-Box mit den Radio-Kanälen, nur bei eingeschalteter HTML-Box  |
| Aufzeichnungen           | Recordinglist    | string  | HTML-Box mit den Aufzeichnungen, nur bei eingeschalteter HTML-Box |

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel mit den Kanälen und Aufnahmen aus Kodi. Ein Klick schaltet auf den Kanal um bzw. startet die Aufnahme. Der laufende Kanal ist markiert.

- In der kleinsten Größe (1 × 1) zeigt sie nur die Nummer und den Namen des laufenden Kanals, ohne Wiedergabe die Anzahl der Kanäle.
- Liefert das PVR-Addon ein Programm (EPG), erscheint die laufende Sendung mit Fortschrittsbalken, mit genug Platz auch die folgende Sendung.
- Mit genug Platz kommen die Auswahl `TV`, `Radio` und `Aufzeichnungen`, die Suche und `↻` dazu. Angeboten wird nur, was es in Kodi gibt.
- `Aufnehmen` nimmt den laufenden Kanal auf, das Symbol mit der Antenne startet die Kanalsuche. Beides erscheint nur, wenn das PVR-Addon es unterstützt und die zugehörige Statusvariable (`Aufnahme aktueller Kanal` bzw. `Kanalsuche starten`) vorhanden und bedienbar ist.
- Die Listen werden alle 15 Minuten neu gelesen, `↻` liest sie sofort neu ein.
- Nach dem Start von Kodi dauert es einige Sekunden, bis TV und Radio bereit sind. So lange zeigt die Kachel `TV und Radio starten`.
- Ist Kodi nicht erreichbar, bleibt die Kachel sichtbar, ist abgeblendet und lässt sich nicht bedienen.
- Die eigene Kachel hängt nicht von den Eigenschaften `TV Kanäle als HTML-Box anlegen`, `Radiokanäle als HTML-Box anlegen` und `Aufnahmen als HTML-Box anlegen` ab.

> [!NOTE]  
> Die maximierte Darstellung der eigenen Kachel gibt es ab Symcon 9.1. Mit Symcon 9.0 erscheint sie nur im Raster.

Im Raster mit 1 × 1, 3 × 2 und 7 × 4 Feldern sowie maximiert:

![Kachel TV/Radio 1 × 1](imgs/tile_instance_1x1.png)  
![Kachel TV/Radio 3 × 2](imgs/tile_instance_3x2.png)  
![Kachel TV/Radio 7 × 4](imgs/tile_instance_7x4.png)  
![Kachel TV/Radio maximiert](imgs/tile_instance_max.png)  

**Statusvariablen:**

![Kachel Liste](imgs/tile_list.png)  

**HTML-Boxen:**

![Kachel HTML-Box TV Kanäle](imgs/tile_html_TVChannellist.png)  
![Kachel HTML-Box Radio Kanäle](imgs/tile_html_RadioChannellist.png)  
![Kachel HTML-Box Aufnahmen](imgs/tile_html_Recordinglist.png)  

### WebFront Visualisierung

Das klassische WebFront kennt keine eigenen Kacheln für Instanzen. Dort erscheinen die HTML-Boxen. Eingeschaltet werden sie in der Konfiguration im Bereich `HTML-Box (WebFront)`, getrennt für TV, Radio und Aufnahmen. Bei neu angelegten Instanzen sind sie ausgeschaltet.

Das WebFront zeigt die Symbole der Variablen `Verfügbar`, `Aufnahme läuft`, `Aufnahme aktueller Kanal` und `Kanalsuche aktiv` nicht an und beschriftet den Schalter mit `Off` und `On`.  

![PVR WebFront](imgs/webfront.png)

## 7. PHP-Befehlsreferenz

Für alle Befehle gilt:  
Tritt ein Fehler auf, wird eine Warnung erzeugt.

### Kanäle und Kanalgruppen

```php
array|false KODIPVR_GetChannels(integer $InstanzID, string $ChannelTyp);
```

Liest alle Kanäle vom Typ `$ChannelTyp` (`tv` oder `radio`) aus.  
Liefert ein Array bei Erfolg, sonst `false`.

Hinweis: Ohne installiertes PVR-Addon in Kodi meldet jede PVR-Abfrage und -Aktion den Kodi-Fehler -32100 "Failed to execute method", die Funktion liefert `false`.

Beispiel:

```php
$Channels = KODIPVR_GetChannels(12345, 'tv');
echo $Channels[0]['channelid'] . ': ' . $Channels[0]['label']; // 347: Das Erste HD
```

---

```php
false|array KODIPVR_GetChannelDetails(integer $InstanzID, integer $ChannelId);
```

Liefert die Eigenschaften eines Kanals.  

- `$ChannelId`: Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler. `broadcastnow` und `broadcastnext` enthalten die laufende und die folgende Sendung, sofern das PVR-Addon ein Programm (EPG) liefert. Alle Zeiten sind in UTC angegeben.

Beispiel:

```php
$Channel = KODIPVR_GetChannelDetails(12345, 347);
echo $Channel['broadcastnow']['title']; // Titel der laufenden Sendung
```

---

```php
false|array KODIPVR_GetChannelGroups(integer $InstanzID, string $ChannelTyp);
```

Liest alle Kanalgruppen.  

- `$ChannelTyp`: Kanaltyp: `tv` oder `radio`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler.

Beispiel:

```php
$Groups = KODIPVR_GetChannelGroups(12345, 'tv');
echo $Groups[0]['channelgroupid'] . ': ' . $Groups[0]['label']; // 1: Alle Kanäle
```

---

```php
false|array KODIPVR_GetChannelGroupDetails(integer $InstanzID, integer $ChannelGroupId);
```

Liefert die Eigenschaften einer Kanalgruppe.  

- `$ChannelGroupId`: Die Id der Kanalgruppe (`channelgroupid`) aus `KODIPVR_GetChannelGroups`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler. `channels` enthält die Kanäle der Gruppe.

Beispiel:

```php
$Group = KODIPVR_GetChannelGroupDetails(12345, 1);
echo count($Group['channels']); // Anzahl der Kanäle der Gruppe
```

### Sendungen, Aufnahmen und Timer lesen

```php
array|false KODIPVR_GetBroadcasts(integer $InstanzID, integer $ChannelId);
```

Liefert alle Sendungen eines Kanals als Array.  
Liefert ein Array bei Erfolg, sonst `false`. Liefert das PVR-Addon kein Programm (EPG), ist das Array leer. Alle Zeiten sind in UTC angegeben.

- `$ChannelId`: Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.

Beispiel:

```php
foreach (KODIPVR_GetBroadcasts(12345, 347) as $Broadcast) {
    echo $Broadcast['broadcastid'] . ': ' . $Broadcast['starttime'] . ' ' . $Broadcast['title'] . PHP_EOL;
}
```

---

```php
false|array KODIPVR_GetBroadcastDetails(integer $InstanzID, integer $BroadcastId);
```

Liefert die Eigenschaften einer Sendung.  

- `$BroadcastId`: Die Id der Sendung (`broadcastid`) aus `KODIPVR_GetBroadcasts`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler.

---

```php
bool KODIPVR_GetBroadcastIsPlayable(integer $InstanzID, integer $BroadcastId);
```

Prüft, ob Kodi die Sendung selbst abspielen kann (z. B. als Catch-up bzw. Mediathek des PVR-Addons). Ob ein Kanal gerade läuft, sagt der Wert nicht: Mit `IPTV Simple Client` ohne Catch-up liefert die Funktion auch für die laufende Sendung `false`.  

- `$BroadcastId`: ID der Sendung (aus GetBroadcasts).

Rückgabe: True wenn abspielbar, false wenn nicht abspielbar oder bei Fehler.

---

```php
array|false KODIPVR_GetRecordings(integer $InstanzID);
```

Liefert alle PVR-Aufnahmen als Array.  
Liefert ein Array bei Erfolg, sonst `false`.

---

```php
false|array KODIPVR_GetRecordingDetails(integer $InstanzID, integer $RecordingId);
```

Liefert die Eigenschaften einer Aufnahme.  

- `$RecordingId`: Die Id der Aufnahme (`recordingid`) aus `KODIPVR_GetRecordings`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler.

---

```php
array|false KODIPVR_GetTimers(integer $InstanzID);
```

Liefert alle programmierten Aufnahme-Timer als Array.  
Liefert ein Array bei Erfolg, sonst `false`.

---

```php
false|array KODIPVR_GetTimerDetails(integer $InstanzID, integer $TimerId);
```

Liefert die Eigenschaften einer AufnahmeTimers.  

- `$TimerId`: Die Id des Timers (`timerid`) aus `KODIPVR_GetTimers`.

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler.

---

```php
false|array KODIPVR_GetClients(integer $InstanzID);
```

Liefert alle PVR-Clients (PVR-Addons) und deren Fähigkeiten.  

Rückgabe: Ein Array mit den Daten oder FALSE bei Fehler. Die Fähigkeiten stehen in den Feldern `supports…`, z. B. `supportsepg` (Programm), `supportsrecordings` (Aufnahmen), `supportstimers` (Timer) und `supportschannelscan` (Kanalsuche).

Beispiel:

```php
$Clients = KODIPVR_GetClients(12345);
echo $Clients[0]['label']; // IPTV Simple Client
```

### Timer und Aufnahmen steuern

```php
bool KODIPVR_AddTimer(integer $InstanzID, integer $BroadcastId, bool $TimerRule, bool $Reminder);
```

Legt einen Timer für eine Sendung an.  

- `$BroadcastId`: ID der Sendung (aus KODIPVR_GetBroadcasts).
- `$TimerRule`: true legt eine Timer-Regel (Serienaufnahme) an, false einen einmaligen Timer.
- `$Reminder`: true legt eine Erinnerung an, false eine Aufnahme.

Rückgabe: true bei Erfolg, sonst false.

---

```php
bool KODIPVR_DeleteTimer(integer $InstanzID, integer $TimerId);
```

Löscht einen Timer oder eine Timer-Regel.  

- `$TimerId`: ID des Timers (aus KODIPVR_GetTimers).

Rückgabe: true bei Erfolg, sonst false.

---

```php
bool KODIPVR_ToggleTimer(integer $InstanzID, integer $BroadcastId, bool $TimerRule);
```

Legt für eine Sendung einen Timer an oder löscht den vorhandenen.  

- `$BroadcastId`: ID der Sendung (aus KODIPVR_GetBroadcasts).
- `$TimerRule`: true für eine Timer-Regel (Serienaufnahme), false für einen einmaligen Timer.

Rückgabe: true bei Erfolg, sonst false.

---

```php
bool KODIPVR_Record(integer $InstanzID, bool $Record, string $Channel);
```

Startet (`$Record = true`) oder stoppt (`$Record = false`) eine Aufnahme auf dem angegebenen Kanal.  
Liefert `true` bei Erfolg, sonst `false`.

- `$Record`: `true` startet, `false` beendet die Aufnahme.
- `$Channel`: `current` für den laufenden Kanal oder die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`. Ein Kanalname ist nicht möglich.

### Sonstiges

```php
bool KODIPVR_Scan(integer $InstanzID);
```

Startet den PVR-Kanalsuchlauf.  
Liefert `true` bei Erfolg, sonst `false`.

---

```php
void KODIPVR_RefreshAll(integer $InstanzID);
```

Liest Kanäle und Aufnahmen neu ein, aktualisiert die Kachel und erzeugt alle HTML-Tabellen neu.

---

```php
bool KODIPVR_RequestState(integer $InstanzID, string $Ident);
```

Fragt Werte von Kodi ab und aktualisiert die zugehörigen Statusvariablen.  

- `$Ident`: `available` (TV/Radio verfügbar), `recording` (Aufnahme läuft), `scanning` (Kanalsuche läuft) oder `ALL` für alle Werte.

Rückgabe: true bei erfolgreicher Ausführung, sonst false.

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

- Kanäle umschalten
- Aufnahmen starten/stoppen
- Timer verwalten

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